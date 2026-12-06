<?php
// student_registration_confirmation.php
session_start();
include('db_conn.php');

if (
    !isset($_SESSION['role']) ||
    ($_SESSION['role'] != 'Undergraduate' &&
        $_SESSION['role'] != 'Postgraduate')
) {
    exit();
}

// Capture registration data from POST
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $event_id = intval($_POST['id']);
    $student_name = mysqli_real_escape_string($conn, $_POST['student_name']);
    $matric_id = mysqli_real_escape_string($conn, $_POST['matric_id']);
    $faculty = mysqli_real_escape_string($conn, $_POST['faculty']);
    $course = mysqli_real_escape_string($conn, $_POST['course']);

    // Store in session for later use
    $_SESSION['temp_reg_data'] = [
        'event_id' => $event_id,
        'student_name' => $student_name,
        'matric_id' => $matric_id,
        'faculty' => $faculty,
        'course' => $course
    ];

    // Check event status
    $query_event = "SELECT * FROM events WHERE event_id = '$event_id' AND event_status = 'ACTIVE'";
    $res_event = mysqli_query($conn, $query_event);

    if (mysqli_num_rows($res_event) == 0) {
        echo "<script>alert('Event is inactive.'); window.location.href='student_events.php';</script>";
        exit();
    }

    $event = mysqli_fetch_assoc($res_event);
    $max_capacity = intval($event['max_participants']);
    $current_count = intval($event['current_participants']);

    // Check if full
    $is_full = ($current_count >= $max_capacity);

    // Get waitlist queue position if full
    $queue_position = 0;
    if ($is_full) {
        $query_queue = "SELECT COUNT(*) as total_queue FROM event_registration WHERE event_id = '$event_id' AND registration_status = 'WAITING'";
        $res_queue = mysqli_query($conn, $query_queue);
        $queue_data = mysqli_fetch_assoc($res_queue);
        $queue_position = intval($queue_data['total_queue']) + 1;
    }

    // QR code data
    $qr_raw_text = "NAME : " . $student_name . "\n" .
        "MATRIC ID : " . $matric_id . "\n" .
        "FACULTY : " . $faculty . "\n" .
        "COURSE : " . $course . "\n\n" .
        "REGISTRATION CONFIRMED!";
    $qr_encoded_text = urlencode($qr_raw_text);

} else {
    header('Location: student_events.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FK SCEMS - Registration Confirmation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* ===== RESET & GLOBAL ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(rgba(255,255,255,0.3), rgba(255,255,255,0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
            padding: 40px 20px;
        }

        /* ===== CARD (matching committee.php) ===== */
        .confirmation-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            padding: 35px 40px;
            border-radius: 0;
            max-width: 900px;
            width: 100%;
        }

        .confirmation-card h1 {
            font-size: 2rem;
            font-weight: 900;
            color: #000;
            border-bottom: 3px solid #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .confirmation-card h1 i {
            margin-right: 12px;
        }

        .confirmation-card .subtitle {
            font-weight: 700;
            font-size: 0.8rem;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
            display: block;
        }

        /* ===== FLEX LAYOUT ===== */
        .flex-container {
            display: flex;
            gap: 30px;
            align-items: flex-start;
        }

        .ticket-section {
            flex: 1;
            min-width: 0;
        }

        .status-section {
            flex: 0 0 280px;
        }

        /* ===== TICKET CARD ===== */
        .ticket-card {
            background: rgba(255,255,255,0.6);
            border: 2px solid #000;
            padding: 20px 25px;
            margin-bottom: 20px;
        }
        .ticket-card h3 {
            font-weight: 900;
            font-size: 1.1rem;
            color: #000;
            margin: 0 0 12px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .ticket-card .divider {
            border-bottom: 2px dashed rgba(0,0,0,0.3);
            margin: 15px 0;
        }
        .ticket-details p {
            margin: 4px 0;
            font-weight: 600;
            color: #000;
            font-size: 0.95rem;
        }
        .ticket-details p strong {
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: #333;
        }

        /* ===== STATUS PANEL ===== */
        .status-panel {
            background: rgba(255,255,255,0.6);
            border: 2px solid #000;
            padding: 20px;
            text-align: center;
        }
        .status-panel h3 {
            font-weight: 900;
            font-size: 1rem;
            color: #000;
            margin: 0 0 15px 0;
        }

        .qr-placeholder {
            margin: 15px 0;
        }
        .qr-placeholder img {
            width: 160px;
            height: 160px;
            border: 2px solid #000;
            background: white;
            padding: 4px;
        }

        .capacity-banner {
            background: #dc2626;
            color: #fff;
            padding: 12px;
            font-weight: 900;
            font-size: 1rem;
            text-transform: uppercase;
            border: 2px solid #000;
            margin-bottom: 15px;
        }

        .capacity-alert-box {
            background: #fee2e2;
            border: 2px solid #000;
            padding: 12px 15px;
            color: #991b1b;
            font-weight: 700;
            font-size: 0.85rem;
            margin-bottom: 15px;
        }

        .waitlist-queue-box {
            background: rgba(0,0,0,0.05);
            border: 2px solid #000;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .waitlist-queue-box h4 {
            font-weight: 900;
            font-size: 1rem;
            color: #000;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .waitlist-queue-box .queue-number {
            font-weight: 900;
            font-size: 1.2rem;
            color: #000;
        }

        /* ===== BUTTONS ===== */
        .btn {
            display: block;
            width: 100%;
            padding: 12px;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            border-radius: 0;
            text-align: center;
            text-decoration: none;
            margin-bottom: 12px;
            transition: background 0.2s;
        }
        .btn-primary {
            background: #000;
            color: #fff;
        }
        .btn-primary:hover {
            background: #333;
        }
        .btn-secondary {
            background: #fff;
            color: #000;
            border: 2px solid #000;
        }
        .btn-secondary:hover {
            background: #f0f0f0;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            body { padding: 20px; }
            .confirmation-card { padding: 20px; }
            .confirmation-card h1 { font-size: 1.5rem; }
            .flex-container {
                flex-direction: column;
            }
            .status-section {
                flex: 1;
                width: 100%;
            }
        }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .confirmation-card { padding: 15px; }
            .confirmation-card h1 { font-size: 1.2rem; }
            .ticket-card { padding: 15px; }
            .status-panel { padding: 15px; }
            .qr-placeholder img { width: 120px; height: 120px; }
        }
    </style>
</head>
<body>

    <div class="confirmation-card">
        <h1><i class="fa-regular fa-circle-check"></i> Registration Confirmation</h1>
        <span class="subtitle"><i class="fa-regular fa-calendar"></i> <?= strtoupper($event['event_name']); ?></span>

        <div class="flex-container">

            <!-- TICKET SECTION -->
            <div class="ticket-section">
                <div class="ticket-card">
                    <h3><i class="fa-solid fa-ticket"></i> Event Ticket</h3>
                    <div class="ticket-details">
                        <p><strong>Event :</strong> <?= htmlspecialchars($event['event_name']); ?></p>
                        <p><strong>Location :</strong> <?= htmlspecialchars($event['venue']); ?></p>
                        <p><strong>Date :</strong> <?= date('d/m/Y', strtotime($event['event_date'])); ?></p>
                        <p><strong>Time :</strong> <?= date('H:i', strtotime($event['start_time'])) . " – " . date('H:i', strtotime($event['end_time'])); ?></p>
                    </div>
                </div>

                <div class="ticket-card">
                    <h3><i class="fa-regular fa-user"></i> Participant Details</h3>
                    <div class="ticket-details">
                        <p><strong>Name :</strong> <?= htmlspecialchars($student_name); ?></p>
                        <p><strong>Matric ID :</strong> <?= htmlspecialchars($matric_id); ?></p>
                        <p><strong>Faculty :</strong> <?= htmlspecialchars($faculty); ?></p>
                        <p><strong>Course :</strong> <?= htmlspecialchars($course); ?></p>
                    </div>
                </div>
            </div>

            <!-- STATUS PANEL -->
            <div class="status-section">

                <?php if (!$is_full) { ?>

                    <div class="status-panel">
                        <h3><i class="fa-regular fa-circle-check" style="color: #16a34a;"></i> Registration Confirmed</h3>
                        <div class="qr-placeholder">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=<?= $qr_encoded_text; ?>" alt="QR Code">
                        </div>
                        <a href="student_register_process.php?student_name=<?= urlencode($student_name); ?>&matric_id=<?= urlencode($matric_id); ?>" class="btn btn-primary">
                            Confirm & Save
                        </a>
                        <a href="student_events.php" class="btn btn-secondary">Back to Events</a>
                    </div>

                <?php } else { ?>

                    <div class="status-panel">
                        <div class="capacity-banner">⚠️ Capacity Reached</div>
                        <div class="capacity-alert-box">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            This event is full (<?= $current_count . "/" . $max_capacity; ?> spots filled). Direct registration is closed.
                        </div>
                        <p style="font-weight:700; font-size:0.8rem; text-align:left; margin-bottom:5px;">Waitlist enabled</p>
                        <a href="student_register_process.php" class="btn btn-primary">Join Waitlist</a>
                        <a href="student_events.php" class="btn btn-secondary">View Other Events</a>
                    </div>

                <?php } ?>

            </div>

        </div>

        <?php if ($is_full) { ?>
            <div class="waitlist-queue-box">
                <h4><i class="fa-regular fa-clock"></i> Waitlist</h4>
                <span class="queue-number">Queue Position: <?= $queue_position; ?></span>
            </div>
        <?php } ?>

    </div>

</body>
</html>