<?php
include 'studentlate_db.php';

// Get values from POST
$type    = $_POST['reportType'] ?? '';
$year    = $_POST['year'] ?? '';
$branch  = $_POST['branch'] ?? '';
$roll_no = $_POST['roll_no'] ?? '';

if ($type) {
    // Date range
    if ($type === 'day') {
        $start = date('Y-m-d 00:00:00');
        $end   = date('Y-m-d 23:59:59');
    } elseif ($type === 'week') {
        $start = date('Y-m-d 00:00:00', strtotime('monday this week'));
        $end   = date('Y-m-d 23:59:59', strtotime('sunday this week'));
    } elseif ($type === 'month') {
        $start = date('Y-m-01 00:00:00');
        $end   = date('Y-m-t 23:59:59');
    } else {
        exit("❌ Invalid report type.");
    }

    // SQL with fine join
    $sql = "SELECT 
                s.roll_number, 
                s.full_name, 
                sa.year, 
                sa.branch, 
                ai.id AS late_id,
                ai.created_at, 
                ai.period_or_reason,
                COALESCE(fp.amount, 0) AS fine_amount,
                CASE 
                    WHEN fp.amount IS NULL THEN 'Not Paid'
                    WHEN fp.amount = 0 THEN 'No Fine'
                    ELSE CONCAT('₹', fp.amount, ' Paid')
                END AS fine_status
            FROM attendance_issues ai
            JOIN signup s ON ai.roll_no = s.roll_number
            JOIN student_assignment sa ON s.id = sa.signup_id
            LEFT JOIN fines_paid fp ON ai.id = fp.late_entry_id
            WHERE ai.status='late'
              AND ai.created_at BETWEEN ? AND ?";

    $params = [$start, $end];
    $types  = "ss";

    // Filters
    if ($year !== '' && $year !== 'all') {
        $sql .= " AND sa.year = ?";
        $params[] = $year;
        $types   .= "s";
    }
    if ($branch !== '' && $branch !== 'all') {
        $sql .= " AND sa.branch = ?";
        $params[] = $branch;
        $types   .= "s";
    }
    if ($roll_no !== '') {
        $sql .= " AND s.roll_number = ?";
        $params[] = $roll_no;
        $types   .= "s";
    }

    $sql .= " ORDER BY ai.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    echo "<h3 style='margin-bottom:15px; text-align:center;'>" . ucfirst($type) . " Report</h3>";

    // 🔹 Filter form
    echo "
    <form id='filterForm' style='margin:20px; text-align:center;'>
        <input type='hidden' name='reportType' value='{$type}'>
        
        <label for='yearSelect' style='font-size:14px; margin-right:5px;'>Year:</label>
        <select name='year' id='yearSelect' style='padding:3px 6px; font-size:13px; border-radius:5px;'>
            <option value='all' ".($year==='all'?'selected':'').">All Years</option>
            <option value='1' ".($year==='1'?'selected':'').">1st Year</option>
            <option value='2' ".($year==='2'?'selected':'').">2nd Year</option>
            <option value='3' ".($year==='3'?'selected':'').">3rd Year</option>
            <option value='4' ".($year==='4'?'selected':'').">4th Year</option>
        </select>

        <label for='branchSelect' style='font-size:14px; margin-left:20px; margin-right:5px;'>Branch:</label>
        <select name='branch' id='branchSelect' style='padding:3px 6px; font-size:13px; border-radius:5px;'>
            <option value='all' ".($branch==='all'?'selected':'').">All Branches</option>
            <option value='CDS' ".($branch==='CDS'?'selected':'').">CDS</option>
            <option value='CSE' ".($branch==='CSE'?'selected':'').">CSE</option>
            <option value='AI ML' ".($branch==='AI ML'?'selected':'').">AI ML</option>
            <option value='CAI' ".($branch==='CAI'?'selected':'').">CAI</option>
            <option value='CIVIL' ".($branch==='CIVIL'?'selected':'').">CIVIL</option>
            <option value='MECH' ".($branch==='MECH'?'selected':'').">MECH</option>
            <option value='EEE' ".($branch==='EEE'?'selected':'').">EEE</option>
            <option value='ECE' ".($branch==='ECE'?'selected':'').">ECE</option>
        </select>

        <label for='rollSelect' style='font-size:14px; margin-left:20px; margin-right:5px;'>Roll Number:</label>
        <div style='position:relative; display:inline-block;'>
            <input type='text' name='roll_no' id='rollSelect' placeholder='Type roll or name...' 
                   style='padding:3px 6px; font-size:13px; border-radius:5px; border:1px solid #ccc; width:200px;'
                   value='".htmlspecialchars($roll_no)."' autocomplete='off'>
            <div id='reportSuggestions' style='position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #ddd; border-radius:4px; max-height:200px; overflow-y:auto; z-index:1000; display:none;'></div>
        </div>

        <button type='submit' 
            style='margin-left:20px; background:#1976d2; color:#fff; border:none; border-radius:6px; padding:6px 15px; font-size:13px; cursor:pointer;'>
            Filter
        </button>
    </form>";

    // 🔹 Table
    if ($res->num_rows > 0) {
        $rows = $res->fetch_all(MYSQLI_ASSOC);
        $latestTime = $rows[0]['created_at'];

        echo "<table border='1' cellpadding='8' style='border-collapse:collapse;margin:auto;'>
                <tr style='background:#333; color:#fff;'>
                    <th>S.No</th>
                    <th>Year</th>
                    <th>Branch</th>
                    <th>Roll Number</th>
                    <th>Student Name</th>
                    <th>Reason</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Fine</th>
                </tr>";

        $yearColors = [
            '1' => '#ffe0e0',
            '2' => '#e0f7e0',
            '3' => '#e0e7ff',
            '4' => '#fff5cc'
        ];

        $i=1;
        foreach ($rows as $row) {
            $dt = new DateTime($row['created_at']);
            $bgColor = $yearColors[$row['year']] ?? "#ffffff";
            $highlight = ($row['created_at'] === $latestTime) 
                ? "background:#ff4d4d; color:#fff; font-weight:bold;"
                : "background:{$bgColor};";

            echo "<tr style='{$highlight}'>
                    <td>{$i}</td>
                    <td>{$row['year']}</td>
                    <td>{$row['branch']}</td>
                    <td>{$row['roll_number']}</td>
                    <td>{$row['full_name']}</td>
                    <td>{$row['period_or_reason']}</td>
                    <td>".$dt->format('Y-m-d')."</td>
                    <td>".$dt->format('h:i A')."</td>
                    <td>{$row['fine_status']}</td>
                  </tr>";
            $i++;
        }
        echo "</table>";
    } else {
        echo "<p style='color:red; text-align:center;'>No late students found in this $type.</p>";
    }

    // 🔹 Roll autocomplete
    echo "
    <script>
    document.getElementById('rollSelect').addEventListener('input', function() {
        const query = this.value.trim();
        const year = document.getElementById('yearSelect').value;
        const branch = document.getElementById('branchSelect').value;
        
        if (query.length < 1) {
            document.getElementById('reportSuggestions').style.display = 'none';
            return;
        }
        
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'get_roll_suggestions.php', true);
        xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (this.responseText.trim()) {
                document.getElementById('reportSuggestions').innerHTML = this.responseText;
                document.getElementById('reportSuggestions').style.display = 'block';
            } else {
                document.getElementById('reportSuggestions').style.display = 'none';
            }
        };
        xhr.send('year=' + encodeURIComponent(year) + '&branch=' + encodeURIComponent(branch) + '&term=' + encodeURIComponent(query) + '&context=report');
    });

    function selectReportRoll(roll) {
        document.getElementById('rollSelect').value = roll;
        document.getElementById('reportSuggestions').style.display = 'none';
    }

    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('suggestion') && e.target.closest('#reportSuggestions')) {
            const roll = e.target.getAttribute('onclick').match(/'([^']+)'/)[1];
            selectReportRoll(roll);
        } else if (!e.target.closest('#rollSelect') && !e.target.closest('#reportSuggestions')) {
            document.getElementById('reportSuggestions').style.display = 'none';
        }
    });
    </script>";
}
?>
