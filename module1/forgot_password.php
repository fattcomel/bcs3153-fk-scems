<?php include "db_conn.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | FK SCEMS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">

    <!-- Standard UMPSA Header -->
    <header class="main-header">
        <div class="header-content">
            <div class="logo-container">
                <img src="UMPSA.png" alt="UMPSA Logo">
            </div>
            <div class="title-container">
                <h1>FK Student Club & Event Management System</h1>
            </div>
        </div>
    </header>

    <div class="login-container" style="width: 500px; justify-content: center;">
        <div class="right-side" style="flex: 1;">
            <form action="reset_request.php" method="POST">
                <h2 style="margin-bottom: 20px; color: var(--primary-navy);">Reset Password</h2>
                <p style="color: var(--text-slate); margin-bottom: 25px; font-size: 0.9rem;">
                    Enter your registered email address and we will send you instructions to reset your password.
                </p>

                <div class="form-group">
                    <label>EMAIL ADDRESS</label>
                    <input type="email" name="email" placeholder="e.g. student@umpsa.edu.my" required 
                           style="width: 100%; padding: 14px; border: 1.5px solid var(--border); border-radius: 10px;">
                </div>

                <div class="button-group">
                    <button type="submit" class="btn-login">SEND RESET LINK</button>
                    <button type="button" class="btn-signup" onclick="window.location.href='login.php'">BACK TO LOGIN</button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>