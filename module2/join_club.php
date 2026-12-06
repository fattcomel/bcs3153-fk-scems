<?php
// module2/join_club.php - Handle club join request
session_start();
include('db.php');

// ==========================================
// ACCESS CONTROL - Student only
// ==========================================
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] != 'Undergraduate' && 
     $_SESSION['role'] != 'Postgraduate')) {
    header('Location: ../module1/login.php');
    exit();
}

// ==========================================
// VALIDATE CLUB ID
// ==========================================
if (!isset($_GET['club_id']) || empty($_GET['club_id'])) {
    $_SESSION['club_msg'] = 'Invalid club selected.';
    $_SESSION['club_msg_type'] = 'error';
    header('Location: club_list.php');
    exit();
}

$club_id = intval($_GET['club_id']);
$user_id = $_SESSION['user_id'];

// Check if club exists
$club_check = "SELECT id, name, status FROM clubs WHERE id = $club_id";
$club_result = mysqli_query($conn, $club_check);
if (mysqli_num_rows($club_result) == 0) {
    $_SESSION['club_msg'] = 'Club not found.';
    $_SESSION['club_msg_type'] = 'error';
    header('Location: club_list.php');
    exit();
}
$club = mysqli_fetch_assoc($club_result);
if (strtolower($club['status']) == 'inactive') {
    $_SESSION['club_msg'] = 'This club is currently inactive.';
    $_SESSION['club_msg_type'] = 'error';
    header('Location: clubs.php');
    exit();
}

// Check if already a member
$member_check = "SELECT id FROM club_members WHERE club_id = $club_id AND user_id = $user_id";
$member_result = mysqli_query($conn, $member_check);
if (mysqli_num_rows($member_result) > 0) {
    $_SESSION['club_msg'] = 'You are already a member of ' . $club['name'] . '.';
    $_SESSION['club_msg_type'] = 'info';
    header('Location: club_list.php');
    exit();
}

// ==========================================
// INSERT INTO CLUB MEMBERS
// ==========================================
$insert = "INSERT INTO club_members (club_id, user_id, joined_date) VALUES ($club_id, $user_id, NOW())";
if (mysqli_query($conn, $insert)) {
    $_SESSION['club_msg'] = 'Successfully joined ' . $club['name'] . '!';
    $_SESSION['club_msg_type'] = 'success';
} else {
    $_SESSION['club_msg'] = 'Error joining club: ' . mysqli_error($conn);
    $_SESSION['club_msg_type'] = 'error';
}

header('Location: club_list.php');
exit();
?>