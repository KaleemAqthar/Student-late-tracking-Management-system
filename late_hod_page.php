<?php
include 'studentlate_db.php';

$student = null;
$history = [];
$message = '';
$show_history = false;
$filter_reason = '';
$fine_data = [];

// =========================================
// Fine Calculation Function
// =========================================
function calculateFine($lateno) {
    if ($lateno <= 5) {     
        return 0; // No fine for first 5 lates
    }
    elseif ($lateno >= 6 && $lateno <= 10) {
        return 10 + ($lateno - 6);
    }
    elseif ($lateno >= 11 && $lateno <= 15) {
        return 15 + ($lateno - 11);
    }
    elseif ($lateno >= 16 && $lateno <= 25) {
        return 20 + ($lateno - 16);
    }
    else {
        return 25 + ($lateno - 26);
    }
}

// helper: count lateness correctly
function getTotalLateCount($conn, $roll_no) {
    $sql = "SELECT COUNT(*) as cnt FROM attendance_issues WHERE roll_no=? AND status='late'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $roll_no);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    return $res['cnt'];
}

function fetchStudent($conn, $roll_no) {
    $query = "SELECT s.*, sa.branch, sa.year
              FROM signup s
              LEFT JOIN student_assignment sa ON s.id = sa.signup_id
              WHERE s.roll_number = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $roll_no);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// =====================================================
// PAY ALL FINES
// =====================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_all_fines'])) {
    $roll_no = $_POST['roll_no'];

    $query_unpaid = "SELECT ai.id FROM attendance_issues ai
                     LEFT JOIN fines_paid fp 
                     ON ai.id = fp.late_entry_id AND ai.roll_no = fp.roll_no
                     WHERE ai.roll_no=? AND ai.status='late' AND fp.late_entry_id IS NULL
                     ORDER BY ai.created_at ASC";
    $stmt = $conn->prepare($query_unpaid);
    $stmt->bind_param("s", $roll_no);
    $stmt->execute();
    $res = $stmt->get_result();

    $unpaid_entries = [];
    while ($row = $res->fetch_assoc()) {
        $unpaid_entries[] = $row['id'];
    }

    if (!empty($unpaid_entries)) {
        $latest_entry_id = end($unpaid_entries); // last one

        foreach ($unpaid_entries as $entry_id) {
            $amount = ($entry_id == $latest_entry_id) 
                ? calculateFine(getTotalLateCount($conn, $roll_no)) 
                : 0;

            $insert = $conn->prepare("INSERT INTO fines_paid (roll_no, late_entry_id, amount) VALUES (?, ?, ?)");
            $insert->bind_param("sid", $roll_no, $entry_id, $amount);
            $insert->execute();
        }

        $message = "✅ All Pending Fines Paid Successfully.";
    }
}

// =====================================================
// VIEW HISTORY
// =====================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['roll_no'])) {
    $roll_no = $_POST['roll_no'];
    $student = fetchStudent($conn, $roll_no);

    if ($student) {
        $show_history = true;

        $filter_reason = $_POST['filter_reason'] ?? '';
        $query = "SELECT * FROM attendance_issues WHERE roll_no=? AND status='late'";
        $params = [$roll_no];
        $types = "s";
        if (!empty($filter_reason)) {
            $query .= " AND period_or_reason=?";
            $params[] = $filter_reason;
            $types .= "s";
        }
        $query .= " ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $history[] = $r;
        }

        // Per-entry fine status
        if (!empty($history)) {
            $entry_ids = array_column($history, 'id');
            $paid_map = [];
            if (!empty($entry_ids)) {
                $in_clause = implode(',', array_map('intval', $entry_ids));
                $sql_paid = "SELECT late_entry_id, amount, paid_at FROM fines_paid 
                             WHERE roll_no=? AND late_entry_id IN ($in_clause)";
                $fpstmt = $conn->prepare($sql_paid);
                $fpstmt->bind_param("s", $roll_no);
                $fpstmt->execute();
                $paid_res = $fpstmt->get_result();
                while ($rowp = $paid_res->fetch_assoc()) {
                    $paid_map[$rowp['late_entry_id']] = [
                        'amount' => $rowp['amount'],
                        'paid_at' => $rowp['paid_at']
                    ];
                }
            }

            $nlate = count($history);
            $latest_pending = 0;

            foreach ($history as $i => $entry) {
                $lateno = $nlate - $i;
                $amt = calculateFine($lateno);
                $paid = isset($paid_map[$entry['id']]);
                $paid_at = $paid ? $paid_map[$entry['id']]['paid_at'] : null;

                $fine_data[$entry['id']] = [
                    'amount'  => $amt,
                    'paid'    => $paid,
                    'paid_at' => $paid_at
                ];

                if (!$paid && $latest_pending == 0) {
                    $latest_pending = $amt;
                }
            }
        }
    } else {
        $message = "Student not found.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Late History (HOD)</title>
     <style>
        body { font-family: Arial, sans-serif; margin: 20px; }

        select, input { padding: 8px; margin: 5px; }

        button {
            background: #007bff;
            color: white;
            padding: 8px 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover { background: #0056b3; }

        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: center; }
        th { background: #f2f2f2; }

        .suggestions-box {
    position: absolute;
    top: 100%;   /* 👈 directly below input */
    left: 0;
    background: #fff;
    border: 1px solid #ccc;
    max-height: 200px;
    overflow-y: auto;
    width: 100%;   /* 👈 same width as input */
    z-index: 1000;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}
.suggestion {
    padding: 8px;
    cursor: pointer;
}
.suggestion:hover {
    background: #f0f0f0;
}
    </style>
</head>
<body>
    <link rel="stylesheet" href="studentlate_style.css">
    <style>
        .filter-section { margin-top: 20px; display: flex; align-items: center; gap: 15px; }
        .form-flex { display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-end; margin-bottom: 20px; }
        .form-flex div { display: flex; flex-direction: column; }
        .most-used { color: red; font-weight: bold; }
        .fine-pending { color: red; font-weight: bold; }
        .fine-paid-text { color: green; font-weight: bold; }
        /* Suggestions dropdown */
        .suggestions-box {
            position: absolute;
            background: #fff;
            border: 1px solid #ccc;
            max-height: 200px;
            overflow-y: auto;
            width: 200px;
            z-index: 1000;
        }
        .suggestions-box div {
            padding: 8px;
            cursor: pointer;
        }
        .suggestions-box div:hover {
            background-color: #f0f0f0;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
function fetchSuggestions() {
    const year = document.getElementById("year").value;
    const branch = document.getElementById("branch").value;
    const rollInput = document.getElementById("roll_no").value;

    if (year && branch && rollInput.length > 0) {
        const xhr = new XMLHttpRequest();
        xhr.open("POST", "get_roll_suggestions.php", true);
        xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
        xhr.onload = function () {
            const suggestionsBox = document.getElementById("suggestions");
            suggestionsBox.innerHTML = this.responseText;
        };
        xhr.send("year=" + encodeURIComponent(year) + 
                 "&branch=" + encodeURIComponent(branch) + 
                 "&term=" + encodeURIComponent(rollInput));
    } else {
        document.getElementById("suggestions").innerHTML = "";
    }
}

function selectRoll(roll) {
    document.getElementById("roll_no").value = roll;
    document.getElementById("suggestions").innerHTML = "";
    document.getElementById("studentForm").submit(); // ✅ auto-submit works now
}

document.addEventListener("DOMContentLoaded", () => {
    const rollInput = document.getElementById("roll_no");
    rollInput.addEventListener("keyup", fetchSuggestions);
});
</script>

</head>
<body>
<div class="container">


    <h2>Student Late Coming History (HOD)</h2>

    <?php if ($message): ?>
        <p style="color:red;font-weight:bold;"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>


    <!-- Student Selection -->
    <form method="POST" id="studentForm">
        <div class="form-row" style="display: flex; justify-content: center; gap: 40px; margin-top: 30px;">
            <div class="form-group">
                <label for="year">Year:</label>
               <select name="year" id="year" required>
    <option value="">-- Select Year --</option>
    <option value="1" <?= ($_POST['year'] ?? '') === '1' ? 'selected' : '' ?>>1 Year</option>
    <option value="2" <?= ($_POST['year'] ?? '') === '2' ? 'selected' : '' ?>>2 Year</option>
    <option value="3" <?= ($_POST['year'] ?? '') === '3' ? 'selected' : '' ?>>3 Year</option>
    <option value="4" <?= ($_POST['year'] ?? '') === '4' ? 'selected' : '' ?>>4 Year</option>
</select>

            </div>
            <div class="form-group">
                <label for="branch">Branch:</label>
                <select name="branch" id="branch" required>
    <option value="">-- Select Branch --</option>
    <option value="CDS" <?= ($_POST['branch'] ?? '') === 'CDS' ? 'selected' : '' ?>>CDS</option>
    <option value="CSE" <?= ($_POST['branch'] ?? '') === 'CSE' ? 'selected' : '' ?>>CSE</option>
    <option value="AI ML" <?= ($_POST['branch'] ?? '') === 'AI ML' ? 'selected' : '' ?>>AI ML</option>
    <option value="CAI" <?= ($_POST['branch'] ?? '') === 'CAI' ? 'selected' : '' ?>>CAI</option>
    <option value="CIVIL" <?= ($_POST['branch'] ?? '') === 'CIVIL' ? 'selected' : '' ?>>CIVIL</option>
    <option value="MECH" <?= ($_POST['branch'] ?? '') === 'MECH' ? 'selected' : '' ?>>MECH</option>
    <option value="EEE" <?= ($_POST['branch'] ?? '') === 'EEE' ? 'selected' : '' ?>>EEE</option>
    <option value="ECE" <?= ($_POST['branch'] ?? '') === 'ECE' ? 'selected' : '' ?>>ECE</option>
</select>

            </div>
           <div class="form-group" style="position:relative;">
  <label for="roll_no">Roll Number:</label>
  <input type="text" name="roll_no" id="roll_no" autocomplete="off" required
         placeholder="Type roll or name…"
         value="<?= htmlspecialchars($_POST['roll_no'] ?? '') ?>">
  <div id="suggestions" style="position:absolute; top:100%; left:0; right:0; background:white; border:1px solid #ddd; border-radius:4px; max-height:200px; overflow-y:auto; z-index:1000; display:none;"></div>
</div>

<script>
document.getElementById("roll_no").addEventListener("input", function () {
    let query = this.value.trim();
    let year = document.getElementById("year").value;
    let branch = document.getElementById("branch").value;
    let suggestionsBox = document.getElementById("suggestions");

    if (query.length < 1 || !year || !branch) {
        suggestionsBox.innerHTML = "";
        suggestionsBox.style.display = "none";
        return;
    }

    let xhr = new XMLHttpRequest();
    xhr.open("POST", "get_roll_suggestions.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function () {
        if (this.responseText.trim()) {
            suggestionsBox.innerHTML = this.responseText;
            suggestionsBox.style.display = "block";
        } else {
            suggestionsBox.style.display = "none";
        }
    };
    xhr.send("year=" + encodeURIComponent(year) + "&branch=" + encodeURIComponent(branch) + "&term=" + encodeURIComponent(query));
});

// Fill roll number when suggestion clicked (auto-submit for main form)
document.addEventListener("click", function (e) {
    if (e.target.classList.contains("suggestion") && e.target.closest("#suggestions")) {
        let roll = e.target.getAttribute("onclick").match(/'([^']+)'/)[1];
        document.getElementById("roll_no").value = roll;
        document.getElementById("suggestions").style.display = "none";
        document.getElementById("studentForm").submit();
    }
    // Hide suggestions when clicking outside
    else if (!e.target.closest("#roll_no") && !e.target.closest("#suggestions")) {
        document.getElementById("suggestions").style.display = "none";
    }
});
</script>

</div>


        </div>

    </form>




    <?php if ($student): ?>
        <hr>
        <div class="student-box">
        <h3>🎓 Student Details</h3>
        <p><strong>Name:</strong> <?= htmlspecialchars($student['full_name']) ?></p>
        <p><strong>Roll Number:</strong> <?= htmlspecialchars($student['roll_number']) ?></p>
        <p><strong>Year:</strong> <?= htmlspecialchars($student['year']) ?></p>
        <p><strong>Branch:</strong> <?= htmlspecialchars($student['branch']) ?></p>
    <?php endif; ?>

    <?php if ($show_history): ?>
        <div class="filter-section">
            <form method="POST">
                <input type="hidden" name="roll_no" value="<?= htmlspecialchars($student['roll_number']) ?>">
                <input type="hidden" name="year" value="<?= htmlspecialchars($_POST['year'] ?? '') ?>">
<input type="hidden" name="branch" value="<?= htmlspecialchars($_POST['branch'] ?? '') ?>">

                <label for="filter_reason">Filter by Reason:</label>
                <select name="filter_reason" id="filter_reason">
                    <option value="">-- All Reasons --</option>
                    <?php
                    $reasons = [
                        "Hospital Visit", "Fever", "College Bus Delay", "RTC Bus Delay", "Train Gate Closed", "Family Problem",
                        "Personal Issue", "Health Issues", "Went to Temple", "Overslept", "Medical Appointment",
                        "Heavy Traffic", "Missed Transport", "Bike Problem", "Rain Delay", "Family Emergency",
                        "Attended Ceremony", "Others"
                    ];
                    foreach ($reasons as $reason) {
                        $selected = ($filter_reason === $reason) ? 'selected' : '';
                        echo "<option value=\"$reason\" $selected>$reason</option>";
                    }
                    ?>
                </select>
                <button type="submit" name="view_history" class="btn">Filter</button>
            </form>
        </div>
        


        <?php
        $reason_count = [];
        foreach ($history as $record) {
            $r = $record['period_or_reason'];
            $reason_count[$r] = ($reason_count[$r] ?? 0) + 1;
        }
        arsort($reason_count);
        $most_used_reason = array_key_first($reason_count) ?? '';
        $reason_labels_json = json_encode(array_keys($reason_count));
        $reason_values_json = json_encode(array_values($reason_count));
        ?>

        <?php if (!empty($history)): ?>
            <!-- Return button (clears form and goes back) -->
    <div style="display: flex; justify-content: flex-end; margin-bottom: 10px;">
        <form method="get" action="late_hod_page.php">
            <button type="submit" 
                style="background:#ff4b4b; color:#fff; font-weight:bold; padding:8px 16px; border:none; border-radius:6px; cursor:pointer;">
                ⬅ Return
            </button>
        </form>
    </div>
            <table>
                <tr><th>S.No.</th><th>Status</th><th>Reason</th><th>Date</th><th>Time<?php if (count($history) >= 6) echo ' / Fine'; ?></th></tr>
                <?php
                $serial = 1;
                $late_entry_no = count($history);
                foreach ($history as $record):
                    $dt = new DateTime($record['created_at']);
                    $is_fine_applicable_this = ($late_entry_no >= 6 && isset($fine_data[$record['id']]));
                ?>
                    <tr>
                        <td><?= $serial++ ?></td>
                        <td><?= htmlspecialchars($record['status']) ?></td>
                        <td>
                            <?= ($record['period_or_reason'] === $most_used_reason) ? "<span class='most-used'>★ " . htmlspecialchars($record['period_or_reason']) . "</span>" : htmlspecialchars($record['period_or_reason']) ?>
                        </td>
                        <td><?= $dt->format('Y-m-d') ?></td>
                        <td>
    <?= $dt->format('h:i A') ?>
    <?php 
        if ($fine_data[$record['id']]['amount'] == 0) {
            // No fine for first 5 late entries!
            echo "<br><span style='color:#888;font-weight:bold;'>No Fine</span>";
        } elseif ($fine_data[$record['id']]['paid']) {
            echo "<br><span class='fine-paid-text'>Fine Paid<br><small>Paid on: " . date('d-M-Y h:i A', strtotime($fine_data[$record['id']]['paid_at'])) . "</small></span>";
        } else {
            echo "<br><span class='fine-pending'>Fine: ₹" . htmlspecialchars($fine_data[$record['id']]['amount']) . " Pending</span>";
        }
    ?>
</td>


                    </tr>
                <?php
                $late_entry_no--;
                endforeach;
               // Scan fine data for fines and unpaid count
$had_fine = false;
$pending_fines = 0;
foreach ($fine_data as $fd) {
    if ($fd['amount'] > 0) {
        $had_fine = true;
        if (!$fd['paid']) $pending_fines++;
    }
}


if ($had_fine && $pending_fines > 0) {
    // Show the pay bar only, no "All Fines Cleared"
    echo "<form method='POST' style='margin:10px 0;'>
        <input type='hidden' name='roll_no' value='".htmlspecialchars($student['roll_number'])."'>
        <input type='hidden' name='pay_all_fines' value='1'>
        <div style='display:flex; align-items:center; justify-content:space-between; 
                    background:#b30000; color:#fff; 
                    font-size:18px; font-weight:bold; 
                    border-radius:8px; padding:12px 18px 12px 24px;'>
            <span>
                🚨 Total Pending Fine: ₹{$latest_pending}
            </span>
            <button type='submit' 
                style='background:#009900; color:#fff; font-size:16px; 
                       font-weight:bold; padding:8px 22px; margin-left:16px;
                       border:none; border-radius:6px; cursor:pointer; box-shadow:0 2px 4px #0002;'>
                💰 Pay
            </button>
        </div>
    </form>";
}
elseif ($had_fine && $pending_fines == 0) {
    // Show "All Fines Cleared" only if fines exist AND are all paid
    echo "<div style='margin:10px 0; padding:12px; text-align:center; 
                   background:#006600; color:#fff; font-size:18px; 
                   font-weight:bold; border-radius:8px;'>
            ✅ All Fines Cleared
          </div>";
}


// Do NOT show anything if ($had_fine == false)
// That is, for <6 entries, no bar at all!

                ?>
            </table>

            <h3>Late Reasons Summary</h3>
            <canvas id="reasonChart" style="max-width: 700px; max-height: 400px;"></canvas>
            <script>
                const ctx = document.getElementById('reasonChart').getContext('2d');
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: <?= $reason_labels_json ?>,
                        datasets: [{
                            label: 'Number of Late Occurrences',
                            data: <?= $reason_values_json ?>,
                            backgroundColor: 'rgba(54, 162, 235, 0.7)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 } }
                        },
                        plugins: { legend: { display: false } }
                    }
                });
            </script>
        <?php else: ?>
           <!-- Return button (clears form and goes back) -->
    <div style="display: flex; justify-content: flex-end; margin-bottom: 10px;">
        <form method="get" action="late_hod_page.php">
            <button type="submit" 
                style="background:#ff4b4b; color:#fff; font-weight:bold; padding:8px 16px; border:none; border-radius:6px; cursor:pointer;">
                ⬅ Return
            </button>
        </form>
    </div>
            <p>No history found for selected reason.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
<!-- Wrapper with relative positioning -->
  <div class="relative max-w-7xl mx-auto pt-24">

    <!-- Back to Dashboard Button -->
    <a href="student_dashboard.php" style="
        position: absolute;
        top: 0;
        left: 0;
        display: inline-block;
        padding: 10px 18px;
        background-color: #ff4b4b;
        color: white;
        text-decoration: none;
        border-radius: 8px;
        font-weight: bold;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        transition: background 0.3s;
      " onmouseover="this.style.backgroundColor='#e04343'" 
         onmouseout="this.style.backgroundColor='#ff4b4b'">
      &larr; Back to Dashboard
    </a>
<?php if (!isset($show_history) || !$show_history): ?>
<!-- Buttons only visible on initial page -->
<div style="display:flex; gap:20px; margin-top:20px; justify-content:center;">
    <button onclick="loadReport('day')" style="...">Today-wise Report</button>
    <button onclick="loadReport('week')" style="...">Week-wise Report</button>
    <button onclick="loadReport('month')" style="...">Month-wise Report</button>
</div>
<?php endif; ?>


<!-- Report will load here -->
<div id="reportSection" style="margin-top:30px; text-align:center;"></div>
<script>
let currentReportType = 'day'; // default report type

function loadReport(type) {
    currentReportType = type; // store current type for filtering
    
    // Get current filter values if they exist
    let currentYear = '';
    let currentBranch = '';
    let currentRoll = '';
    
    const existingYearSelect = document.getElementById('yearSelect');
    const existingBranchSelect = document.getElementById('branchSelect');
    const existingRollSelect = document.getElementById('rollSelect');
    
    if (existingYearSelect) currentYear = existingYearSelect.value;
    if (existingBranchSelect) currentBranch = existingBranchSelect.value;
    if (existingRollSelect) currentRoll = existingRollSelect.value;
    
    let xhr = new XMLHttpRequest();
    xhr.open("POST", "fetch_report.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");

    xhr.onload = function() {
        if (this.status == 200) {
            document.getElementById("reportSection").innerHTML = this.responseText;

            // After report loads, attach filter handler
            const filterForm = document.getElementById('filterForm');
            if (filterForm) {
                filterForm.addEventListener('submit', function(e) {
                    e.preventDefault(); // prevent page reload
                    applyFilter();
                });
            }
            
            // Execute any inline scripts in the loaded content
            const scripts = document.getElementById("reportSection").querySelectorAll('script');
            scripts.forEach(script => {
                if (script.innerHTML) {
                    eval(script.innerHTML);
                }
            });
            
            // Restore previous filter values if they exist
            if (currentYear || currentBranch || currentRoll) {
                setTimeout(function() {
                    const yearSelect = document.getElementById('yearSelect');
                    const branchSelect = document.getElementById('branchSelect');
                    const rollSelect = document.getElementById('rollSelect');
                    
                    if (yearSelect && currentYear) yearSelect.value = currentYear;
                    if (branchSelect && currentBranch) branchSelect.value = currentBranch;
                    if (rollSelect && currentRoll) rollSelect.value = currentRoll;
                    
                    // Auto-apply filter if we have values
                    if (currentYear && currentBranch && currentRoll) {
                        applyFilter();
                    }
                }, 200);
            }
        }
    };

    // Send current filter values to maintain them
    let postData = "reportType=" + type;
    if (currentYear) postData += "&year=" + encodeURIComponent(currentYear);
    if (currentBranch) postData += "&branch=" + encodeURIComponent(currentBranch);
    if (currentRoll) postData += "&roll_no=" + encodeURIComponent(currentRoll);
    
    xhr.send(postData);
}
</script>
<script>
function applyFilter() {
    const year = document.getElementById('yearSelect').value;
    const branch = document.getElementById('branchSelect').value;
    const rollNo = document.getElementById('rollSelect').value;

    fetch("fetch_report.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "reportType=" + currentReportType + "&year=" + year + "&branch=" + branch + "&roll_no=" + rollNo
    })
    .then(res => res.text())
    .then(data => {
        document.getElementById("reportSection").innerHTML = data;

        // Reattach filter handler again after updating the HTML
        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.addEventListener('submit', function(e) {
                e.preventDefault();
                applyFilter();
            });
        }
        
        // Execute any inline scripts in the loaded content after filter
        const scripts = document.getElementById("reportSection").querySelectorAll('script');
        scripts.forEach(script => {
            if (script.innerHTML) {
                eval(script.innerHTML);
            }
        });
    });
}
</script>


</body>
</html>
