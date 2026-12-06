<?php
// process_approval.php
session_start();
include('db_conn.php');

// check balik, kot2 bukan admin block trus
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Admin') {
    die("Access denied.");
}

// tangkap data url parameter ?decision=...&id=...
if (isset($_GET['decision']) && isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    $decision = $_GET['decision'];
    
    // tentukan status baru ikot action butang admin tu
    if ($decision == 'approve') {
        $new_status = 'ACTIVE';
    } elseif ($decision == 'reject') {
        $new_status = 'CANCELLED';
    } else {
        header('Location: manage_events.php');
        exit();
    }
    
    // run query update status kat table event
    $sql = "UPDATE events SET event_status = '$new_status' WHERE event_id = '$event_id'";
    
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Event status successfully updated to $new_status!'); window.location.href='manage_events.php';</script>";
    } else {
        echo "Update error: " . mysqli_error($conn);
    }
} else {
    header('Location: admin_dashboard.php');
    exit();
}
?>