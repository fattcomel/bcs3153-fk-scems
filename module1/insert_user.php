<?php
session_start();
include "../config.php";

if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../module1/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $role = strtolower(mysqli_real_escape_string($conn, trim($_POST['role'])));
    $pass = mysqli_real_escape_string($conn, trim($_POST['password']));

    $check_sql = "SELECT user_id FROM users WHERE email = '$email'";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) > 0) {
        header("Location: user_registration.php?error=Email+$email+is+already+registered!");
        exit();
    } else {
        $sql = "INSERT INTO users (name, email, password, role) 
                VALUES ('$name', '$email', '$pass', '$role')";

        if (mysqli_query($conn, $sql)) {
            header("Location: user_registration.php?success=New+user+added!");
            exit();
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
}
?>