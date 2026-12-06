<?php

session_start();

include "db_conn.php";

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit();
}

// Get login information
$email = trim($_POST['uname'] ?? '');
$password = $_POST['password'] ?? '';
$role = strtolower(trim($_POST['role'] ?? ''));

// Validate input
if (empty($email) || empty($password)) {
    $_SESSION['error'] = "Please enter email and password";
    header("Location: login.php");
    exit();
}

if (empty($role)) {
    $_SESSION['error'] = "Please select your role";
    header("Location: login.php");
    exit();
}

// Normalize legacy student roles to 'student'
if (in_array($role, ['undergraduate', 'postgraduate'])) {
    $role = 'student';
}

// Find user using actual database columns
if ($role === 'student') {
    $stmt = $conn->prepare(
        "SELECT user_id, name, email, password, role
         FROM users
         WHERE email = ?
         AND LOWER(role) IN ('student', 'undergraduate', 'postgraduate')
         LIMIT 1"
    );
    $stmt->bind_param("s", $email);
} else {
    $stmt = $conn->prepare(
        "SELECT user_id, name, email, password, role
         FROM users
         WHERE email = ?
         AND LOWER(role) = ?
         LIMIT 1"
    );
    $stmt->bind_param("ss", $email, $role);
}

$stmt->execute();

$result = $stmt->get_result();

// Check whether account exists
if ($result->num_rows !== 1) {

    $_SESSION['error'] = "Account not found or wrong role selected";

    header("Location: login.php");
    exit();
}

$user = $result->fetch_assoc();

// Support normal password and hashed password
$passwordCorrect = password_verify(
    $password,
    $user['password']
) || hash_equals(
    (string)$user['password'],
    (string)$password
);

// Check password
if (!$passwordCorrect) {

    $_SESSION['error'] = "Wrong password";

    header("Location: login.php");
    exit();
}

// Normalize role in session
$normalizedRole = strtolower(trim($user['role']));
if (in_array($normalizedRole, ['undergraduate', 'postgraduate'])) {
    $normalizedRole = 'student';
}

// Regenerate session ID after successful login
session_regenerate_id(true);

// Store session information using actual database columns
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['name'] = $user['name'];
$_SESSION['email'] = $user['email'];
$_SESSION['role'] = $normalizedRole;

// Redirect according to role
switch ($normalizedRole) {

    case "admin":
        header("Location: ../module1/admin_dashboard.php");
        break;

    case "committee":
        header("Location: ../module1/committee_dashboard.php");
        break;

    case "student":
        header("Location: ../module3/student_dashboard.php");
        break;

    default:
        session_destroy();
        header("Location: login.php");
        exit();
}

exit();
?>