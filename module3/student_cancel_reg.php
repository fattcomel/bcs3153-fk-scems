<?php
// student_cancel_reg.php
session_start();
include('db_conn.php');

// check peranan dulu, student je leh lps masuk sini utk cancel
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] != 'Undergraduate' && 
     $_SESSION['role'] != 'Postgraduate')) {
}

if (isset($_GET['id'])) {
    $registration_id = intval($_GET['id']);

    // 1. amik event_id ngan status asal sblm delete record tu
    $query_find = "SELECT event_id, registration_status FROM event_registration WHERE registration_id = '$registration_id'";
    $res_find = mysqli_query($conn, $query_find);

    if (mysqli_num_rows($res_find) > 0) {
        $reg_data = mysqli_fetch_assoc($res_find);
        $event_id = $reg_data['event_id'];
        $current_status = $reg_data['registration_status'];

        // 2. delete terus record registration mamat ni
        $query_delete = "DELETE FROM event_registration WHERE registration_id = '$registration_id'";
        
        if (mysqli_query($conn, $query_delete)) {
            
            // 3. kalau dia ni dah CONFIRMED sblm ni, kene adjust balik list
            if ($current_status == 'CONFIRMED') {
                
                // check kot ada student lain tgh tersadai kat waitlist (WAITING)
                $query_next = "SELECT * FROM event_registration 
                               WHERE event_id = '$event_id' AND registration_status = 'WAITING' 
                               ORDER BY queue_position ASC LIMIT 1";
                $res_next = mysqli_query($conn, $query_next);

                if (mysqli_num_rows($res_next) > 0) {
                    // kes 1: ada org dlm waitlist, amik giliran pertama n tukar jadi CONFIRMED
                    $next_user = mysqli_fetch_assoc($res_next);
                    $next_reg_id = $next_user['registration_id'];

                    mysqli_query($conn, "UPDATE event_registration 
                                         SET registration_status = 'CONFIRMED', queue_position = 0 
                                         WHERE registration_id = '$next_reg_id'");

                    // anjakkan kedudukan queue_position ke depan (-1) utk org lain dlm waitlist
                    mysqli_query($conn, "UPDATE event_registration 
                                         SET queue_position = queue_position - 1 
                                         WHERE event_id = '$event_id' AND registration_status = 'WAITING'");
                    
                    // nota diri sendiri: current_participants takyah tolak sbb slot tu terus diisi oleh org baru
                
                } else {
                    // kes 2: waitlist kosong, baru tolak -1 kat bilangan current_participants table event
                    mysqli_query($conn, "UPDATE events SET current_participants = current_participants - 1 WHERE event_id = '$event_id'");
                }
            }

            echo "<script>alert('Registration successfully canceled. The waitlist has been updated automatically!'); window.location.href='student_events.php';</script>";
            exit();
        }
    } else {
        echo "<script>alert('Record not found.'); window.location.href='student_events.php';</script>";
        exit();
    }
} else {
    header('Location: student_events.php');
    exit();
}
?>