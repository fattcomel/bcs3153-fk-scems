<?php
// student_register_form.php
session_start();
include('db_conn.php');

// Check student role
if (!isset($_SESSION['role']) || 
    ($_SESSION['role'] != 'Undergraduate' && 
     $_SESSION['role'] != 'Postgraduate')) {
    exit();
}

if (isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    
    $query_event = "SELECT * FROM events WHERE event_id = '$event_id' && event_status = 'ACTIVE'";
    $res_event = mysqli_query($conn, $query_event);
    
    if (mysqli_num_rows($res_event) == 0) {
        echo "<script>alert('Event is inactive or could not be found.'); window.location.href='student_events.php';</script>";
        exit();
    }
    
    $event = mysqli_fetch_assoc($res_event);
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
    <title>FK SCEMS - Event Registration</title>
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
        .reg-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            padding: 35px 40px;
            border-radius: 0;
            max-width: 700px;
            width: 100%;
        }

        .reg-card h1 {
            font-size: 2rem;
            font-weight: 900;
            color: #000;
            border-bottom: 3px solid #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        .reg-card h1 i {
            margin-right: 12px;
        }

        .reg-card .subtitle {
            font-weight: 700;
            font-size: 0.8rem;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 20px;
            display: block;
        }

        /* ===== EVENT INFO BLOCK ===== */
        .event-info-block {
            background: rgba(0,0,0,0.05);
            border: 2px solid #000;
            padding: 20px;
            margin-bottom: 25px;
        }
        .event-info-block h4 {
            font-weight: 900;
            font-size: 1.1rem;
            color: #000;
            margin: 0 0 10px 0;
        }
        .event-info-block p {
            margin: 4px 0;
            font-weight: 600;
            color: #000;
            font-size: 0.95rem;
        }
        .event-info-block p strong {
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
            color: #333;
        }

        /* ===== FORM ===== */
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 900;
            color: #000;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        label i {
            margin-right: 6px;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #000;
            background: rgba(255,255,255,0.8);
            font-size: 0.95rem;
            font-weight: 600;
            color: #000;
            border-radius: 0;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: #005596;
            background: rgba(255,255,255,1);
        }

        .section-title {
            font-weight: 900;
            font-size: 1.1rem;
            color: #000;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin: 30px 0 20px 0;
        }

        /* ===== BUTTONS ===== */
        .action-flex {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }
        .btn {
            padding: 12px 30px;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.85rem;
            border: none;
            cursor: pointer;
            border-radius: 0;
            transition: background 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-cancel {
            background: #fff;
            color: #000;
            border: 2px solid #000;
        }
        .btn-cancel:hover {
            background: #f0f0f0;
        }
        .btn-next {
            background: #000;
            color: #fff;
        }
        .btn-next:hover {
            background: #333;
        }
        .btn-next i {
            margin-left: 8px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            body { padding: 20px; }
            .reg-card { padding: 20px; }
            .reg-card h1 { font-size: 1.5rem; }
            .event-info-block { padding: 15px; }
        }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .reg-card { padding: 15px; }
            .reg-card h1 { font-size: 1.2rem; }
            .action-flex { flex-direction: column; align-items: stretch; }
            .btn { text-align: center; }
        }
    </style>
</head>
<body>

    <!-- ===== CARD ONLY – NO HEADER, NO SIDEBAR ===== -->
    <div class="reg-card">
        <h1><i class="fa-solid fa-pen-to-square"></i> Event Registration</h1>
        <span class="subtitle"><i class="fa-regular fa-calendar"></i> <?= strtoupper($event['event_name']); ?></span>

        <!-- Event Info -->
        <div class="event-info-block">
            <h4><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($event['event_name']); ?></h4>
            <p><strong>Location :</strong> <?= htmlspecialchars($event['venue']); ?></p>
            <p><strong>Date :</strong> <?= date('d/m/Y', strtotime($event['event_date'])); ?></p>
            <p><strong>Time :</strong> <?= date('H:i', strtotime($event['start_time'])) . " – " . date('H:i', strtotime($event['end_time'])); ?></p>
        </div>

        <!-- Participant Details -->
        <div class="section-title"><i class="fa-regular fa-user"></i> Participant Details</div>

        <form action="student_registration_confirmation.php" method="POST">
            <input type="hidden" name="id" value="<?= $event['event_id']; ?>">

            <div class="form-group">
                <label><i class="fa-regular fa-user"></i> Full Name</label>
                <input type="text" name="student_name" required placeholder="Enter your full name">
            </div>

            <div class="form-group">
                <label><i class="fa-regular fa-id-card"></i> Matric ID</label>
                <input type="text" name="matric_id" required placeholder="e.g., CD23027">
            </div>

            <div class="form-group">
                <label><i class="fa-regular fa-building"></i> Faculty</label>
                <input type="text" name="faculty" required placeholder="e.g., FACULTY OF COMPUTING">
            </div>

            <div class="form-group">
                <label><i class="fa-regular fa-book"></i> Course</label>
                <input type="text" name="course" required placeholder="e.g., GRAPHICS AND MULTIMEDIA TECHNOLOGY">
            </div>

            <div class="action-flex">
                <a href="student_events.php" class="btn btn-cancel">Cancel</a>
                <button type="submit" class="btn btn-next">Next <i class="fa-solid fa-arrow-right"></i></button>
            </div>
        </form>
    </div>

</body>
</html>