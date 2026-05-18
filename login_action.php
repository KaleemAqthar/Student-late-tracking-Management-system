<?php
session_start();
include 'config.php';

// Get inputs
$login_input = isset($_POST['login_input']) ? trim($_POST['login_input']) : '';
$password    = isset($_POST['password']) ? $_POST['password'] : '';


// Input validation
if (empty($login_input) || empty($password)) {
    echo "<script>alert('Please fill all fields.'); window.location.href='loginpage.php';</script>";
    exit();
}

// Fetch user by phone number, email, or full name
$stmt = $conn->prepare("SELECT * FROM signup WHERE phone_number = ? OR mail_id = ? OR full_name = ?");
$stmt->bind_param("sss", $login_input, $login_input, $login_input);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();

    // 🔐 Check if the account is locked
    if ($user['is_locked'] == 1) {
        $_SESSION['lock_reason']   = $user['lock_reason'] ?? 'No reason provided.';
        $_SESSION['student_roll']  = $user['roll_number']; 
        header("Location: studentlateform.php"); 
        exit();
    }

    // ✅ Verify password
    if (password_verify($password, $user['password'])) {
        $_SESSION['login_time'] = time();

        // ✅ Set role-based session and redirect
        switch ($user['role']) {
            case 'hod':
                $_SESSION['hod_phone'] = $user['phone_number'];
                $_SESSION['name']      = $user['full_name'];
                header("Location: hod_dashboard.php");
                break;

            case 'faculty':
                $_SESSION['faculty_email'] = $user['mail_id'];
                header("Location: faculty_dashboard.php");
                break;

            case 'student':
                $_SESSION['student_roll'] = $user['roll_number'];
                header("Location: studentlateform.php");
                break;

    

            default:
                echo "<script>alert('Unknown role.'); window.location.href='loginpage.php';</script>";
        }
        exit();
    } else {
        echo "<script>alert('Incorrect password.'); window.location.href='loginpage.php';</script>";
    }
} else {
    echo "<script>alert('User not found.'); window.location.href='loginpage.php';</script>";
}

// Cleanup
$stmt->close();
$conn->close();
?>
