<?php
// module2/delete_club.php - Delete Club
session_start();
include('../config.php');

// Check admin access (case-insensitive)
$session_role = strtolower(trim($_SESSION['role'] ?? ''));
if ($session_role !== 'admin') {
    header('Location: ../module1/login.php?error=Access denied! Admin only.');
    exit();
}

$club_id = intval($_GET['id'] ?? 0);
if ($club_id > 0) {
    $stmt = $conn->prepare("DELETE FROM clubs WHERE club_id = ?");
    $stmt->bind_param("i", $club_id);
    $stmt->execute();
    $stmt->close();

    header("Location: club.php?success=deleted");
    exit();
}

header("Location: club.php");
exit();
?>