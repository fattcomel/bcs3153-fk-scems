<?php
session_start();
include "db_conn.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | FK SCEMS</title>
    <link rel="stylesheet" href="style.css?v=1000">
</head>

<body>

<header class="main-header">
    <div class="header-content">
        <img src="../assets/UMPSA.png" alt="UMPSA Logo" class="system-logo">
        <h1 class="system-title">
            FK Student Club & Event Management System
        </h1>
    </div>
</header>

<div class="login-container">

    <!-- LEFT SIDE -->
    <div class="left-side">

        <div class="instruction-box">
            Select your role to login
        </div>

        <h3 class="role-heading">USER ROLE</h3>

        <div class="role-grid">

            <div class="role-card" onclick="selectRole('admin',this)">
                ADMINISTRATOR
            </div>

            <div class="role-card" onclick="selectRole('committee',this)">
                COMMITTEE
            </div>

            <div class="role-card" onclick="selectRole('student',this)">
                STUDENT
            </div>

        </div>

    </div>

    <!-- RIGHT SIDE -->
    <div class="right-side">

        <?php
        if (isset($_SESSION['error'])) {
            echo "<p style='color:red;text-align:center'>"
                . htmlspecialchars($_SESSION['error'])
                . "</p>";

            unset($_SESSION['error']);
        }
        ?>

        <form action="login_check.php" method="POST">

            <input type="hidden" name="role" id="selectedRole" required>

            <h2>Username</h2>
            <input type="text" name="uname"
                   placeholder="Enter email / username" required>

            <h2>Password</h2>
            <input type="password" name="password"
                   placeholder="Enter password" required>

            <button type="submit" class="btn-login">
                LOGIN
            </button>

            <p style="text-align:center;margin-top:15px;">
                Account created by administrator
            </p>

        </form>

    </div>

</div>

<script>
function selectRole(role, element) {

    document.getElementById("selectedRole").value = role;

    document.querySelectorAll(".role-card").forEach(card => {
        card.classList.remove("active");
    });

    element.classList.add("active");
}
</script>

</body> 
</html>