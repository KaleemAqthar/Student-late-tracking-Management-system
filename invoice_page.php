<?php
include 'studentlate_db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Fine Invoice</title>
  <link rel="stylesheet" href="studentlate_style.css">
</head>
<body>
<div class="container">
<?php
// Get filters
$type    = $_POST['reportType'] ?? 'day';
$year    = $_POST['year'] ?? 'all';
$branch  = $_POST['branch'] ?? 'all';
$roll_no = $_POST['roll_no'] ?? '';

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
} elseif ($type === 'year') {
    $start = date('Y-01-01 00:00:00');
    $end   = date('Y-12-31 23:59:59');
} else {
    $start = '1970-01-01 00:00:00';
    $end   = date('Y-m-d 23:59:59');
}

// SQL for invoice
$sql = "SELECT 
            s.roll_number,
            s.full_name,
            sa.year,
            sa.branch,
            fp.amount,
            fp.paid_at,
            ai.period_or_reason
        FROM fines_paid fp
        JOIN attendance_issues ai ON fp.late_entry_id = ai.id
        JOIN signup s ON fp.roll_no = s.roll_number
        JOIN student_assignment sa ON s.id = sa.signup_id
        WHERE fp.paid_at BETWEEN ? AND ?";

$params = [$start, $end];
$types  = "ss";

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

$sql .= " ORDER BY fp.paid_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

// ===== Heading =====
echo "<h2>".ucfirst($type)." Fine Invoice</h2>";

// ===== Report Type Buttons =====
echo "
<div class='top-bar'>
  <div class='filter-form'>
    <form method='POST'>
      <input type='hidden' name='reportType' value='day'>
      <input type='hidden' name='year' value='{$year}'>
      <input type='hidden' name='branch' value='{$branch}'>
      <input type='hidden' name='roll_no' value='{$roll_no}'>
      <button type='submit' class='btn ".($type==='day'?'active':'')."'>Day</button>
    </form>
    <form method='POST'>
      <input type='hidden' name='reportType' value='week'>
      <input type='hidden' name='year' value='{$year}'>
      <input type='hidden' name='branch' value='{$branch}'>
      <input type='hidden' name='roll_no' value='{$roll_no}'>
      <button type='submit' class='btn ".($type==='week'?'active':'')."'>Week</button>
    </form>
    <form method='POST'>
      <input type='hidden' name='reportType' value='month'>
      <input type='hidden' name='year' value='{$year}'>
      <input type='hidden' name='branch' value='{$branch}'>
      <input type='hidden' name='roll_no' value='{$roll_no}'>
      <button type='submit' class='btn ".($type==='month'?'active':'')."'>Month</button>
    </form>
    <form method='POST'>
      <input type='hidden' name='reportType' value='year'>
      <input type='hidden' name='year' value='{$year}'>
      <input type='hidden' name='branch' value='{$branch}'>
      <input type='hidden' name='roll_no' value='{$roll_no}'>
      <button type='submit' class='btn ".($type==='year'?'active':'')."'>Year</button>
    </form>
  </div>
</div>
";

// ===== Filter Form =====
echo "
<form method='POST' class='filter-form'>
  <input type='hidden' name='reportType' value='{$type}'>

  <div class='form-group'>
    <label for='yearSelect'>Year:</label>
    <select name='year' id='yearSelect'>
        <option value='all' ".($year==='all'?'selected':'').">All</option>
        <option value='1' ".($year==='1'?'selected':'').">1st</option>
        <option value='2' ".($year==='2'?'selected':'').">2nd</option>
        <option value='3' ".($year==='3'?'selected':'').">3rd</option>
        <option value='4' ".($year==='4'?'selected':'').">4th</option>
    </select>
  </div>

  <div class='form-group'>
    <label for='branchSelect'>Branch:</label>
    <select name='branch' id='branchSelect'>
        <option value='all' ".($branch==='all'?'selected':'').">All</option>
        <option value='CDS' ".($branch==='CDS'?'selected':'').">CDS</option>
        <option value='CSE' ".($branch==='CSE'?'selected':'').">CSE</option>
        <option value='AI ML' ".($branch==='AI ML'?'selected':'').">AI ML</option>
        <option value='CAI' ".($branch==='CAI'?'selected':'').">CAI</option>
        <option value='CIVIL' ".($branch==='CIVIL'?'selected':'').">CIVIL</option>
        <option value='MECH' ".($branch==='MECH'?'selected':'').">MECH</option>
        <option value='EEE' ".($branch==='EEE'?'selected':'').">EEE</option>
        <option value='ECE' ".($branch==='ECE'?'selected':'').">ECE</option>
    </select>
  </div>

  <div class='form-group'>
    <label for='rollSelect'>Roll No:</label>
    <div style='position:relative;'>
      <input type='text' name='roll_no' id='rollSelect' placeholder='Type roll or name...' value='".htmlspecialchars($roll_no)."' autocomplete='off'>
      <div id='invoiceSuggestions' class='suggestions-box'></div>
    </div>
  </div>

  <button type='submit' class='btn'>Filter</button>
</form>
";

if ($res->num_rows > 0) {
    $rows = $res->fetch_all(MYSQLI_ASSOC);
    $latestTime = $rows[0]['paid_at'];
    $total = 0;

    echo "<table>
            <tr>
                <th>S.No</th>
                <th>Year</th>
                <th>Branch</th>
                <th>Roll No</th>
                <th>Name</th>
                <th>Reason</th>
                <th>Fine Amount</th>
                <th>Paid Date</th>
                <th>Paid Time</th>
            </tr>";

    $i=1;
    foreach ($rows as $row) {
        $dt = new DateTime($row['paid_at']);
        $total += $row['amount'];

        $highlight = ($row['paid_at'] === $latestTime) 
            ? "style='background:#ff4d4d; color:#fff; font-weight:bold;'"
            : "";

        echo "<tr {$highlight}>
                <td>{$i}</td>
                <td>{$row['year']}</td>
                <td>{$row['branch']}</td>
                <td>{$row['roll_number']}</td>
                <td>{$row['full_name']}</td>
                <td>{$row['period_or_reason']}</td>
                <td>₹".number_format($row['amount'],2)."</td>
                <td>".$dt->format('Y-m-d')."</td>
                <td>".$dt->format('h:i A')."</td>
              </tr>";
        $i++;
    }

    echo "<tr style='font-weight:bold;background:#f1faff;'>
            <td colspan='6' style='text-align:right;'>Total:</td>
            <td colspan='3'>₹".number_format($total,2)."</td>
          </tr>";
    echo "</table>";

} else {
    echo "<p style='text-align:center;color:red;'>No fines found in this $type.</p>";
}

$stmt->close();
$conn->close();
?>
</div>

<script>
// Autocomplete for roll number
document.getElementById('rollSelect').addEventListener('input', function() {
    const query = this.value.trim();
    const year = document.getElementById('yearSelect').value;
    const branch = document.getElementById('branchSelect').value;

    if (query.length < 1) {
        document.getElementById('invoiceSuggestions').style.display = 'none';
        return;
    }

    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'get_roll_suggestions.php', true);
    xhr.setRequestHeader('Content-type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (this.responseText.trim()) {
            document.getElementById('invoiceSuggestions').innerHTML = this.responseText;
            document.getElementById('invoiceSuggestions').style.display = 'block';
        } else {
            document.getElementById('invoiceSuggestions').style.display = 'none';
        }
    };
    xhr.send('year=' + encodeURIComponent(year) + '&branch=' + encodeURIComponent(branch) + '&term=' + encodeURIComponent(query) + '&context=invoice');
});

function selectInvoiceRoll(roll) {
    document.getElementById('rollSelect').value = roll;
    document.getElementById('invoiceSuggestions').style.display = 'none';
}

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('suggestion') && e.target.closest('#invoiceSuggestions')) {
        const roll = e.target.getAttribute('onclick').match(/'([^']+)'/)[1];
        selectInvoiceRoll(roll);
    } else if (!e.target.closest('#rollSelect') && !e.target.closest('#invoiceSuggestions')) {
        document.getElementById('invoiceSuggestions').style.display = 'none';
    }
});
</script>
</body>
</html>
