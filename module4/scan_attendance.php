<?php
// scan_attendance.php
session_start();
include('../config.php'); // adjust path if needed

// 1. Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    // If not logged in, redirect to login page with return URL
    $return_url = "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header("Location: ../module1/login.php?redirect=" . urlencode($return_url));
    exit();
}

// 2. Only students (Undergraduate/Postgraduate) can scan
$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['Undergraduate', 'Postgraduate'])) {
    die("Access denied. Only students can scan QR for attendance.");
}

// 3. Get event ID from URL
if (!isset($_GET['event_id'])) {
    die("No event specified.");
}
$event_id = intval($_GET['event_id']);

// 4. Get student details
$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['full_name'] ?? 'Student';

// 5. Check if the student is registered for this event
$check_reg = "SELECT registration_id, attendance_status 
              FROM event_registration 
              WHERE event_id = $event_id AND user_id = $student_id AND registration_status = 'CONFIRMED'";
$res_reg = mysqli_query($conn, $check_reg);

if (mysqli_num_rows($res_reg) == 0) {
    // Not registered
    $message = "You are not registered for this event. Please register first.";
    $status = "error";
} else {
    $reg = mysqli_fetch_assoc($res_reg);
    $reg_id = $reg['registration_id'];
    $current_status = $reg['attendance_status'];

    if ($current_status == 'PRESENT') {
        $message = "You have already been marked as PRESENT for this event.";
        $status = "info";
    } else {
        // Mark as PRESENT
        $update = "UPDATE event_registration SET attendance_status = 'PRESENT' WHERE registration_id = $reg_id";
        if (mysqli_query($conn, $update)) {
            // Also add entry to attendance table (if needed)
            $insert_att = "INSERT INTO attendance (event_id, user_id, attendance_status, points_earned) 
                           VALUES ($event_id, $student_id, 'PRESENT', 10)";
            mysqli_query($conn, $insert_att);
            $message = "Attendance marked as PRESENT successfully!";
            $status = "success";
        } else {
            $message = "Error updating attendance. Please try again.";
            $status = "error";
        }
    }
}

// Get event details for display
$event_sql = "SELECT event_name, event_date, venue FROM events WHERE event_id = $event_id";
$event_res = mysqli_query($conn, $event_sql);
$event = mysqli_fetch_assoc($event_res);
$event_name = $event['event_name'] ?? 'Event';
$event_date = $event['event_date'] ?? '';
$event_venue = $event['venue'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Attendance Scan | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            text-align: center;
        }
        .icon {
            font-size: 4rem;
            margin-bottom: 15px;
        }
        .icon.success { color: #22c55e; }
        .icon.error { color: #ef4444; }
        .icon.info { color: #3b82f6; }
        h2 {
            font-size: 1.8rem;
            font-weight: 900;
            color: #1a1a2e;
            margin-bottom: 10px;
        }
        .event-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: #005596;
            margin: 5px 0;
        }
        .message {
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 600;
        }
        .message.success { background: #dcfce7; color: #166534; border: 2px solid #22c55e; }
        .message.error { background: #fee2e2; color: #991b1b; border: 2px solid #ef4444; }
        .message.info { background: #dbeafe; color: #1a56db; border: 2px solid #3b82f6; }
        .details {
            background: #f8fafc;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
            text-align: left;
        }
        .details p {
            font-weight: 600;
            color: #475569;
            margin: 5px 0;
        }
        .details p strong {
            color: #1a1a2e;
        }
        .btn {
            display: inline-block;
            padding: 12px 28px;
            font-weight: 900;
            text-decoration: none;
            border-radius: 10px;
            margin: 10px 5px;
            transition: 0.3s;
            border: 2px solid #1a1a2e;
            background: white;
            color: #1a1a2e;
        }
        .btn:hover {
            background: #1a1a2e;
            color: white;
            transform: translateY(-2px);
        }
        .btn-primary {
            background: #1a1a2e;
            color: white;
        }
        .btn-primary:hover {
            background: #333;
        }
        .btn-success {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }
        .btn-success:hover {
            background: #16a34a;
            border-color: #16a34a;
        }
        @media (max-width: 480px) {
            .container { padding: 25px; }
            h2 { font-size: 1.4rem; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon <?= $status; ?>">
            <?php if ($status == 'success'): ?>
                <i class="fa-regular fa-circle-check"></i>
            <?php elseif ($status == 'error'): ?>
                <i class="fa-regular fa-circle-xmark"></i>
            <?php else: ?>
                <i class="fa-regular fa-circle-info"></i>
            <?php endif; ?>
        </div>

        <h2>QR Attendance Scan</h2>
        <div class="event-name"><?= htmlspecialchars($event_name); ?></div>

        <div class="message <?= $status; ?>">
            <?= htmlspecialchars($message); ?>
        </div>

        <?php if ($status == 'success'): ?>
            <div class="details">
                <p><strong>Student:</strong> <?= htmlspecialchars($student_name); ?></p>
                <p><strong>Event:</strong> <?= htmlspecialchars($event_name); ?></p>
                <p><strong>Date:</strong> <?= htmlspecialchars($event_date); ?></p>
                <p><strong>Venue:</strong> <?= htmlspecialchars($event_venue); ?></p>
                <p><strong>Points Earned:</strong> +10</p>
            </div>
            <p style="color: #666; font-weight: 600; margin: 10px 0;">✅ You have been marked as <strong>PRESENT</strong></p>
        <?php elseif ($status == 'info'): ?>
            <div class="details">
                <p><strong>Event:</strong> <?= htmlspecialchars($event_name); ?></p>
                <p><strong>Date:</strong> <?= htmlspecialchars($event_date); ?></p>
                <p><strong>Venue:</strong> <?= htmlspecialchars($event_venue); ?></p>
            </div>
            <p style="color: #666; font-weight: 600;">You are already marked present.</p>
        <?php else: ?>
            <div class="details">
                <p><strong>Event:</strong> <?= htmlspecialchars($event_name); ?></p>
                <p><strong>Date:</strong> <?= htmlspecialchars($event_date); ?></p>
                <p><strong>Venue:</strong> <?= htmlspecialchars($event_venue); ?></p>
            </div>
            <p style="color: #666; font-weight: 600;">Please register for this event first.</p>
            <a href="../module3/event_details.php?id=<?= $event_id; ?>" class="btn btn-primary">View Event</a>
        <?php endif; ?>

        <div>
            <a href="../module1/student_dashboard.php" class="btn">Go to Dashboard</a>
            <a href="javascript:history.back()" class="btn btn-primary">Back</a>
        </div>
    </div>
</body>
</html>