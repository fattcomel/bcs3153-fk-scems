<?php
// take_attendance.php
session_start();
include('db_conn.php');

// ---------- Ensure required columns exist ----------
$table = 'event_registration';
$columns_needed = [
    'attendance_status' => "ENUM('PENDING','PRESENT','LATE','ABSENT') DEFAULT 'PENDING'",
    'attendance_time' => "DATETIME DEFAULT NULL",
    'is_volunteer' => "TINYINT(1) DEFAULT 0"
];
foreach ($columns_needed as $col => $def) {
    $check = "SHOW COLUMNS FROM $table LIKE '$col'";
    $res = mysqli_query($conn, $check);
    if (mysqli_num_rows($res) == 0) {
        $alter = "ALTER TABLE $table ADD COLUMN $col $def";
        mysqli_query($conn, $alter) or die("Failed to add column $col: " . mysqli_error($conn));
    } else {
        // For attendance_status, always modify to include 'LATE'
        if ($col == 'attendance_status') {
            $alter = "ALTER TABLE $table MODIFY COLUMN $col $def";
            mysqli_query($conn, $alter) or die("Failed to modify column $col: " . mysqli_error($conn));
        }
    }
}

// Ensure points_transactions table exists
$check_pts = "SHOW TABLES LIKE 'points_transactions'";
if (mysqli_num_rows(mysqli_query($conn, $check_pts)) == 0) {
    $create_pts = "CREATE TABLE points_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        event_id INT NOT NULL,
        points INT NOT NULL,
        reason VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id),
        FOREIGN KEY (event_id) REFERENCES events(event_id)
    )";
    mysqli_query($conn, $create_pts) or die("Failed to create points_transactions: " . mysqli_error($conn));
}

// Admin AND Committee allowed
if (!isset($_SESSION['role']) || ($_SESSION['role'] != "Admin" && $_SESSION['role'] != "Committee")) {
    echo "<script>alert('Access denied! Only Admin and Committee can access.');</script>";
    exit();
}

// ---------- Event ID detection (checks both 'id' and 'event_id') ----------
if (isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
} elseif (isset($_GET['event_id'])) {
    $event_id = intval($_GET['event_id']);
} else {
    die("No event selected.");
}

$current_user_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!$current_user_id) {
    echo "<script>alert('User ID not found. Please login again.'); window.location.href='../module1/login.php';</script>";
    exit();
}

// Check event ownership (committee only; admin can view all)
if ($_SESSION['role'] == "Committee") {
    $query_event = "SELECT * FROM events WHERE event_id = '$event_id' AND created_by = '$current_user_id'";
} else {
    $query_event = "SELECT * FROM events WHERE event_id = '$event_id'";
}
$res_event = mysqli_query($conn, $query_event);

if (mysqli_num_rows($res_event) == 0) {
    echo "<script>alert('Event not found or unauthorized access.'); window.location.href='committee_dashboard.php';</script>";
    exit();
}
$event = mysqli_fetch_assoc($res_event);

// ---------- POINTS HELPER FUNCTION ----------
function updatePointsForAttendance($conn, $user_id, $event_id, $attendance_status, $is_volunteer = 0)
{
    // Remove existing points for this event (to avoid duplicates)
    $del_query = "DELETE FROM points_transactions WHERE user_id = $user_id AND event_id = $event_id";
    mysqli_query($conn, $del_query);

    $points = 0;
    $reason = '';
    if ($attendance_status == 'PRESENT') {
        $points = 10;
        $reason = 'Present on time';
    } elseif ($attendance_status == 'LATE') {
        $points = 5;
        $reason = 'Late arrival';
    } elseif ($attendance_status == 'ABSENT') {
        $points = -10;
        $reason = 'Absent without notice';
    }

    // Volunteer bonus
    if ($is_volunteer && $attendance_status != 'ABSENT') {
        $points += 5;
        $reason .= ' + Volunteer/helper bonus';
    }

    if ($points != 0) {
        $insert = "INSERT INTO points_transactions (user_id, event_id, points, reason) 
                   VALUES ($user_id, $event_id, $points, '$reason')";
        mysqli_query($conn, $insert);
    }
}

// ---------- DELETE ATTENDANCE ----------
if (isset($_GET['delete']) && isset($_GET['rid'])) {
    $reg_id = intval($_GET['rid']);

    // Get user
    $get = "SELECT user_id FROM event_registration WHERE registration_id = '$reg_id' AND event_id = '$event_id'";
    $result = mysqli_query($conn, $get);
    if ($row = mysqli_fetch_assoc($result)) {
        $user_id = $row['user_id'];

        // Delete points
        mysqli_query($conn, "DELETE FROM points_transactions WHERE user_id = '$user_id' AND event_id = '$event_id'");

        // Reset attendance
        mysqli_query($conn, "UPDATE event_registration SET attendance_status='PENDING', attendance_time=NULL, is_volunteer=0 WHERE registration_id='$reg_id' AND event_id='$event_id'");
    }

    header("Location: take_attendance.php?id=" . $event_id);
    exit();
}

// ---------- PROCESS ATTENDANCE UPDATE (with affected rows check) ----------
if (isset($_GET['action']) && isset($_GET['rid'])) {
    $reg_id = intval($_GET['rid']);
    $action = $_GET['action'];
    $valid_actions = ['PRESENT', 'LATE', 'ABSENT'];
    if (in_array($action, $valid_actions)) {
        // Get user and volunteer flag
        $reg_query = "SELECT user_id, is_volunteer FROM event_registration WHERE registration_id = '$reg_id' AND event_id = '$event_id'";
        $reg_res = mysqli_query($conn, $reg_query);
        if ($reg_row = mysqli_fetch_assoc($reg_res)) {
            $user_id = $reg_row['user_id'];
            $is_volunteer = $reg_row['is_volunteer'];

            $current_time = date('Y-m-d H:i:s');
            $update = "UPDATE event_registration 
                       SET attendance_status = '$action', attendance_time = '$current_time' 
                       WHERE registration_id = '$reg_id' AND event_id = '$event_id'";
            if (mysqli_query($conn, $update)) {
                // Check if any row was actually updated
                if (mysqli_affected_rows($conn) == 0) {
                    die("FAILED UPDATE: reg=$reg_id event=$event_id");
                }

                updatePointsForAttendance($conn, $user_id, $event_id, $action, $is_volunteer);
                header("Location: take_attendance.php?id=" . $event_id);
                exit();
            } else {
                die("Update failed: " . mysqli_error($conn));
            }
        } else {
            die("Registration record not found for reg_id: $reg_id");
        }
    }
}

// ---------- TOGGLE VOLUNTEER (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_volunteer'])) {
    $reg_id = intval($_POST['reg_id']);
    $new_val = intval($_POST['is_volunteer']);
    $query = "UPDATE event_registration SET is_volunteer = $new_val WHERE registration_id = '$reg_id' AND event_id = '$event_id'";
    mysqli_query($conn, $query);

    // Recalculate points if attendance already marked
    $reg_query = "SELECT user_id, is_volunteer, attendance_status FROM event_registration WHERE registration_id = '$reg_id' AND event_id = '$event_id'";
    $reg_res = mysqli_query($conn, $reg_query);
    if ($reg_row = mysqli_fetch_assoc($reg_res)) {
        $status = $reg_row['attendance_status'];
        if ($status != 'PENDING') {
            updatePointsForAttendance($conn, $reg_row['user_id'], $event_id, $status, $reg_row['is_volunteer']);
        }
    }
    header("Location: take_attendance.php?id=" . $event_id);
    exit();
}

// ---------- GET CONFIRMED STUDENTS ----------
$query_students = "
SELECT 
er.registration_id,
er.event_id,
er.user_id,
er.registration_status,
er.attendance_status,
er.attendance_time,
er.is_volunteer,
u.full_name,
u.student_id
FROM event_registration er
JOIN users u 
ON er.user_id = u.id
WHERE er.event_id = '$event_id'
AND er.registration_status='CONFIRMED'
ORDER BY er.registration_id ASC";
$res_students = mysqli_query($conn, $query_students);
$total_students = mysqli_num_rows($res_students);

// ---------- QR CODE URL (points to scan_attendance.php) ----------
$base_url = "http://" . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . "/../module4/scan_attendance.php?event_id=" . $event_id;
$qr_image_url = "https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=" . urlencode($base_url);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>FK SCEMS - Take Attendance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #005596;
            --white: #ffffff;
            --black: #000000;
            --sidebar-width: 320px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
        }

        .admin-header {
            height: 80px;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 1px solid #ddd;
            z-index: 1000;
            flex-shrink: 0;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-logo {
            height: 60px;
        }

        .dots-separator {
            color: #cbd5e1;
            font-size: 2rem;
            letter-spacing: 5px;
            font-weight: bold;
        }

        .system-name {
            font-weight: 900;
            font-size: 1.8rem;
            letter-spacing: -0.5px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 25px;
        }

        .icon-btn {
            font-size: 1.4rem;
            color: #333;
            cursor: pointer;
        }

        .profile-container {
            position: relative;
        }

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

        .admin-label {
            font-weight: 900;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 60px;
            background: #fff;
            min-width: 220px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            padding: 10px 0;
            border: 2px solid #000;
        }

        .dropdown-menu.show {
            display: block;
        }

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

        .dropdown-menu a:hover {
            background: #f0f0f0;
        }

        .dashboard-wrapper {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: rgba(255, 255, 255, 0.8);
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

        .sidebar-menu a i {
            width: 25px;
            text-align: center;
            font-size: 1.3rem;
        }

        .sidebar-menu a:hover {
            background: #f0f0f0;
        }

        .sidebar-menu a.active {
            background: #e5e7eb;
        }

        .logout-link {
            border-top: 3px solid var(--black);
            margin-top: auto;
        }

        .logout-link a {
            color: #dc2626 !important;
        }

        .logout-link a i {
            color: #dc2626 !important;
        }

        .logout-link a:hover {
            background: #fee2e2 !important;
        }

        .main-content {
            flex: 1;
            padding: 40px 60px;
            overflow-y: auto;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }

        .page-title {
            font-size: 3.5rem;
            font-weight: 900;
            margin: 0;
            color: var(--black);
        }

        .page-title i {
            margin-right: 10px;
        }

        .breadcrumb {
            font-weight: 800;
            font-size: 0.85rem;
            color: var(--black);
            margin: 10px 0;
        }

        .title-separator {
            border: 0;
            border-top: 4px solid var(--black);
            margin-bottom: 40px;
            width: 100%;
        }

        .last-updated {
            font-weight: 700;
            font-size: 0.85rem;
            color: #666;
        }

        .event-info {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            margin-bottom: 30px;
        }

        .event-info .event-title {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--black);
            margin-bottom: 15px;
        }

        .event-info .event-title i {
            margin-right: 10px;
        }

        .event-details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .event-detail-item {
            font-weight: 700;
            color: #666;
        }

        .event-detail-item strong {
            color: var(--black);
            display: block;
            font-size: 0.75rem;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .event-detail-item span {
            font-size: 0.95rem;
        }

        .status-badge {
            padding: 4px 14px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-DRAFT {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }

        .status-ACTIVE {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
        }

        .status-CANCELLED {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
        }

        .status-COMPLETED {
            background: #dbeafe;
            border-color: #1a73e8;
            color: #1a56db;
        }

        /* QR Section */
        .qr-section {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }

        .qr-section .qr-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .qr-section .qr-left img {
            border: 2px solid var(--black);
            background: white;
            padding: 8px;
            width: 150px;
            height: 150px;
            object-fit: contain;
            cursor: pointer;
            transition: 0.2s;
        }

        .qr-section .qr-left img:hover {
            opacity: 0.85;
            transform: scale(1.02);
        }

        .qr-section .qr-left .qr-info h4 {
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--black);
        }

        .qr-section .qr-left .qr-info p {
            color: #666;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .qr-section .qr-right {
            text-align: right;
        }

        .qr-section .qr-right .btn-refresh {
            padding: 10px 20px;
            background: var(--black);
            color: white;
            border: none;
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            font-size: 0.8rem;
            transition: background 0.3s ease;
        }

        .qr-section .qr-right .btn-refresh:hover {
            background: #333;
        }

        .qr-section .qr-right .qr-hint {
            font-size: 0.8rem;
            color: #666;
            font-weight: 700;
            margin-top: 8px;
        }

        /* QR Modal (overlay) */
        .qr-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.85);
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
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            text-align: center;
        }

        .qr-modal .modal-content img {
            max-width: 100%;
            max-height: 70vh;
            border: 3px solid var(--black);
            padding: 10px;
            background: white;
        }

        .qr-modal .modal-content .close-btn {
            position: absolute;
            top: 10px;
            right: 20px;
            font-size: 2rem;
            font-weight: 900;
            color: #333;
            cursor: pointer;
            transition: 0.2s;
        }

        .qr-modal .modal-content .close-btn:hover {
            color: #000;
            transform: scale(1.2);
        }

        .qr-modal .modal-content .event-name {
            font-weight: 900;
            font-size: 1.2rem;
            color: var(--black);
            margin-top: 10px;
        }

        .qr-modal .modal-content .hint {
            font-size: 0.9rem;
            color: #666;
            margin-top: 5px;
        }

        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 15px;
            flex-wrap: wrap;
        }

        .action-bar h3 {
            font-size: 1.3rem;
            font-weight: 900;
            color: var(--black);
            margin: 0;
        }

        .action-bar h3 .count {
            background: var(--black);
            color: white;
            padding: 2px 12px;
            font-size: 0.9rem;
            margin-left: 10px;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 20px;
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            border: 2px solid var(--black);
            background: white;
            color: var(--black);
        }

        .btn:hover {
            background: var(--black);
            color: white;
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

        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: rgba(0, 0, 0, 0.05);
            padding: 18px 20px;
            text-align: left;
            border-bottom: 3px solid var(--black);
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.8rem;
            color: #666;
        }

        tbody td {
            padding: 16px 20px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--black);
        }

        tbody tr:hover td {
            background: rgba(0, 0, 0, 0.02);
        }

        .student-name {
            font-weight: 900;
            color: var(--black);
        }

        .matric-code {
            font-family: 'Courier New', monospace;
            background: rgba(0, 0, 0, 0.05);
            padding: 3px 12px;
            border: 2px solid rgba(0, 0, 0, 0.2);
            display: inline-block;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .attendance-badge {
            padding: 4px 14px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .attendance-badge.PENDING {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }

        .attendance-badge.PRESENT {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
        }

        .attendance-badge.LATE {
            background: #fef9c3;
            border-color: #f59e0b;
            color: #92400e;
        }

        .attendance-badge.ABSENT {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-attendance {
            padding: 6px 14px;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid var(--black);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s ease;
            background: white;
            color: var(--black);
            cursor: pointer;
        }

        .btn-attendance:hover {
            background: var(--black);
            color: white;
        }

        .btn-present {
            border-color: #22c55e;
            color: #22c55e;
        }

        .btn-present:hover {
            background: #22c55e;
            color: white;
        }

        .btn-late {
            border-color: #f59e0b;
            color: #f59e0b;
        }

        .btn-late:hover {
            background: #f59e0b;
            color: white;
        }

        .btn-absent {
            border-color: #dc2626;
            color: #dc2626;
        }

        .btn-absent:hover {
            background: #dc2626;
            color: white;
        }

        /* Volunteer toggle */
        .volunteer-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 700;
            font-size: 0.75rem;
        }

        .volunteer-toggle input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #005596;
        }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #666;
            font-weight: 700;
        }

        .empty-state i {
            font-size: 3rem;
            display: block;
            margin-bottom: 15px;
            color: #999;
        }

        .empty-state span {
            font-size: 0.85rem;
            color: #999;
        }

        @media (max-width: 1024px) {
            .sidebar {
                width: 240px;
                min-width: 240px;
            }

            .event-details-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }

            .sidebar {
                width: 200px;
                min-width: 200px;
            }

            .page-title {
                font-size: 2rem;
            }

            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .admin-header {
                padding: 0 20px;
            }

            th,
            td {
                padding: 12px 15px;
                font-size: 0.8rem;
            }

            .event-details-grid {
                grid-template-columns: 1fr;
            }

            .btn-group {
                flex-direction: column;
            }

            .action-buttons {
                flex-direction: column;
            }

            .qr-section {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }

            .qr-section .qr-left {
                flex-direction: column;
            }

            .qr-section .qr-right {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding: 15px;
            }

            .admin-header {
                padding: 0 15px;
            }

            .profile-trigger .admin-label {
                display: none;
            }

            th,
            td {
                padding: 10px 12px;
                font-size: 0.7rem;
            }

            .event-info .event-title {
                font-size: 1.1rem;
            }
        }
    </style>
</head>

<body>

    <?php include('../includes/header_committee.php'); ?>

    <div class="dashboard-wrapper">
        <?php include('../includes/sidebar_committee.php'); ?>

        <main class="main-content">

            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fa-solid fa-clipboard-check"></i> ATTENDANCE TRACKER</h1>
                    <p class="breadcrumb">EVENT / ATTENDANCE / TAKE ATTENDANCE</p>
                </div>
                <div class="last-updated">
                    <i class="fa-regular fa-clock"></i> Last updated: <?= date('d/m/Y h:i A'); ?>
                </div>
            </div>
            <hr class="title-separator">

            <!-- Event Info -->
            <div class="event-info">
                <div class="event-title">
                    <i class="fa-solid fa-calendar"></i> <?= strtoupper(htmlspecialchars($event['event_name'])); ?>
                </div>
                <div class="event-details-grid">
                    <div class="event-detail-item">
                        <strong>📅 Date</strong>
                        <span><?= date('d M Y', strtotime($event['event_date'])); ?></span>
                    </div>
                    <div class="event-detail-item">
                        <strong>⏰ Time</strong>
                        <span><?= date('h:i A', strtotime($event['start_time'])); ?> -
                            <?= date('h:i A', strtotime($event['end_time'])); ?></span>
                    </div>
                    <div class="event-detail-item">
                        <strong>📍 Venue</strong>
                        <span><?= htmlspecialchars($event['venue']); ?></span>
                    </div>
                    <div class="event-detail-item">
                        <strong>👥 Participants</strong>
                        <span><?= $event['current_participants']; ?> / <?= $event['max_participants']; ?></span>
                    </div>
                    <div class="event-detail-item">
                        <strong>📊 Status</strong>
                        <span class="status-badge status-<?= $event['event_status']; ?>">
                            <?= $event['event_status']; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- QR CODE SECTION (clickable) -->
            <div class="qr-section">
                <div class="qr-left">
                    <img src="<?= $qr_image_url; ?>" alt="QR Code for Attendance" id="qrImage" onclick="openQRModal()">
                    <div class="qr-info">
                        <h4><i class="fa-solid fa-qrcode"></i> Scan QR to Mark Attendance</h4>
                        <p>Students can scan this QR code using their phone camera.</p>
                        <p style="font-size:0.8rem;color:#666;font-weight:600;margin-top:5px;">
                            <i class="fa-regular fa-circle-check" style="color:#22c55e;"></i>
                            Attendance will be automatically recorded as PRESENT (on time) or LATE based on scan time.
                        </p>
                        <p style="font-size:0.75rem;color:#005596;font-weight:700;margin-top:8px;cursor:pointer;"
                            onclick="openQRModal()">
                            <i class="fa-regular fa-expand"></i> Click QR to enlarge
                        </p>
                    </div>
                </div>
                <div class="qr-right">
                    <a href="take_attendance.php?id=<?= $event_id; ?>" class="btn-refresh" title="Refresh QR Code">
                        <i class="fa-solid fa-rotate"></i> Refresh QR
                    </a>
                    <div class="qr-hint">
                        <i class="fa-regular fa-lightbulb"></i> Show this code to students
                    </div>
                </div>
            </div>

            <!-- QR Modal -->
            <div class="qr-modal" id="qrModal" onclick="closeQRModal(event)">
                <div class="modal-content" onclick="event.stopPropagation();">
                    <span class="close-btn" onclick="closeQRModal()">&times;</span>
                    <img src="<?= $qr_image_url; ?>" alt="QR Code enlarged">
                    <div class="event-name"><?= htmlspecialchars($event['event_name']); ?></div>
                    <div class="hint">Scan to mark attendance</div>
                </div>
            </div>

            <!-- Action Bar -->
            <div class="action-bar">
                <h3>
                    <i class="fa-solid fa-users"></i> Confirmed Participants
                    <span class="count"><?= $total_students; ?></span>
                </h3>
                <div class="btn-group">
                    <a href="manage_events_committee.php" class="btn btn-secondary">
                        <i class="fa-solid fa-list"></i> Select Event
                    </a>
                    <a href="../module1/committee_dashboard.php" class="btn btn-primary">
                        <i class="fa-solid fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>

            <!-- Table -->
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 18%;">Student Name</th>
                            <th style="width: 15%;">Matric ID</th>
                            <th style="width: 10%;">Volunteer</th>
                            <th style="width: 12%;">Attendance</th>
                            <th style="width: 40%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_students > 0) {
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($res_students)) { ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><span class="student-name"><?= htmlspecialchars($row['full_name']); ?></span></td>
                                    <td><span class="matric-code"><?= htmlspecialchars($row['student_id'] ?? 'N/A'); ?></span>
                                    </td>
                                    <td>
                                        <!-- Volunteer Toggle Form -->
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="reg_id" value="<?= $row['registration_id']; ?>">
                                            <input type="hidden" name="toggle_volunteer" value="1">
                                            <input type="hidden" name="is_volunteer"
                                                value="<?= $row['is_volunteer'] ? 0 : 1; ?>">
                                            <label class="volunteer-toggle">
                                                <input type="checkbox" <?= $row['is_volunteer'] ? 'checked' : ''; ?>
                                                    onchange="this.form.submit();">
                                                Helper
                                            </label>
                                        </form>
                                    </td>
                                    <td>
                                        <span class="attendance-badge <?= $row['attendance_status']; ?>">
                                            <?= $row['attendance_status']; ?>
                                        </span>
                                        <?php if ($row['attendance_time']) { ?>
                                            <br><small
                                                style="font-size:0.6rem;color:#666;"><?= date('h:i A', strtotime($row['attendance_time'])); ?></small>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($row['attendance_status'] == 'PENDING') { ?>
                                                <!-- CREATE ATTENDANCE -->
                                                <a href="take_attendance.php?id=<?= $event_id ?>&action=PRESENT&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-present"
                                                   onclick="return confirm('Create attendance as ON TIME?')">
                                                    <i class="fa-solid fa-check"></i> On Time
                                                </a>
                                                <a href="take_attendance.php?id=<?= $event_id ?>&action=LATE&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-late"
                                                   onclick="return confirm('Create attendance as LATE?')">
                                                    <i class="fa-solid fa-clock"></i> Late
                                                </a>
                                                <a href="take_attendance.php?id=<?= $event_id ?>&action=ABSENT&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-absent"
                                                   onclick="return confirm('Create attendance as ABSENT?')">
                                                    <i class="fa-solid fa-xmark"></i> Absent
                                                </a>
                                            <?php } else { ?>
                                                <!-- UPDATE ATTENDANCE -->
                                                <a href="take_attendance.php?id=<?= $event_id ?>&action=PRESENT&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-present"
                                                   onclick="return confirm('Update attendance to ON TIME?')">
                                                    <i class="fa-solid fa-check"></i> Edit: On Time
                                                </a>
                                                <a href="take_attendance.php?id=<?= $event_id ?>&action=LATE&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-late"
                                                   onclick="return confirm('Update attendance to LATE?')">
                                                    <i class="fa-solid fa-clock"></i> Edit: Late
                                                </a>
                                                <a href="take_attendance.php?id=<?= $event_id ?>&action=ABSENT&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-absent"
                                                   onclick="return confirm('Update attendance to ABSENT?')">
                                                    <i class="fa-solid fa-xmark"></i> Edit: Absent
                                                </a>
                                                <!-- DELETE ATTENDANCE -->
                                                <a href="take_attendance.php?id=<?= $event_id ?>&delete=1&rid=<?= $row['registration_id'] ?>"
                                                   class="btn-attendance btn-absent"
                                                   onclick="return confirm('Delete this attendance? This will reset the student\\'s attendance to PENDING and remove points.')">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </a>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="fa-solid fa-user-slash"></i>
                                        No students have been confirmed for this event yet.
                                        <br><span>Students need to register and be confirmed by the committee.</span>
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <script>
        function toggleDropdown() {
            document.getElementById('profileDropdown').classList.toggle('show');
        }
        window.onclick = function (event) {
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

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeQRModal();
            }
        });
    </script>

</body>

</html>     