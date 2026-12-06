<?php
// checkin.php
include('config.php'); // now in the root folder

// Get event ID from URL
$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
if ($event_id == 0) {
    die("Invalid event.");
}

// Fetch event details
$sql = "SELECT event_name, event_date, start_time FROM events WHERE event_id = $event_id";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    die("Event not found.");
}
$event = mysqli_fetch_assoc($result);
$event_name = htmlspecialchars($event['event_name']);
$event_date = date('d M Y', strtotime($event['event_date']));
$start_time = date('h:i A', strtotime($event['start_time']));

// Calculate late threshold (15 minutes after start)
$start_timestamp = strtotime($event['event_date'] . ' ' . $event['start_time']);
$late_threshold = $start_timestamp + 900; // 15 minutes

$message = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_name = trim($_POST['student_name']);
    $student_id   = trim($_POST['student_id']);

    // Check if this student already checked in for this event
    $check_sql = "SELECT id FROM attendance WHERE event_id = ? AND student_id = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($check_stmt, "is", $event_id, $student_id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        $message = '<div class="error">⚠️ You have already checked in for this event.</div>';
    } else {
        // Determine status (present or late)
        $now = time();
        $status = ($now > $late_threshold) ? 'late' : 'present';

        // Insert using prepared statement
        $insert_sql = "INSERT INTO attendance (event_id, student_name, student_id, attendance_time, status)
                       VALUES (?, ?, ?, NOW(), ?)";
        $insert_stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($insert_stmt, "isss", $event_id, $student_name, $student_id, $status);
        if (mysqli_stmt_execute($insert_stmt)) {
            $success = true;
            $status_display = ($status == 'late') ? 'Late' : 'Present';
            $message = '<div class="success">✅ Check‑in successful! You are marked as <strong>' . $status_display . '</strong>.</div>';
            // Update current_participants
            mysqli_query($conn, "UPDATE events SET current_participants = current_participants + 1 WHERE event_id = $event_id");
        } else {
            $message = '<div class="error">❌ Error: ' . mysqli_error($conn) . '</div>';
        }
        mysqli_stmt_close($insert_stmt);
    }
    mysqli_stmt_close($check_stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check‑in | <?= $event_name ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e9f2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        .card {
            background: #ffffff;
            border-radius: 16px;
            padding: 40px 35px;
            max-width: 480px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.10);
            border: 1px solid #e2e8f0;
        }
        h2 {
            font-size: 1.8rem;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 5px;
        }
        .event-name {
            font-size: 1.2rem;
            font-weight: 600;
            color: #005596;
            background: #f0f7ff;
            padding: 10px 15px;
            border-radius: 8px;
            margin: 12px 0 20px 0;
            display: inline-block;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px 15px;
            background: #f8fafc;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }
        .info-grid span { font-weight: 700; color: #475569; }
        label {
            display: block;
            font-weight: 700;
            margin: 18px 0 6px;
            color: #1e293b;
        }
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: 0.2s;
            background: #f8fafc;
        }
        input:focus {
            outline: none;
            border-color: #005596;
            background: white;
            box-shadow: 0 0 0 3px rgba(0,85,150,0.1);
        }
        button {
            margin-top: 25px;
            width: 100%;
            padding: 14px;
            background: #005596;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }
        button:hover { background: #003d6b; transform: translateY(-2px); }
        .success {
            background: #dcfce7;
            color: #166534;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #22c55e;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
            border-left: 4px solid #dc2626;
        }
        .back-link {
            display: block;
            margin-top: 20px;
            text-align: center;
            color: #64748b;
            font-weight: 600;
            text-decoration: none;
        }
        .back-link:hover { color: #005596; }
        .small-note {
            margin-top: 15px;
            font-size: 0.85rem;
            color: #94a3b8;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>📌 Check‑in</h2>
        <div class="event-name"><?= $event_name ?></div>

        <div class="info-grid">
            <div><span>📅 Date</span><br><?= $event_date ?></div>
            <div><span>⏰ Time</span><br><?= $start_time ?></div>
        </div>

        <?php if ($success): ?>
            <?= $message ?>
            <a href="event_details.php?id=<?= $event_id ?>" class="back-link">← View event details</a>
        <?php else: ?>
            <?= $message ?>
            <form method="POST">
                <label for="student_name">Full Name</label>
                <input type="text" id="student_name" name="student_name" required placeholder="e.g., Ahmad bin Abdullah">

                <label for="student_id">Student ID / Matric No.</label>
                <input type="text" id="student_id" name="student_id" required placeholder="e.g., A12345">

                <button type="submit"><i class="fa-regular fa-check-circle"></i> Check In Now</button>
            </form>
            <div class="small-note">Your attendance will be recorded as <strong>Present</strong> (or <strong>Late</strong> if you arrive more than 15 minutes after the start).</div>
        <?php endif; ?>
    </div>
</body>
</html>