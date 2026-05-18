
<?php
include 'config.php';

if(isset($_POST['register']))
{
    $full_name    = trim($_POST['full_name']);
    $roll_number  = trim($_POST['roll_number']);
    $phone_number = trim($_POST['phone_number']);
    $mail_id      = trim($_POST['mail_id']);
    $password     = trim($_POST['password']);
    $gender       = trim($_POST['gender']);
    $role         = 'student';

    // Encrypt Password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Check Existing User
    $check = $conn->prepare("SELECT * FROM signup WHERE roll_number=? OR phone_number=? OR mail_id=?");
    $check->bind_param("sss", $roll_number, $phone_number, $mail_id);
    $check->execute();
    $result = $check->get_result();

    if($result->num_rows > 0)
    {
        echo "<script>alert('Student already registered');</script>";
    }
    else
    {
        // Photo Upload
        $photo_name = $_FILES['photo']['name'];
        $tmp_name   = $_FILES['photo']['tmp_name'];

        if(!empty($photo_name))
        {
            $new_photo = time() . '_' . $photo_name;
            move_uploaded_file($tmp_name, 'uploads/' . $new_photo);
        }
        else
        {
            $new_photo = '';
        }

        // Insert Query
        $stmt = $conn->prepare("INSERT INTO signup(full_name, roll_number, phone_number, mail_id, password, gender, role, photo)
        VALUES(?,?,?,?,?,?,?,?)");

        $stmt->bind_param(
            "ssssssss",
            $full_name,
            $roll_number,
            $phone_number,
            $mail_id,
            $hashed_password,
            $gender,
            $role,
            $new_photo
        );

        if($stmt->execute())
        {
            echo "<script>alert('Registration Successful'); window.location.href='loginpage.php';</script>";
        }
        else
        {
            echo "<script>alert('Registration Failed');</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:linear-gradient(135deg,#b53f55,#225e9e);
    padding:30px;
}

.container{
    width:450px;
    background:rgba(255,255,255,0.08);
    border-radius:20px;
    padding:35px;
    backdrop-filter:blur(18px);
    box-shadow:0 8px 32px rgba(0,0,0,0.3);
    border:1px solid rgba(255,255,255,0.2);
    animation:fadeIn 0.5s ease-in-out;
}

h1{
    text-align:center;
    color:white;
    margin-bottom:25px;
}

.input-box{
    margin-bottom:18px;
}

.input-box label{
    color:#fff;
    display:block;
    margin-bottom:8px;
    font-size:14px;
}

.input-box input,
.input-box select{
    width:100%;
    padding:13px;
    border:none;
    border-radius:12px;
    background:rgba(255,255,255,0.15);
    color:white;
    outline:none;
    font-size:15px;
    border:1px solid rgba(255,255,255,0.2);
}

.input-box input::placeholder{
    color:rgba(255,255,255,0.6);
}

.input-box input:focus,
.input-box select:focus{
    border-color:#90caf9;
}

select option{
    color:black;
}

.btn{
    width:100%;
    padding:14px;
    border:none;
    border-radius:12px;
    background:rgba(255,255,255,0.2);
    color:white;
    font-size:16px;
    cursor:pointer;
    font-weight:bold;
    transition:0.3s;
}

.btn:hover{
    background:rgba(255,255,255,0.3);
    transform:scale(1.02);
}

.link{
    text-align:center;
    margin-top:18px;
    color:white;
}

.link a{
    color:#d7ebff;
    text-decoration:none;
    font-weight:bold;
}

.link a:hover{
    text-decoration:underline;
}

@keyframes fadeIn{
    from{
        opacity:0;
        transform:translateY(20px);
    }
    to{
        opacity:1;
        transform:translateY(0);
    }
}
</style>
</head>

<body>

<div class="container">

<h1><i class="fa-solid fa-user-graduate"></i> Student Register</h1>

<form method="POST" enctype="multipart/form-data">

<div class="input-box">
<label>Full Name</label>
<input type="text" name="full_name" placeholder="Enter Full Name" required>
</div>

<div class="input-box">
<label>Roll Number</label>
<input type="text" name="roll_number" placeholder="Enter Roll Number" required>
</div>

<div class="input-box">
<label>Phone Number</label>
<input type="text" name="phone_number" placeholder="Enter Phone Number" required>
</div>

<div class="input-box">
<label>Email ID</label>
<input type="email" name="mail_id" placeholder="Enter Email ID" required>
</div>

<div class="input-box">
<label>Password</label>
<input type="password" name="password" placeholder="Enter Password" required>
</div>

<div class="input-box">
<label>Gender</label>
<select name="gender" required>
<option value="">Select Gender</option>
<option value="male">Male</option>
<option value="female">Female</option>
<option value="other">Other</option>
</select>
</div>

<div class="input-box">
<label>Upload Photo</label>
<input type="file" name="photo">
</div>

<button type="submit" class="btn" name="register">
<i class="fa-solid fa-user-plus"></i> Register
</button>

</form>

<div class="link">
Already have an account?
<a href="loginpage.php">Login Here</a>
</div>

</div>

</body>
</html>
