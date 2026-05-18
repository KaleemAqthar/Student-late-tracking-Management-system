<?php
session_start();
include 'studentlate_db.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

date_default_timezone_set('Asia/Kolkata');

$reasons = [
    "Hospital Visit", "Fever", "College Bus Delay", "RTC Bus Delay", "Train Gate Closed", "Family Problem",
    "Personal Issue", "Health Issues", "Went to Temple", "Overslept", "Medical Appointment",
    "Heavy Traffic", "Missed Transport", "Bike Problem", "Rain Delay", "Family Emergency",
    "Attended Ceremony", "Others"
];

$message = '';
$status = 'late';

$studentEmailSent = false;
$hodEmailSent = false;
$facultyEmailSent = false;

$roll_no = $_SESSION['student_roll'] ?? '';

if (empty($roll_no)) {
    echo "<p style='color:red;'>Access denied. Please <a href='loginpage.php'>login</a> first.</p>";
    exit;
}
function calculateFine($lateno) {
    if ($lateno <= 5) {
        return 0; // No fine for first 5 lates
    } elseif ($lateno >= 6 && $lateno <= 10) {
        return 10 + ($lateno - 6);
    } elseif ($lateno >= 11 && $lateno <= 15) {
        return 15 + ($lateno - 11);
    } elseif ($lateno >= 16 && $lateno <= 25) {
        return 20 + ($lateno - 16);
    } else {
        return 25 + ($lateno - 26);
    }
}


// Fetch student info and year/branch from student_assignment
$query = "SELECT s.*, sa.branch, sa.year 
          FROM signup s 
          LEFT JOIN student_assignment sa ON s.id = sa.signup_id 
          WHERE s.roll_number = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $roll_no);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc() ?: null;

if (!$student) {
    echo "<p style='color:red;'>Student record not found.</p>";
    exit;
}

// --- Submit late reason ---
if (isset($_POST['submit'])) {
    $reason = $_POST['reason'] ?? '';
    $reason = mysqli_real_escape_string($conn, $reason);

    // Automatically set 'period' based on current time (Asia/Kolkata)
    date_default_timezone_set('Asia/Kolkata');
    $current_hour = (int)date('H');
    $period = ($current_hour < 12) ? 'morning' : 'afternoon';

    // Now check if late entry already exists for this student in THIS period today
    $check_query = "SELECT COUNT(*) as count FROM attendance_issues WHERE roll_no = ? AND DATE(created_at) = CURDATE() AND period = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("ss", $roll_no, $period);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    $row = $check_result->fetch_assoc();

    if ($row['count'] >= 1) {
        // Already submitted for this period — block submission
        $message = "You have already submitted a late entry for the current time slot today.";
    } else {
        // Existing logic below — count all previous late entries
        $count_query = "SELECT COUNT(*) as late_count FROM attendance_issues WHERE roll_no = ?";
        $count_stmt = $conn->prepare($count_query);
        $count_stmt->bind_param("s", $roll_no);
        $count_stmt->execute();
        $count_result = $count_stmt->get_result();
        $late_count = 0;
        if ($count_result && $row = $count_result->fetch_assoc()) {
            $late_count = (int)$row['late_count'];
        }
        // Calculate fine starting from 6th late
        $fine_amount = 0;
        if ($late_count >= 5) {
            $fine_amount = 10 + ($late_count - 5);
        }
        // Insert late entry record including the assigned period
        $status = 'late'; // ensure status is set
        $insert_query = "INSERT INTO attendance_issues (roll_no, status, period_or_reason, period, created_at) 
                         VALUES (?, ?, ?, ?, NOW())";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("ssss", $roll_no, $status, $reason, $period);
        if ($insert_stmt->execute()) {
            $_SESSION['new_late_roll'] = $roll_no;
            $message = "Late reason submitted successfully.";
            // PHPMailer setup and emails (existing code unchanged)

            $mail = new PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'c35389645@gmail.com'; // Your Gmail
                $mail->Password = 'upac dwrl aenw onwk'; // App password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                $mail->setFrom('c35389645@gmail.com', 'SVPCET Late Portal');
                $times_late = $late_count + 1;
                $fine_amount = 0;
                if ($times_late > 5) {
                    $fine_amount = 10 + ($times_late - 6);
                }
                // Email to Student
                $mail->clearAddresses();
                $mail->clearAttachments();
                $mail->addAddress($student['mail_id'], $student['full_name']);
                $mail->isHTML(true);
                $mail->Subject = "Late Entry Notification - SVPCET";
                if ($times_late <= 5) {
                    $student_msg = "
                        Dear " . htmlspecialchars($student['full_name']) . ",<br><br>
                        You have been marked <strong>LATE</strong> today.<br>
                        <strong>Reason:</strong> " . htmlspecialchars($reason) . "<br>
                        <strong>Time:</strong> " . date('Y-m-d h:i A') . "<br><br>
                        Please ensure timely attendance in the future.<br><br>
                        Regards,<br>SVPCET Admin Team
                    ";
                } else {
                    $student_msg = "
                        Dear " . htmlspecialchars($student['full_name']) . ",<br><br>
                        You have been marked <strong>LATE</strong> for the <strong>" . $times_late . "th</strong> time.<br>
                        <strong>Reason:</strong> " . htmlspecialchars($reason) . "<br>
                        <strong>Time:</strong> " . date('Y-m-d h:i A') . "<br><br>
                        You need to pay a fine of <strong>₹" . $fine_amount . "</strong>.<br>
                        Please meet HOD Sir to get permission to continue attending classes.<br><br>
                        Regards,<br>SVPCET Admin Team
                    ";
                }
                $mail->Body = $student_msg;
                $mail->send();
                $studentEmailSent = true;
                // Email to HOD
                $mail->clearAddresses();
                $mail->clearAttachments();
                $mail->addAddress('viptharun65@gmail.com', 'HOD Name');
                $mail->Subject = "Student Late Entry Alert - SVPCET";
                if ($times_late <= 5) {
                    $hod_msg = "
                        Respected Sir/Madam,<br><br>
                        Student <strong>" . htmlspecialchars($student['full_name']) . " (Roll No: " . htmlspecialchars($student['roll_number']) . ")</strong><br>
                        Year: <strong>" . htmlspecialchars($student['year']) . "</strong>, Branch: <strong>" . htmlspecialchars($student['branch']) . "</strong><br>
                        Phone: <strong>" . htmlspecialchars($student['phone_number']) . "</strong><br>
                        has been marked <strong>LATE</strong> today.<br>
                        <strong>Reason:</strong> " . htmlspecialchars($reason) . "<br>
                        <strong>Time:</strong> " . date('Y-m-d h:i A') . "<br><br>
                        Kindly take necessary action.<br><br>
                        Regards,<br>SVPCET Admin Team
                    ";
                } else {
                    $hod_msg = "
                        Respected Sir/Madam,<br><br>
                        Student <strong>" . htmlspecialchars($student['full_name']) . " (Roll No: " . htmlspecialchars($student['roll_number']) . ")</strong><br>
                        Year: <strong>" . htmlspecialchars($student['year']) . "</strong>, Branch: <strong>" . htmlspecialchars($student['branch']) . "</strong><br>
                        Phone: <strong>" . htmlspecialchars($student['phone_number']) . "</strong><br>
                        has been marked <strong>LATE</strong> for the <strong>" . $times_late . "th</strong> time.<br>
                        Fine Amount: <strong>₹" . $fine_amount . "</strong><br><br>
                        Please get the fine amount from the student.<br>
                        Kindly meet the student and advise payment of the fine.<br><br>
                        Regards,<br>SVPCET Admin Team
                    ";
                }
                $mail->Body = $hod_msg;
                $mail->send();
                $hodEmailSent = true;
                // Faculty email sending removed as requested
            } catch (Exception $e) {
                $message .= "<br>Email could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }
        } else {
            $message = "Error submitting late entry.";
        }
    }
}


// --- View late history with fines and filters ---
$late_history = [];
$most_used_reason = '';
$reason_count = [];
$fine_data = [];

$show_only_history = false;

if (isset($_POST['view_only_history']) || isset($_POST['apply_filters'])) {
    // Build query with optional filters
    $filter_date = $_POST['filter_date'] ?? '';
    $filter_reason = $_POST['filter_reason'] ?? '';

    $query = "SELECT * FROM attendance_issues WHERE roll_no = ? AND status = 'late'";
    $params = [$roll_no];
    $types = "s";

    if ($filter_date) {
        $query .= " AND DATE(created_at) = ?";
        $params[] = $filter_date;
        $types .= "s";
    }

    if ($filter_reason) {
        $query .= " AND period_or_reason = ?";
        $params[] = $filter_reason;
        $types .= "s";
    }

    $query .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $late_history[] = $row;
        $reason = $row['period_or_reason'];
        $reason_count[$reason] = ($reason_count[$reason] ?? 0) + 1;
    }

    if (!empty($reason_count)) {
        arsort($reason_count);
        $most_used_reason = array_key_first($reason_count);
    }

    // Fetch paid fines for these entries
    if (!empty($late_history)) {
        $entry_ids = array_column($late_history, 'id');
        $in_clause = implode(',', array_map('intval', $entry_ids));
       $sql_paid = "SELECT late_entry_id, amount, paid_at FROM fines_paid WHERE roll_no = ? AND late_entry_id IN ($in_clause)";
$stmt_paid = $conn->prepare($sql_paid);
$stmt_paid->bind_param("s", $roll_no);
$stmt_paid->execute();
$paid_res = $stmt_paid->get_result();

$paid_map = [];
while ($rowp = $paid_res->fetch_assoc()) {
    $paid_map[$rowp['late_entry_id']] = [
        'amount' => $rowp['amount'],
        'paid_at' => $rowp['paid_at']
    ];
}
$total_late = count($late_history);
foreach ($late_history as $i => $entry) {
    $lateno = $total_late - $i;
    $amt = calculateFine($lateno);
    $paid = isset($paid_map[$entry['id']]);
    $paid_at = $paid ? $paid_map[$entry['id']]['paid_at'] : null;
    $fine_data[$entry['id']] = [
        'amount'  => $amt,
        'paid'    => $paid,
        'paid_at' => $paid_at
    ];
}

        
    }

    $show_only_history = true;
}

// Prepare JSON for chart
$reason_labels = array_keys($reason_count);
$reason_values = array_values($reason_count);

$reason_labels_json = json_encode($reason_labels);
$reason_values_json = json_encode($reason_values);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Late Coming System - SVPCET</title>
    <link rel="stylesheet" href="studentlate_style.css">
    <style>
        .top-bar .filter-form div {
            display: flex;
            flex-direction: column;
        }
        .top-bar .filter-form div + div {
            margin-left: 10px;
        }

        .most-used {
            color: red;
            font-weight: bold;
        }

        .fine-pending {
            color: red;
            font-weight: bold;
        }

        .fine-paid-text {
            color: green;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .top-bar .filter-form {
                flex-direction: column;
                gap: 10px;
            }
        }

        .message-box {
            margin-top: 12px;
            color: green;
            font-weight: bold;
        }

        .email-status {
            font-weight: normal;
            font-size: 0.9em;
            margin-top: 4px;
        }
        .email-status.error {
            color: red;
        }
    </style>

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="container">

    <h2>Late Coming System</h2>

    <?php if ($show_only_history): ?>
        <div class="top-bar">
            <form method="POST" class="filter-form">
                <div>
                    <label for="filter_date">Date:</label>
                    <input type="date" name="filter_date" id="filter_date" value="<?= htmlspecialchars($_POST['filter_date'] ?? '') ?>">
                </div>
                <div>
                    <label for="filter_reason">Reason:</label>
                    <select name="filter_reason" id="filter_reason">
                        <option value="">-- All Reasons --</option>
                        <?php
                        foreach ($reasons as $r) {
                            $selected = (($_POST['filter_reason'] ?? '') === $r) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($r) . "\" $selected>" . htmlspecialchars($r) . "</option>";
                        }
                        ?>
                    </select>
                </div>
                <button type="submit" name="apply_filters" class="btn">Apply</button>
            </form>
            <form method="POST" class="return-form" style="margin-left: 10px;">
                <button type="submit" class="btn">Return</button>
            </form>
        </div>

        <h3>Latecomer History (Only):</h3>
        <?php if (!empty($late_history)): ?>
            <table>
    <tr>
        <th>S.No.</th>
        <th>Status</th>
        <th>Reason</th>
        <th>Date</th>
        <th>Time / Fine</th>
    </tr>
    <?php
    $serial = 1;
    $late_entry_no = count($late_history);
    foreach ($late_history as $record):
        $dt = new DateTime($record['created_at']);
    ?>
        <tr>
            <td><?= $serial++ ?></td>
            <td><?= htmlspecialchars($record['status']) ?></td>
            <td>
                <?= ($record['period_or_reason'] === $most_used_reason)
                    ? "<span class='most-used'>★ " . htmlspecialchars($record['period_or_reason']) . "</span>"
                    : htmlspecialchars($record['period_or_reason']) ?>
            </td>
            <td><?= $dt->format('Y-m-d') ?></td>
            <td>
                <?= $dt->format('h:i A') ?>
                <?php
                if (isset($fine_data[$record['id']])) {
                    if ($fine_data[$record['id']]['amount'] == 0) {
                        echo "<br><span style='color:#888; font-weight:bold;'>No Fine</span>";
                    } elseif ($fine_data[$record['id']]['paid']) {
                        echo "<br><span class='fine-paid-text'>
                                Fine Paid<br>
                                <small>Paid on: " . date('d-M-Y h:i A', strtotime($fine_data[$record['id']]['paid_at'])) . "</small>
                              </span>";
                    } else {
                        echo "<br><span class='fine-pending'>Fine: ₹" . htmlspecialchars($fine_data[$record['id']]['amount']) . " Pending</span>";
                    }
                } else {
                    // If fine data is missing for this entry, show fallback
                    echo "<br><span style='color:#888;'>No Fine Info</span>";
                }
                ?>
            </td>
        </tr>
    <?php
        $late_entry_no--;
    endforeach;
    ?>
</table>

        <?php else: ?>
            <p>No matching late records found.</p>
        <?php endif; ?>

        <h3>Late Reasons Summary</h3>
        <canvas id="reasonChart" style="max-width: 700px; max-height: 400px;"></canvas>

        <script>
            const ctx = document.getElementById('reasonChart').getContext('2d');
            const reasonChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: <?= $reason_labels_json ?>,
                    datasets: [{
                        label: 'Number of Late Occurrences',
                        data: <?= $reason_values_json ?>,
                        backgroundColor: 'rgba(255, 99, 132, 0.7)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1,
                        hoverBackgroundColor: 'rgba(255, 99, 132, 0.9)',
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { stepSize: 1 }
                        }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        </script>

    <?php exit; endif; ?>

    <!-- View History Button -->
    <form method="POST" class="right-align" style="margin-bottom: 20px;">
        <button type="submit" name="view_only_history" class="btn">View All Late History</button>
    </form>

    <!-- Student Info -->
    <fieldset>
        
        <div class="student-box">
        <h3>🎓 Student Details</h3>
        <p><strong>Name:</strong> <?= htmlspecialchars($student['full_name'] ?? 'No data') ?></p>
        <p><strong>Roll Number:</strong> <?= htmlspecialchars($roll_no) ?></p>
        <p><strong>Gender:</strong> <?= htmlspecialchars($student['gender'] ?? 'No data') ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($student['phone_number'] ?? 'No data') ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($student['mail_id'] ?? 'No data') ?></p>
    </fieldset>

    <!-- Late Reason Submission -->
    <div class="form-area">
        <form method="POST">
            <fieldset>
                <legend>Reason for Being Late</legend>
                <label for="reason">Select Reason:</label><br>
                <select name="reason" id="reason" required>
                    <option value="">-- Select Reason --</option>
                    <?php foreach ($reasons as $r): ?>
                        <option value="<?= htmlspecialchars($r) ?>"><?= htmlspecialchars($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </fieldset>

            <button type="submit" name="submit" class="btn">Submit</button>

            <!-- Message display below submit button -->
            <?php if ($message): ?>
                <div class="message-box"><?= $message ?></div>

                <div class="email-status">
                    <?php if ($studentEmailSent): ?>
                        Message sent successfully to Student.<br>
                    <?php else: ?>
                        <span class="error">Message not sent to Student.</span><br>
                    <?php endif; ?>

                    <?php if ($hodEmailSent): ?>
                        Message sent successfully to HOD.<br>
                    <?php else: ?>
                        <span class="error">Message not sent to HOD.</span><br>
                    <?php endif; ?>

                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php include 'idle_warning_box.php'; ?>
<script src="idle.js"></script>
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
</body>
</html>
