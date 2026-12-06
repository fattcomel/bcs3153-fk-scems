<?php 
session_start();
include "db_conn.php";

// Check if anyone is logged in
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// Fetch the logged-in user's data from the database
$uname = $_SESSION['username'];
$sql = "SELECT * FROM users WHERE username='$uname'";
$result = mysqli_query($conn, $sql);
$user_data = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Profile - FK SCEMS</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; display: flex; justify-content: center; padding: 50px; }
        .profile-card { background: white; width: 600px; border: 2px solid #000; border-radius: 15px; overflow: hidden; }
        .header { background: #000; color: #fff; padding: 20px; text-align: center; }
        .content { padding: 30px; }
        .info-row { margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 5px; }
        .label { font-weight: bold; text-transform: uppercase; font-size: 12px; color: #666; }
        .value { font-size: 18px; color: #000; }
        .btn-edit { background: #000; color: #fff; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; float: right; }
    </style>
</head>
<body>

<div class="profile-card">
    <div class="header">
        <h2>USER PROFILE</h2>
    </div>
    <div class="content">
        <div class="info-row">
            <div class="label">Full Name</div>
            <div class="value"><?php echo $user_data['full_name']; ?></div>
        </div>
        <div class="info-row">
            <div class="label">Student ID</div>
            <div class="value"><?php echo $user_data['student_id']; ?></div>
        </div>
        <div class="info-row">
            <div class="label">Role</div>
            <div class="value"><?php echo $user_data['role']; ?></div>
        </div>
        <div class="info-row">
            <div class="label">Programme</div>
            <div class="value"><?php echo $user_data['programme']; ?></div>
        </div>
        <div class="info-row">
            <div class="label">Account Status</div>
            <div class="value" style="color: green;"><?php echo $user_data['status']; ?></div>
        </div>
        
        <button class="btn-edit">Edit Profile</button>
        <a href="../module1/logout.php" style="color: red; text-decoration: none; margin-top: 10px; display: inline-block;">Logout</a>
    </div>
</div>

</body>
</html>