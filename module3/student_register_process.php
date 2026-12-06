<?php
// student_register_process.php - COMPLETE FIXED VERSION
session_start();
include('db_conn.php');

// ==========================================
// ACCESS CONTROL
// ==========================================
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] != 'Undergraduate' && 
     $_SESSION['role'] != 'Postgraduate')) {
    header('Location: ../module1/login.php');
    exit();
}

// ==========================================
// GET DATA FROM SESSION
// ==========================================
if (!isset($_SESSION['temp_reg_data'])) {
    header('Location: student_events.php');
    exit();
}

$data = $_SESSION['temp_reg_data'];
$event_id = $data['event_id'];
$user_id = $_SESSION['user_id'];
$student_name = mysqli_real_escape_string($conn, $data['student_name']);
$matric_id = mysqli_real_escape_string($conn, $data['matric_id']);

// ==========================================
// CHECK EVENT
// ==========================================
$event_query = "SELECT * FROM events WHERE event_id = '$event_id' AND event_status = 'ACTIVE'";
$event_result = mysqli_query($conn, $event_query);
$event = mysqli_fetch_assoc($event_result);

if (!$event) {
    echo "<script>alert('Event not found.'); window.location.href='student_events.php';</script>";
    exit();
}

// ==========================================
// CHECK IF ALREADY REGISTERED
// ==========================================
$check = mysqli_query($conn, "SELECT registration_id FROM event_registration 
                              WHERE event_id = '$event_id' AND user_id = '$user_id'");
if (mysqli_num_rows($check) > 0) {
    echo "<script>alert('You are already registered for this event.'); window.location.href='student_events.php';</script>";
    exit();
}

// ==========================================
// DETERMINE REGISTRATION STATUS
// ==========================================
$max_slots = $event['max_participants'] ?? 0;
$current = $event['current_participants'] ?? 0;

if ($max_slots > 0 && $current >= $max_slots) {
    $status = 'WAITING';
    $queue_pos_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM event_registration 
                                            WHERE event_id = '$event_id' AND registration_status = 'WAITING'");
    $queue_data = mysqli_fetch_assoc($queue_pos_query);
    $queue_position = intval($queue_data['total']) + 1;
} else {
    $status = 'CONFIRMED';
    $queue_position = 0;
}

// ==========================================
// INSERT REGISTRATION - CORRECT COLUMN NAMES
// ==========================================
$insert = "INSERT INTO event_registration 
           (event_id, user_id, student_name, student_matric, registration_date, registration_status, queue_position) 
           VALUES 
           ('$event_id', '$user_id', '$student_name', '$matric_id', NOW(), '$status', '$queue_position')";

// Execute insert
if (mysqli_query($conn, $insert)) {
    // Get the registration ID
    $registration_id = mysqli_insert_id($conn);
    
    // If mysqli_insert_id() returns 0, get it manually
    if ($registration_id == 0) {
        $last_query = "SELECT registration_id FROM event_registration 
                       WHERE event_id = '$event_id' AND user_id = '$user_id' 
                       ORDER BY registration_id DESC LIMIT 1";
        $last_result = mysqli_query($conn, $last_query);
        if ($last_row = mysqli_fetch_assoc($last_result)) {
            $registration_id = $last_row['registration_id'];
        }
    }
    
    // If still 0, something is wrong
    if ($registration_id == 0) {
        die("Error: Could not retrieve registration ID. Please check the database.");
    }
    
    // Update participants count
    $new_count = $current + 1;
    mysqli_query($conn, "UPDATE events SET current_participants = '$new_count' WHERE event_id = '$event_id'");
    
    // Store in session for ticket
    $_SESSION['ticket_data'] = [
        'registration_id' => $registration_id,
        'event_id' => $event_id,
        'event_name' => $event['event_name'],
        'venue' => $event['venue'],
        'event_date' => $event['event_date'],
        'start_time' => $event['start_time'],
        'end_time' => $event['end_time'],
        'student_name' => $student_name,
        'matric_id' => $matric_id,
        'status' => $status
    ];
    
    // Clear temp session data
    unset($_SESSION['temp_reg_data']);
    
    // Redirect to ticket page
    header("Location: generate_ticket.php?reg_id=" . $registration_id);
    exit();
    
} else {
    // Show the actual database error
    die("Database Error: " . mysqli_error($conn) . "<br><br>SQL: " . $insert);
}
?>