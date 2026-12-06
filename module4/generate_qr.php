<?php
// generate_qr.php
session_start();
include('../config.php'); // adjust if needed

// 1. Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// 2. Only Committee can generate QR codes
if ($_SESSION['role'] != 'Committee') {
    die("Access denied. Only committee members can generate QR codes.");
}

// 3. Get event ID
if (!isset($_GET['event_id'])) {
    die("Event ID missing.");
}
$event_id = intval($_GET['event_id']); // sanitise

// 4. Fetch event details
$sql = "SELECT * FROM events WHERE event_id = $event_id";
$result = mysqli_query($conn, $sql);
if (mysqli_num_rows($result) == 0) {
    die("Event not found.");
}
$event = mysqli_fetch_assoc($result);

// 5. Build the URL that will be encoded in the QR code
//    This now points to the CHECK‑IN FORM (checkin.php)
//    Construct absolute URL reliably
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$host = $_SERVER['HTTP_HOST'];
$script_path = dirname($_SERVER['SCRIPT_NAME']); // e.g., /committee

// Remove trailing slash if any, then go up one level to the root
$base_path = rtrim($script_path, '/\\');
$base_path = dirname($base_path); // one level up (root)

// Final base URL for the check-in page
$base_url = $protocol . "://" . $host . $base_path . "/checkin.php?id=" . $event_id;

// Generate QR code image using the same URL
$qr_image_url = "https://api.qrserver.com/v1/create-qr-code/?size=350x350&data=" . urlencode($base_url);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code for Event | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #005596;
            --white: #ffffff;
            --black: #000000;
            --sidebar-width: 320px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(rgba(255,255,255,0.3), rgba(255,255,255,0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
        }

        /* ---- HEADER ---- */
        .admin-header {
            height: 80px;
            background: rgba(255,255,255,0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 1px solid #ddd;
            z-index: 1000;
            flex-shrink: 0;
        }
        .header-left { display: flex; align-items: center; gap: 20px; }
        .header-logo { height: 60px; }
        .dots-separator { color: #cbd5e1; font-size: 2rem; letter-spacing: 5px; font-weight: bold; }
        .system-name { font-weight: 900; font-size: 1.8rem; letter-spacing: -0.5px; }
        .system-name span { color: #005596; }
        .header-right { display: flex; align-items: center; gap: 25px; }
        .icon-btn {
            font-size: 1.4rem;
            color: #333;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: 0.2s;
        }
        .icon-btn:hover { background: #f1f5f9; }
        .profile-container { position: relative; }
        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 18px 6px 6px;
            border: 1px solid #e2e8f0;
            border-radius: 50px;
            background: white;
            font-weight: 900;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .avatar-circle {
            width: 38px;
            height: 38px;
            background: #000;
            border-radius: 50%;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 60px;
            background: #fff;
            min-width: 220px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-radius: 8px;
            padding: 10px 0;
            border: 2px solid #000;
        }
        .dropdown-menu.show { display: block; }
        .dropdown-menu a {
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #000;
            font-weight: 700;
            font-size: 0.9rem;
        }
        .dropdown-menu a:hover { background: #f0f0f0; }

        /* ---- SIDEBAR ---- */
        .dashboard-wrapper { display: flex; flex: 1; overflow: hidden; }
        .sidebar {
            width: var(--sidebar-width);
            background: rgba(255,255,255,0.8);
            border-right: 3px solid var(--black);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .sidebar-brand {
            padding: 40px 30px 20px 30px;
            font-weight: 900;
            font-size: 1.6rem;
            text-transform: uppercase;
            border-bottom: 3px solid #000;
        }
        .sidebar-role {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            color: #666;
            padding: 10px 0;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 3px solid #000;
        }
        .sidebar-menu {
            flex: 1;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 25px 30px;
            text-decoration: none;
            color: var(--black);
            font-weight: 900;
            font-size: 1.1rem;
            text-transform: uppercase;
            border-top: 3px solid var(--black);
            transition: 0.2s;
        }
        .sidebar-menu a i { width: 25px; text-align: center; font-size: 1.3rem; }
        .sidebar-menu a:hover { background: #f0f0f0; }
        .sidebar-menu a.active { background: #e5e7eb; }
        .logout-link { border-top: 3px solid var(--black); margin-top: auto; }
        .logout-link a { color: #dc2626 !important; }
        .logout-link a i { color: #dc2626 !important; }
        .logout-link a:hover { background: #fee2e2 !important; }

        /* ---- MAIN CONTENT ---- */
        .main-content {
            flex: 1;
            padding: 40px 60px;
            overflow-y: auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .qr-container {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            border-radius: 16px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }

        .qr-container h2 {
            font-size: 2rem;
            font-weight: 900;
            color: var(--black);
            margin-bottom: 5px;
        }
        .qr-container h2 i {
            color: #005596;
            margin-right: 10px;
        }

        .qr-container .event-name {
            font-size: 1.3rem;
            font-weight: 700;
            color: #005596;
            margin-bottom: 20px;
            padding: 10px;
            background: rgba(0,85,150,0.08);
            border-radius: 8px;
        }

        .qr-container .qr-wrapper {
            display: flex;
            justify-content: center;
            margin: 15px 0;
        }

        .qr-container .qr-wrapper img {
            max-width: 100%;
            height: auto;
            border: 3px solid var(--black);
            border-radius: 12px;
            padding: 12px;
            background: white;
            cursor: pointer;
            transition: 0.3s ease;
            max-width: 350px;
        }

        .qr-container .qr-wrapper img:hover {
            transform: scale(1.02);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .qr-container .hint {
            font-size: 1rem;
            color: #666;
            font-weight: 600;
            margin: 10px 0;
        }

        .qr-container .hint i {
            color: #22c55e;
            margin-right: 8px;
        }

        .qr-container .event-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 15px 0;
            text-align: left;
            background: rgba(0,0,0,0.03);
            padding: 15px;
            border-radius: 8px;
        }

        .qr-container .event-details .detail-item {
            font-weight: 700;
            color: #666;
        }
        .qr-container .event-details .detail-item strong {
            color: var(--black);
            display: block;
            font-size: 0.7rem;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .qr-container .btn-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .btn {
            padding: 12px 28px;
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: 3px solid var(--black);
            background: white;
            color: var(--black);
            border-radius: 8px;
        }
        .btn:hover {
            background: var(--black);
            color: white;
            transform: translateY(-2px);
        }
        .btn-primary {
            background: var(--black);
            color: white;
        }
        .btn-primary:hover {
            background: #333;
        }
        .btn-secondary {
            background: white;
            color: var(--black);
        }
        .btn-secondary:hover {
            background: #f0f0f0;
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

        /* ---- QR MODAL (click to enlarge) ---- */
        .qr-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.85);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }
        .qr-modal.show {
            display: flex;
        }
        .qr-modal .modal-content {
            position: relative;
            background: white;
            padding: 30px;
            border-radius: 16px;
            max-width: 90%;
            max-height: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.5);
            text-align: center;
        }
        .qr-modal .modal-content img {
            max-width: 100%;
            max-height: 70vh;
            border: 3px solid var(--black);
            border-radius: 8px;
            padding: 12px;
            background: white;
        }
        .qr-modal .modal-content .close-btn {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 2.5rem;
            font-weight: 900;
            color: #333;
            cursor: pointer;
            transition: 0.2s;
        }
        .qr-modal .modal-content .close-btn:hover {
            color: #000;
            transform: scale(1.2);
        }
        .qr-modal .modal-content .modal-event-name {
            font-weight: 900;
            font-size: 1.2rem;
            color: var(--black);
            margin-top: 10px;
        }
        .qr-modal .modal-content .modal-hint {
            font-size: 0.9rem;
            color: #666;
            margin-top: 5px;
        }

        /* ---- RESPONSIVE ---- */
        @media (max-width: 768px) {
            .main-content { padding: 20px; }
            .sidebar { width: 200px; min-width: 200px; }
            .admin-header { padding: 0 20px; }
            .header-logo { height: 40px; }
            .system-name { font-size: 1.2rem; }
            .qr-container { padding: 25px; }
            .qr-container h2 { font-size: 1.5rem; }
            .qr-container .event-name { font-size: 1.1rem; }
            .qr-container .event-details { grid-template-columns: 1fr; }
            .qr-container .qr-wrapper img { max-width: 250px; }
            .btn { padding: 10px 20px; font-size: 0.75rem; }
        }

        @media (max-width: 480px) {
            .main-content { padding: 15px; }
            .admin-header { padding: 0 15px; }
            .profile-trigger .admin-label { display: none; }
            .qr-container { padding: 20px; }
            .qr-container h2 { font-size: 1.2rem; }
            .qr-container .event-name { font-size: 0.95rem; }
            .qr-container .qr-wrapper img { max-width: 200px; }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <?php include('../includes/header_committee.php'); ?>

    <div class="dashboard-wrapper">
        <!-- SIDEBAR -->
        <?php include('../includes/sidebar_committee.php'); ?>

        <main class="main-content">
            <div class="qr-container">
                <h2><i class="fa-solid fa-qrcode"></i> QR Code</h2>
                
                <div class="event-name">
                    <i class="fa-regular fa-calendar"></i> 
                    <?= htmlspecialchars($event['event_name']); ?>
                </div>

                <!-- QR Image - Clickable -->
                <div class="qr-wrapper">
                    <img src="<?= $qr_image_url; ?>" 
                         alt="QR Code for <?= htmlspecialchars($event['event_name']); ?>" 
                         onclick="openQRModal()"
                         title="Click to enlarge">
                </div>

                <div class="hint">
                    <i class="fa-regular fa-circle-check"></i> 
                    Scan to check‑in for this event
                    <br>
                    <span style="font-size:0.8rem;color:#005596;cursor:pointer;" onclick="openQRModal()">
                        <i class="fa-regular fa-expand"></i> Click QR to enlarge
                    </span>
                </div>

                <!-- Event Details Summary -->
                <div class="event-details">
                    <div class="detail-item">
                        <strong>📅 Date</strong>
                        <?= date('d M Y', strtotime($event['event_date'])); ?>
                    </div>
                    <div class="detail-item">
                        <strong>⏰ Time</strong>
                        <?= date('h:i A', strtotime($event['start_time'])); ?> - <?= date('h:i A', strtotime($event['end_time'])); ?>
                    </div>
                    <div class="detail-item">
                        <strong>📍 Venue</strong>
                        <?= htmlspecialchars($event['venue']); ?>
                    </div>
                    <div class="detail-item">
                        <strong>👥 Capacity</strong>
                        <?= $event['current_participants']; ?> / <?= $event['max_participants']; ?>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="btn-group">
                    <a href="take_attendance.php?id=<?= $event_id; ?>" class="btn btn-success">
                        <i class="fa-solid fa-clipboard-check"></i> Take Attendance
                    </a>
                    <a href="event_details.php?id=<?= $event_id; ?>" class="btn btn-primary">
                        <i class="fa-solid fa-arrow-left"></i> Back to Event
                    </a>
                    <a href="generate_qr.php?event_id=<?= $event_id; ?>" class="btn btn-secondary" title="Refresh QR">
                        <i class="fa-solid fa-rotate"></i> Refresh
                    </a>
                </div>
            </div>

            <!-- QR Modal (enlarged) -->
            <div class="qr-modal" id="qrModal" onclick="closeQRModal(event)">
                <div class="modal-content" onclick="event.stopPropagation();">
                    <span class="close-btn" onclick="closeQRModal()">&times;</span>
                    <img src="<?= $qr_image_url; ?>" alt="QR Code enlarged">
                    <div class="modal-event-name"><?= htmlspecialchars($event['event_name']); ?></div>
                    <div class="modal-hint">Scan to check‑in for this event</div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Profile dropdown
        function toggleDropdown() {
            document.getElementById('profileDropdown').classList.toggle('show');
        }
        window.onclick = function(event) {
            if (!event.target.closest('.profile-container')) {
                var dropdowns = document.getElementsByClassName('dropdown-menu');
                for (var i = 0; i < dropdowns.length; i++) {
                    if (dropdowns[i].classList.contains('show')) {
                        dropdowns[i].classList.remove('show');
                    }
                }
            }
        }

        // QR Modal functions
        function openQRModal() {
            document.getElementById('qrModal').classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeQRModal(event) {
            if (event && event.target !== event.currentTarget) return;
            document.getElementById('qrModal').classList.remove('show');
            document.body.style.overflow = '';
        }

        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeQRModal();
            }
        });
    </script>

</body>
</html>