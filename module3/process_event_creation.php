<?php
// process_event_creation.php
session_start();
include('db_conn.php'); // panggil connection db

// check role balik, committee je leh lps sbb nk save data form ni
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Committee') {
    die("Access denied due to security protocols.");
}

// check kalau user mmg tekan button submit_event
if (isset($_POST['submit_event'])) {
    
    // escape string siap2 sbb taknak bagi ralat coding or sql injection
    $event_name        = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date        = mysqli_real_escape_string($conn, $_POST['event_date']);
    $start_time        = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end_time          = mysqli_real_escape_string($conn, $_POST['end_time']);
    $venue             = mysqli_real_escape_string($conn, $_POST['venue']);
    $event_description = mysqli_real_escape_string($conn, $_POST['event_description']);
    $max_participants  = intval($_POST['max_participants']);
    
    // amik id committee yg tgh login dari session, set status awal jadi DRAFT dulu
    $created_by        = $_SESSION['user_id']; 
    $event_status      = 'DRAFT'; 

    // query insert masuk table event
    $query = "INSERT INTO events (event_name, event_description, event_date, start_time, end_time, venue, max_participants, current_participants, event_status, created_by) 
              VALUES ('$event_name', '$event_description', '$event_date', '$start_time', '$end_time', '$venue', '$max_participants', 0, '$event_status', '$created_by')";

    // run query pastu simpan dlm mysql
    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Event Successfully Created! Current status: DRAFT (Awaiting Faculty Admin Approval).'); window.location.href='manage_events_committee.php';</script>";
    } else {
        echo "Data Insertion Error: " . mysqli_error($conn);
    }
} else {
    // kalau sesaja buka file ni tanpa hantar form, tendang balik gi page create event
    header('Location: event_creation.php');
    exit();
}
?>