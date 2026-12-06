<?php 
session_start();
include "db_conn.php"; 
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Sign Up | FK SCEMS</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Additional styles for signup page */
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 700;
            font-size: 12px;
            color: #475569;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: 0.3s;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: white;
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: #005596;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 85, 150, 0.1);
        }
        .form-group select {
            appearance: none;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
        }
        .form-group small {
            color: #7f8c8d;
            font-size: 12px;
            display: block;
            margin-top: 4px;
        }
        .login-container {
            max-width: 550px;
            margin: 40px auto;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        .right-side {
            padding: 50px 60px;
        }
        .right-side h2 {
            font-size: 24px;
            font-weight: 800;
            color: #1a252f;
            margin-bottom: 5px;
        }
        .right-side .subtitle {
            color: #7f8c8d;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .btn-login {
            width: 100%;
            padding: 14px;
            background: #005596;
            color: white;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin-top: 10px;
        }
        .btn-login:hover {
            background: #00407a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 85, 150, 0.3);
        }
        .btn-signup {
            width: 100%;
            padding: 14px;
            background: white;
            color: #005596;
            border: 2px solid #005596;
            border-radius: 10px;
            font-weight: 700;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Plus Jakarta Sans', sans-serif;
            margin-top: 10px;
        }
        .btn-signup:hover {
            background: #005596;
            color: white;
            transform: translateY(-2px);
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #ef4444;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .success-message {
            background: #dcfce7;
            color: #166534;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #22c55e;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .main-header {
            width: 100%;
            background: white;
            padding: 15px 50px;
            border-bottom: 4px solid #005596;
            margin-bottom: 20px;
        }
        .header-content {
            max-width: 1200px;
            margin: auto;
            display: flex;
            align-items: center;
        }
        .logo-container img {
            height: 55px;
            width: auto;
        }
        .title-container h1 {
            margin-left: 20px;
            color: #005596;
            font-weight: 800;
            font-size: 1.3rem;
        }

        @media (max-width: 768px) {
            .right-side {
                padding: 30px;
            }
            .main-header {
                padding: 10px 20px;
            }
            .title-container h1 {
                font-size: 1rem;
                margin-left: 12px;
            }
            .logo-container img {
                height: 40px;
            }
            .login-container {
                max-width: 98%;
                margin: 20px 10px;
            }
        }
    </style>
</head>
<body>

    <header class="main-header">
        <div class="header-content">
            <div class="logo-container">
                <img src="../assets/UMPSA.png" alt="UMPSA Logo">
            </div>
            <div class="title-container">
                <h1>FK Student Club & Event Management System</h1>
            </div>
        </div>
    </header>

    <div class="login-container">
        <div class="right-side">
            <h2>Create Account</h2>
            <p class="subtitle">Fill in the details below to register.</p>

            <!-- Display Error/Success Messages -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="error-message">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?php 
                        echo $_SESSION['error']; 
                        unset($_SESSION['error']);
                    ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="success-message">
                    <i class="fa-solid fa-circle-check"></i>
                    <?php 
                        echo $_SESSION['success']; 
                        unset($_SESSION['success']);
                    ?>
                </div>
            <?php endif; ?>

            <form action="signup_process.php" method="POST">
                <!-- FULL NAME -->
                <div class="form-group">
                    <label>FULL NAME</label>
                    <input type="text" name="fullname" placeholder="Enter your full name" required>
                </div>
                
                <!-- USERNAME -->
                <div class="form-group">
                    <label>USERNAME</label>
                    <input type="text" name="username" placeholder="Choose a unique username" required>
                    <small>This will be your login username</small>
                </div>

                <!-- STUDENT ID / STAFF ID (Optional) -->
                <div class="form-group">
                    <label>STUDENT ID / STAFF ID <span style="color:#94a3b8;font-weight:400;">(Optional)</span></label>
                    <input type="text" name="userid" placeholder="e.g. CB24036">
                    <small>Optional – used for identification purposes</small>
                </div>

                <!-- ROLE SELECTION -->
                <div class="form-group">
                    <label>ROLE <span style="color:#ef4444;">*</span></label>
                    <select name="role" required>
                        <option value="">Select your role</option>
                        <option value="Undergraduate">Undergraduate</option>
                        <option value="Postgraduate">Postgraduate</option>
                        <option value="Committee">Committee</option>
                        <option value="Admin">Administrator</option>
                    </select>
                    <small>Select the role that best describes you</small>
                </div>

                <!-- PASSWORD -->
                <div class="form-group">
                    <label>PASSWORD</label>
                    <input type="password" name="password" placeholder="Create a strong password (min 4 chars)" required minlength="4">
                </div>

                <button type="submit" class="btn-login">CREATE ACCOUNT</button>
                <button type="button" class="btn-signup" onclick="window.location.href='login.php'">BACK TO LOGIN</button>
            </form>
        </div>
    </div>

    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</body>
</html>