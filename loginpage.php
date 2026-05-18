<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css">

  <style>
    * {
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(135deg, #b53f55, #225e9e);
      margin: 0;
      padding: 0;
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
    }

    .box {
      width: 400px;
      background: rgba(255, 255, 255, 0.08);
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.2);
      overflow: hidden;
    }

    .box {
  width: 400px;
  background: rgba(255, 255, 255, 0.08);
  border-radius: 20px;
  padding: 30px;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.35);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border: 1px solid rgba(255, 255, 255, 0.2);
  animation: fadeIn 0.6s ease-in-out;
  transition: transform 0.4s ease, width 0.5s ease;
  overflow: hidden;
  transform: scale(1); /* 🔵 initial scale */
}

.box:hover {
  transform: scale(1.05); /* 🔵 Zoom in on hover */
}


    h2 {
      text-align: center;
      color: #ffffff;
      margin-bottom: 25px;
      text-shadow: 0 0 5px rgba(255, 255, 255, 0.2);
    }

    label {
      display: block;
      margin-bottom: 6px;
      color: #e0e0e0;
      font-size: 14px;
    }

    input[type="text"],
    input[type="password"] {
      width: 100%;
      padding: 12px;
      margin-bottom: 16px;
      border-radius: 12px;
      border: 1px solid rgba(255, 255, 255, 0.3);
      background: rgba(255, 255, 255, 0.12);
      color: #fff;
      font-size: 14px;
      outline: none;
    }

    input::placeholder {
      color: rgba(255, 255, 255, 0.6);
    }

    input:focus {
      border-color: #90caf9;
      background: rgba(255, 255, 255, 0.15);
    }

    input[type="submit"] {
      width: 100%;
      background: rgba(255, 255, 255, 0.2);
      color: #fff;
      padding: 12px;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      font-weight: bold;
      transition: background 0.3s ease;
    }

    input[type="submit"]:hover {
      background: rgba(255, 255, 255, 0.3);
    }

    #error-message {
      color: #ffb3b3;
      background: rgba(255, 0, 0, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.3);
      padding: 10px;
      border-radius: 8px;
      text-align: center;
      margin-bottom: 16px;
      font-size: 14px;
      display: none;
    }

    p {
      color: #e0e0e0;
      text-align: center;
      margin-top: 15px;
      font-size: 14px;
    }

    a {
      color: #c4e4ff;
      text-decoration: none;
    }

    a:hover {
      text-decoration: underline;
    }
  </style>
</head>

<body>
  <div class="box">
    <h2>Login</h2>
   <form action="login_action.php" method="post" id="loginForm">
  <div id="error-message"></div>
<div class="form-group">
  <label>Phone / Email / Full Name</label>
  <input type="text" id="login_input" name="login_input" placeholder="Enter Phone, Email or Full Name" />
</div>

<div class="form-group">
  <label>Password</label>
  <input type="password" id="password" name="password" placeholder="Enter Your Password" />
</div>

<input type="submit" value="Login" />

</form>


    <p>Don't have an account? <a href="signuppage.php">Register here</a></p>
  </div>
  <script>
function validateForm() {
    const loginInput = document.getElementById("login_input").value.trim();
    const password = document.getElementById("password").value.trim();
    const errorDiv = document.getElementById("error-message");

    errorDiv.style.display = "none";
    errorDiv.textContent = "";

    // Check if empty
    if (loginInput === "" || password === "") {
        errorDiv.textContent = "⚠ Please fill in all fields.";
        errorDiv.style.display = "block";
        return false;
    }

    // Optional: basic check for phone/email (full name is free text)
    const phoneRegex = /^[0-9]{10}$/;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!phoneRegex.test(loginInput) && !emailRegex.test(loginInput) && loginInput.length < 2) {
        errorDiv.textContent = "⚠ Enter a valid phone, email, or full name.";
        errorDiv.style.display = "block";
        return false;
    }

    return true;
}
</script>


</body>
</html>
