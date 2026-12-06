<?php
session_start();
include '../config.php'; // adjust path if needed

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check event id
if (!isset($_GET['id'])) {
    echo "No event selected.";
    exit();
}

$event_id = $_GET['id'];

// Get event details
$sql = "
SELECT *
FROM events
WHERE event_id = '$event_id'
";

$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "Event not found.";
    exit();
}

$event = mysqli_fetch_assoc($result);

$role = $_SESSION['role'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Event Details</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            margin: 0;
        }

        .container {
            width: 70%;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #004aad;
        }

        .info {
            margin-top: 20px;
        }

        .row {
            margin-bottom: 18px;
        }

        .label {
            font-weight: bold;
            color: #555;
        }

        .value {
            margin-top: 5px;
            font-size: 17px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            margin-right: 10px;
            margin-top: 20px;
        }

        .register {
            background: #28a745;
            color: white;
        }

        .edit {
            background: #ffc107;
            color: black;
        }

        .delete {
            background: #dc3545;
            color: white;
        }

        .qr {
            background: #005596;
            color: white;
        }

        .attendance {
            background: #22c55e;
            color: white;
        }

        .back {
            background: #555;
            color: white;
        }
    </style>
</head>
<body>

<div class="container">
    <h1><?= htmlspecialchars($event['event_name']); ?></h1>

    <div class="info">
        <div class="row">
            <div class="label">Description</div>
            <div class="value"><?= htmlspecialchars($event['event_description']); ?></div>
        </div>

        <div class="row">
            <div class="label">Date</div>
            <div class="value"><?= htmlspecialchars($event['event_date']); ?></div>
        </div>

        <div class="row">
            <div class="label">Time</div>
            <div class="value">
                <?= date("h:i A", strtotime($event['start_time'])) . " - " . date("h:i A", strtotime($event['end_time'])); ?>
            </div>
        </div>

        <div class="row">
            <div class="label">Venue / Location</div>
            <div class="value"><?= htmlspecialchars($event['venue']); ?></div>
        </div>

        <div class="row">
            <div class="label">Maximum Participants</div>
            <div class="value"><?= htmlspecialchars($event['max_participants']); ?></div>
        </div>
    </div>

    <!-- ROLE BUTTONS -->
    <?php if ($role == "Undergraduate" || $role == "Postgraduate") { ?>
        <a href="register_event.php?id=<?= $event_id ?>" class="btn register">
            Register Event
        </a>
    <?php } ?>

    <?php if ($role == "Committee") { ?>
        <a href="edit_event.php?id=<?= $event_id ?>" class="btn edit">
            Edit Event
        </a>
        <a href="delete_event.php?id=<?= $event_id ?>" class="btn delete"
           onclick="return confirm('Delete this event?');">
            Delete Event
        </a>
        <a href="../module4/generate_qr.php?event_id=<?= $event_id ?>" class="btn qr">
            Generate QR Code
        </a>
        <a href="../module4/take_attendance.php?id=<?= $event_id ?>" class="btn attendance">
            <i class="fa-regular fa-clipboard-check"></i> Take Attendance
        </a>
    <?php } ?>

    <a href="javascript:history.back()" class="btn back">
        Back
    </a>
</div>

</body>
</html>