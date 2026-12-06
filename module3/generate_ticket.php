<?php
// generate_ticket.php - COMPLETE FIXED VERSION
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
// GET REGISTRATION ID - MULTIPLE SOURCES
// ==========================================
$registration_id = 0;

// 1. Try from URL
if (isset($_GET['reg_id']) && $_GET['reg_id'] > 0) {
    $registration_id = intval($_GET['reg_id']);
}

// 2. Try from session ticket_data
if ($registration_id == 0 && isset($_SESSION['ticket_data']['registration_id'])) {
    $registration_id = $_SESSION['ticket_data']['registration_id'];
}

// 3. Try to get from database using user_id and event_id from session
if ($registration_id == 0 && isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    
    // Get the most recent registration for this user
    $last_query = "SELECT registration_id FROM event_registration 
                   WHERE user_id = '$user_id' 
                   ORDER BY registration_id DESC LIMIT 1";
    $last_result = mysqli_query($conn, $last_query);
    if ($last_row = mysqli_fetch_assoc($last_result)) {
        $registration_id = $last_row['registration_id'];
    }
}

// If still no registration ID, redirect
if ($registration_id == 0) {
    echo "<script>alert('Registration ID missing. Please try registering again.'); window.location.href='student_events.php';</script>";
    exit();
}

// ==========================================
// FETCH DATA FROM DATABASE
// ==========================================
$query = "SELECT er.*, e.event_name, e.event_date, e.start_time, e.end_time, e.venue
          FROM event_registration er
          JOIN events e ON er.event_id = e.event_id
          WHERE er.registration_id = '$registration_id'";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    echo "<script>alert('Registration not found. Please try registering again.'); window.location.href='student_events.php';</script>";
    exit();
}

$ticket_data = mysqli_fetch_assoc($result);

// ==========================================
// GET DATA FOR TICKET
// ==========================================
$event_name = $ticket_data['event_name'] ?? 'Event';
$venue = $ticket_data['venue'] ?? 'TBA';
$event_date = $ticket_data['event_date'] ?? date('Y-m-d');
$start_time = $ticket_data['start_time'] ?? '00:00';
$end_time = $ticket_data['end_time'] ?? '00:00';

// Get student name and matric from registration
$student_name = $ticket_data['student_name'] ?? 'Not Provided';
$matric_id = $ticket_data['student_matric'] ?? 'Not Provided';
$status = $ticket_data['registration_status'] ?? 'CONFIRMED';

// If still not provided, try to get from users table as fallback
if ($student_name == 'Not Provided' || $matric_id == 'Not Provided') {
    $user_query = "SELECT full_name, username FROM users WHERE id = '" . $ticket_data['user_id'] . "'";
    $user_result = mysqli_query($conn, $user_query);
    if ($user_data = mysqli_fetch_assoc($user_result)) {
        if ($student_name == 'Not Provided') {
            $student_name = $user_data['full_name'] ?? 'Student';
        }
        if ($matric_id == 'Not Provided') {
            $matric_id = $user_data['username'] ?? 'N/A';
        }
    }
}

// If status is WAITING, show different message
$ticket_status = ($status == 'WAITING') ? 'WAITING LIST' : 'CONFIRMED';
$ticket_color = ($status == 'WAITING') ? '#f59e0b' : '#22c55e';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Ticket | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        .ticket-container {
            max-width: 600px;
            width: 100%;
            background: white;
            border-radius: 16px;
            padding: 40px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
            border: 3px solid #1a252f;
            position: relative;
        }
        
        .ticket-container::before {
            content: "FK SCEMS";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 60px;
            font-weight: 900;
            color: rgba(0,0,0,0.03);
            pointer-events: none;
            letter-spacing: 10px;
        }
        
        .ticket-header {
            text-align: center;
            border-bottom: 2px dashed #e2e8f0;
            padding-bottom: 20px;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }
        
        .ticket-header .logo {
            font-size: 36px;
            margin-bottom: 5px;
        }
        
        .ticket-header h1 {
            font-size: 22px;
            font-weight: 900;
            color: #1a252f;
            letter-spacing: 1px;
        }
        
        .ticket-header .subtitle {
            font-size: 12px;
            color: #7f8c8d;
            font-weight: 600;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 20px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 14px;
            margin: 10px 0;
            background: <?= $ticket_color; ?>;
            color: white;
        }
        
        .section {
            margin: 20px 0;
            position: relative;
            z-index: 1;
        }
        
        .section-title {
            font-size: 14px;
            font-weight: 800;
            color: #1a252f;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        
        .section-title i {
            margin-right: 8px;
            color: #1a73e8;
        }
        
        .detail-row {
            display: flex;
            padding: 8px 0;
            font-size: 14px;
            border-bottom: 1px solid #f8fafc;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #7f8c8d;
            width: 120px;
            min-width: 120px;
        }
        
        .detail-value {
            font-weight: 600;
            color: #1a252f;
            flex: 1;
        }
        
        .detail-value .highlight {
            color: #1a73e8;
        }
        
        .qr-section {
            text-align: center;
            margin: 25px 0;
            padding: 20px;
            background: #f8fafc;
            border-radius: 12px;
            position: relative;
            z-index: 1;
            border: 2px dashed #e2e8f0;
        }
        
        .qr-section img {
            width: 150px;
            height: 150px;
            border: 3px solid white;
            border-radius: 8px;
            background: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .qr-section .qr-label {
            font-size: 11px;
            color: #7f8c8d;
            margin-top: 8px;
            font-weight: 600;
        }
        
        .ticket-footer {
            border-top: 2px dashed #e2e8f0;
            padding-top: 15px;
            margin-top: 15px;
            text-align: center;
            font-size: 11px;
            color: #7f8c8d;
            position: relative;
            z-index: 1;
        }
        
        .ticket-footer .ticket-id {
            font-weight: 700;
            color: #1a252f;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            position: relative;
            z-index: 1;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 14px;
            text-align: center;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: #1a73e8;
            color: white;
        }
        
        .btn-primary:hover { 
            background: #1557b0;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(26,115,232,0.3);
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #323232;
        }
        
        .btn-secondary:hover { 
            background: #cbd5e1;
            transform: translateY(-2px);
        }
        
        @media print {
            .btn-group { display: none !important; }
            .ticket-container { box-shadow: none; border: 2px solid #000; padding: 30px; }
            body { background: white; padding: 0; margin: 0; }
            .ticket-container::before { display: none; }
            .qr-section { background: #f8fafc !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            .status-badge { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        }
        
        @media (max-width: 768px) {
            .ticket-container { padding: 20px; }
            .detail-row { flex-direction: column; padding: 5px 0; }
            .detail-label { width: 100%; min-width: 100%; font-size: 12px; }
            .detail-value { font-size: 14px; margin-top: 2px; }
            .btn-group { flex-direction: column; }
            .btn { padding: 14px; }
        }
    </style>
</head>
<body>
    
    <div class="ticket-container">
        <div class="ticket-header">
            <div class="logo">🎫</div>
            <h1>FK SCEMS OFFICIAL TICKET</h1>
            <div class="subtitle">UNIVERSITI MALAYSIA PAHANG AL-SULTAN ABDULLAH</div>
            <div class="status-badge">
                <?php if ($status == 'WAITING'): ?>
                    <i class="fa-solid fa-clock"></i> WAITING LIST
                <?php else: ?>
                    <i class="fa-solid fa-check-circle"></i> CONFIRMED
                <?php endif; ?>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">
                <i class="fa-regular fa-calendar-check"></i> EVENT DETAILS
            </div>
            <div class="detail-row">
                <span class="detail-label">EVENT NAME</span>
                <span class="detail-value highlight"><?= htmlspecialchars($event_name); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">LOCATION</span>
                <span class="detail-value"><?= htmlspecialchars($venue); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">DATE</span>
                <span class="detail-value"><?= date('l, d F Y', strtotime($event_date)); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">TIME</span>
                <span class="detail-value"><?= date('h:i A', strtotime($start_time)); ?> - <?= date('h:i A', strtotime($end_time)); ?></span>
            </div>
        </div>
        
        <div class="section">
            <div class="section-title">
                <i class="fa-regular fa-user"></i> PARTICIPANT DETAILS
            </div>
            <div class="detail-row">
                <span class="detail-label">NAME</span>
                <span class="detail-value highlight"><?= htmlspecialchars($student_name); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">MATRIC ID</span>
                <span class="detail-value"><?= htmlspecialchars($matric_id); ?></span>
            </div>
        </div>
        
        <div class="qr-section">
            <?php
            $qr_data = "Event: " . $event_name . "\n";
            $qr_data .= "Name: " . $student_name . "\n";
            $qr_data .= "Matric: " . $matric_id . "\n";
            $qr_data .= "Date: " . date('d/m/Y', strtotime($event_date)) . "\n";
            $qr_data .= "Ticket ID: #" . $registration_id;
            $qr_encoded = urlencode($qr_data);
            ?>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?= $qr_encoded; ?>" alt="QR Code">
            <div class="qr-label">
                <i class="fa-solid fa-qrcode"></i> SECURE BARCODE DIGITAL ID
            </div>
        </div>
        
        <div class="ticket-footer">
            <p>
                <i class="fa-regular fa-circle-check"></i> 
                Please bring a digital PDF copy or a physical printout of this ticket on event day for faculty merit QR code scanning.
            </p>
            <p style="margin-top:8px;">
                Ticket ID: <span class="ticket-id">#<?= $registration_id; ?></span>
                <span style="margin:0 10px;">|</span>
                Generated: <?= date('d/m/Y h:i A'); ?>
            </p>
        </div>
        
        <div class="btn-group">
            <a href="javascript:window.print()" class="btn btn-primary">
                <i class="fa-solid fa-print"></i> Print Ticket
            </a>
            <a href="student_events.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Back to Events
            </a>
        </div>
    </div>
    
</body>
</html>