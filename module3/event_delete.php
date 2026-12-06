<?php
// event_delete.php
session_start();
include('db_conn.php');

// recheck balik, user ni betul ke committee
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Committee') {
    die("Access denied.");
}

if (isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    $current_user_id = $_SESSION['user_id'];

    // make sure event ni mmg dia yg buat, takut tersalah padam org lain punya
    $query_check = "SELECT * FROM events WHERE event_id = '$event_id' AND created_by = '$current_user_id'";
    $res_check = mysqli_query($conn, $query_check);

    if (mysqli_num_rows($res_check) > 0) {
        
        // kene clear record kat table registration dlu sbb ada foreign key constraint
        mysqli_query($conn, "DELETE FROM event_registration WHERE event_id = '$event_id'");
        
        // baru setel padam kat table event plak
        $query_delete = "DELETE FROM events WHERE event_id = '$event_id'";
        
        if (mysqli_query($conn, $query_delete)) {
            echo "<script>alert('Event and its linked registration records successfully deleted!'); window.location.href='../module1/committee_dashboard.php';</script>";
            exit();
        } else {
            echo "Error executing delete: " . mysqli_error($conn);
        }
    } else {
        echo "<script>alert('Unauthorized action or event not found.'); window.location.href='../module1/committee_dashboard.php';</script>";
        exit();
    }
} else {
    header('Location: committee_dashboard.php');
    exit();
}
?>