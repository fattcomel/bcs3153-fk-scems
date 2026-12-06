<?php
// signup_process.php
session_start();
include 'db_conn.php';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Location: signup.php');
    exit();
}

// ==========================================
// GET FORM DATA
// ==========================================
$fullname = mysqli_real_escape_string($conn, trim($_POST['fullname']));
$username = mysqli_real_escape_string($conn, trim($_POST['username']));
$userid = mysqli_real_escape_string($conn, trim($_POST['userid'] ?? '')); // optional
$role = mysqli_real_escape_string($conn, trim($_POST['role']));
$password = $_POST['password'];

// ==========================================
// VALIDATION
// ==========================================

// Check required fields
if (empty($fullname) || empty($username) || empty($password) || empty($role)) {
    $_SESSION['error'] = "All fields are required! Please select a role.";
    header('Location: signup.php');
    exit();
}

// Check password length
if (strlen($password) < 4) {
    $_SESSION['error'] = "Password must be at least 4 characters long!";
    header('Location: signup.php');
    exit();
}

// Check if username contains only allowed characters
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $_SESSION['error'] = "Username can only contain letters, numbers, and underscores!";
    header('Location: signup.php');
    exit();
}

// Check if username is too short
if (strlen($username) < 3) {
    $_SESSION['error'] = "Username must be at least 3 characters long!";
    header('Location: signup.php');
    exit();
}

// Validate role
$valid_roles = ['Undergraduate', 'Postgraduate', 'Committee', 'Admin'];
if (!in_array($role, $valid_roles)) {
    $_SESSION['error'] = "Invalid role selected!";
    header('Location: signup.php');
    exit();
}

// ==========================================
// CHECK IF USERNAME ALREADY EXISTS
// ==========================================
$check_query = "SELECT * FROM users WHERE username = '$username'";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    $_SESSION['error'] = "Username already taken! Please choose another.";
    header('Location: signup.php');
    exit();
}

// ==========================================
// HASH PASSWORD
// ==========================================
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// ==========================================
// INSERT USER
// ==========================================
$insert_query = "INSERT INTO users 
                 (student_id, username, password, full_name, role, status, created_at) 
                 VALUES 
                 ('$userid', '$username', '$hashed_password', '$fullname', '$role', 'Active', NOW())";

if (mysqli_query($conn, $insert_query)) {
    // Success - clear any session data
    $_SESSION['success'] = "Account created successfully! Please login with your credentials.";
    
    // ✅ REDIRECT TO LOGIN PAGE
    header('Location: login.php');
    exit();
} else {
    // Database error
    $_SESSION['error'] = "Registration failed: " . mysqli_error($conn);
    header('Location: signup.php');
    exit();
}
?>