<?php
session_start();
include 'studentlate_db.php';

$student = null;
$history = [];
$message = '';
$show_history = false;

// Clear session highlight if already seen
if (isset($_POST['roll_no']) && isset($_SESSION['new_late_roll'])) {
    if ($_POST['roll_no'] === $_SESSION['new_late_roll']) {
        unset($_SESSION['new_late_roll']);
    }
}

function fetchStudent($conn, $roll_no) {
    $query = "SELECT s.*, sa.branch, sa.year 
              FROM signup s 
              LEFT JOIN student_assignment sa ON s.id = sa.signup_id 
              WHERE s.roll_number = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $roll_no);
    $stmt->execute();
    $result = $stmt->get_result();
    return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['roll_no'])) {
    $roll_no = $_POST['roll_no'];

    if (isset($_POST['view_history'])) {
        $student = fetchStudent($conn, $roll_no);
        if ($student) {
            $res = mysqli_query($conn, "SELECT * FROM attendance_issues WHERE roll_no='$roll_no' ORDER BY created_at DESC");
            while ($r = mysqli_fetch_assoc($res)) {
                $history[] = $r;
            }
            $show_history = true;
        } else {
            $message = "Student not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Late History</title>
    <link rel="stylesheet" href="studentlate_style.css">
    <script>
    function fetchRollNumbers() {
        const year = document.getElementById("year").value;
        const branch = document.getElementById("branch").value;

        if (year && branch) {
            const xhr = new XMLHttpRequest();
            xhr.open("POST", "get_rolls_by_year_branch.php", true);
            xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhr.onload = function () {
                document.getElementById("roll_no").innerHTML = this.responseText;
            };
            xhr.send("year=" + encodeURIComponent(year) + "&branch=" + encodeURIComponent(branch));
        } else {
            document.getElementById("roll_no").innerHTML = '<option value="">-- Select Roll Number --</option>';
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        if (document.getElementById("year").value && document.getElementById("branch").value) {
            fetchRollNumbers();
        }
    });
    </script>
</head>
<body>
<div class="container">
    <h2>Student Late Coming History</h2>

    <?php if ($message): ?>
        <p style="color:red;"><strong><?= htmlspecialchars($message) ?></strong></p>
    <?php endif; ?>

    <form method="POST">
        <label>Select Year:</label>
        <select name="year" id="year" onchange="fetchRollNumbers()" required>
            <option value="">-- Select Year --</option>
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <option value="<?= $i ?>" <?= ($_POST['year'] ?? '') == $i ? 'selected' : '' ?>><?= $i ?> Year</option>
            <?php endfor; ?>
        </select>

        <label>Select Branch:</label>
        <select name="branch" id="branch" onchange="fetchRollNumbers()" required>
            <?php
            $branches = ['CDS', 'CSE', 'AI ML', 'CAI', 'CIVIL', 'MECH', 'EEE', 'ECE'];
            echo '<option value="">-- Select Branch --</option>';
            foreach ($branches as $br) {
                $selected = ($_POST['branch'] ?? '') === $br ? 'selected' : '';
                echo "<option value=\"$br\" $selected>$br</option>";
            }
            ?>
        </select>

        <label>Select Roll Number:</label>
        <select name="roll_no" id="roll_no" required>
            <option value="">-- Select Roll Number --</option>
            <!-- Will be loaded by JS -->
        </select>

        <button type="submit" name="view_history">View History</button>
    </form>

    <?php if ($student): ?>
        <hr>
        <h3>Student Details:</h3>
        <p><strong>Name:</strong> <?= htmlspecialchars($student['full_name']) ?></p>
        <p><strong>Roll Number:</strong> <?= htmlspecialchars($student['roll_number']) ?></p>
        <p><strong>Year:</strong> <?= htmlspecialchars($student['year']) ?></p>
        <p><strong>Branch:</strong> <?= htmlspecialchars($student['branch']) ?></p>
    <?php endif; ?>

    <?php if ($show_history): ?>
        <h3>Latecomer History</h3>
        <?php if (!empty($history)): ?>
            <table>
                <tr><th>Status</th><th>Reason</th><th>Date</th><th>Time</th></tr>
                <?php foreach ($history as $record): ?>
                    <?php $dt = new DateTime($record['created_at']); ?>
                    <tr>
                        <td><?= htmlspecialchars($record['status']) ?></td>
                        <td><?= htmlspecialchars($record['period_or_reason']) ?></td>
                        <td><?= $dt->format('Y-m-d') ?></td>
                        <td><?= $dt->format('h:i A') ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>No history found.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
