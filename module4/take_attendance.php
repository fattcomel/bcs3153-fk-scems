<?php
session_start();
include('../config.php');

// ==========================================
// ✅ ALLOW BOTH ADMIN AND COMMITTEE
// ==========================================
if (!isset($_SESSION['role']) || ($_SESSION['role'] != "Admin" && $_SESSION['role'] != "Committee")) {
    echo "<script>alert('Access denied! Only Admin and Committee can access.');</script>";
    exit();
}

$role = $_SESSION['role'];
$user_email = $_SESSION['username'];

// ==========================================
// INCLUDE CORRECT HEADER BASED ON ROLE
// ==========================================
if ($role == 'Admin') {
    include '../includes/header_admin.php';
} else {
    include '../includes/header_committee.php';
}

// ==========================================
// GET EVENT ID - Committee can only access their events
// ==========================================
if (isset($_GET['event_id'])) {
    $event_id = mysqli_real_escape_string($conn, $_GET['event_id']);
} else {
    $event_id = 1; // default testing event
}

// If Committee, verify they have access to this event
if ($role == 'Committee') {
    // Get committee's club_id
    $club_query = "SELECT club_id FROM committee WHERE email='$user_email'";
    $club_result = mysqli_query($conn, $club_query);
    $club_data = mysqli_fetch_assoc($club_result);
    $club_id = $club_data['club_id'] ?? 0;
    
    // Check if event belongs to this club
    $check_event_sql = "SELECT e.* FROM events e
                        JOIN users u ON e.created_by = u.id
                        JOIN committee c ON u.username = c.email
                        WHERE e.event_id = '$event_id' AND c.club_id = '$club_id'";
    $check_event_result = mysqli_query($conn, $check_event_sql);
    
    if (mysqli_num_rows($check_event_result) == 0) {
        echo "<script>alert('Access denied! You can only take attendance for your club\\'s events.');</script>";
        echo "<script>window.location.href='../module3/manage_events.php';</script>";
        exit();
    }
}

/* GET EVENT INFO */
$event_sql = "SELECT * FROM events WHERE event_id='$event_id'";
$event_result = mysqli_query($conn, $event_sql);
$event = mysqli_fetch_assoc($event_result);

// If event not found
if (!$event) {
    echo "<script>alert('Event not found!');</script>";
    $event = [
        'event_name' => 'Event Not Found',
        'event_date' => '-',
        'venue' => '-',
        'max_participants' => '-'
    ];
}

// Handle attendance save
if (isset($_POST['save_attendance'])) {
    $attendance_data = $_POST['attendance'];
    
    foreach ($attendance_data as $user_id => $data) {
        $status = mysqli_real_escape_string($conn, $data['status']);
        $remarks = mysqli_real_escape_string($conn, $data['remarks']);
        $checkin_time = date('H:i:s');
        
        // Calculate points based on status
        $points = 0;
        if ($status == 'PRESENT') {
            $points = 10;
        } elseif ($status == 'LATE') {
            $points = 5;
        } elseif ($status == 'ABSENT') {
            $points = -10;
        } elseif ($status == 'HELPER / VOLUNTEER') {
            $points = 5;
        }
        
        // Check if attendance already exists
        $check_sql = "SELECT attendance_id FROM attendance WHERE user_id='$user_id' AND event_id='$event_id'";
        $check_result = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing attendance
            $update_sql = "UPDATE attendance 
                          SET attendance_status='$status', 
                              remarks='$remarks', 
                              checkin_time='$checkin_time',
                              points_earned='$points'
                          WHERE user_id='$user_id' AND event_id='$event_id'";
            mysqli_query($conn, $update_sql);
        } else {
            // Insert new attendance
            $insert_sql = "INSERT INTO attendance 
                          (user_id, event_id, attendance_status, remarks, checkin_time, points_earned) 
                          VALUES 
                          ('$user_id', '$event_id', '$status', '$remarks', '$checkin_time', '$points')";
            mysqli_query($conn, $insert_sql);
        }
    }
    
    header("Location: take_attendance.php?event_id=$event_id&success=1");
    exit();
}

// Get existing attendance for this event
$existing_attendance = [];
$att_sql = "SELECT user_id, attendance_status, remarks FROM attendance WHERE event_id='$event_id'";
$att_result = mysqli_query($conn, $att_sql);
while ($row = mysqli_fetch_assoc($att_result)) {
    $existing_attendance[$row['user_id']] = $row;
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Attendance | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
        }

        /* --- 1. Top Header --- */
        .admin-header {
            height: 80px;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 1px solid #ddd;
            z-index: 1000;
        }

        .committee-header {
            height: 80px;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 1px solid #ddd;
            z-index: 1000;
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

        .admin-pill {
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

        .profile-container {
            position: relative;
        }

        .profile-trigger {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 5px 15px;
            background: white;
            border-radius: 50px;
            border: 1px solid #eee;
            font-weight: 700;
            font-size: 0.9rem;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 55px;
            right: 0;
            background: white;
            width: 220px;
            border-radius: 12px;
            border: 1px solid #ddd;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            padding: 8px 0;
            z-index: 9999;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 18px;
            color: black;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 700;
        }

        .dropdown-menu a:hover {
            background: #f3f4f6;
        }

        .dropdown-menu a:last-child {
            color: #dc2626;
        }

        /* --- 2. Side Navigation --- */
        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Sidebar styles */
        .sidebar {
            width: 320px;
            background: rgba(255, 255, 255, 0.8);
            border-right: 3px solid #000;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 40px 30px;
            font-weight: 900;
            font-size: 1.6rem;
            text-transform: uppercase;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 25px 30px;
            text-decoration: none;
            color: #000;
            font-weight: 900;
            font-size: 1.1rem;
            text-transform: uppercase;
            border-top: 3px solid #000;
            transition: 0.2s;
        }

        .nav-link i {
            width: 25px;
            text-align: center;
            font-size: 1.3rem;
        }

        .nav-link:hover {
            background: #f0f0f0;
        }

        .nav-link.active {
            background: #e5e7eb;
        }

        .logout-link {
            border-bottom: 3px solid #000;
        }

        .logout-link .nav-link {
            color: #dc2626;
        }

        .logout-link .nav-link:hover {
            background: #fee2e2;
        }

        /* --- 3. Main Content Area --- */
        .main-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 900;
            margin: 0;
            color: #000;
        }

        .breadcrumb {
            font-weight: 800;
            font-size: 0.85rem;
            color: #000;
            margin: 10px 0;
        }

        .title-separator {
            border: 0;
            border-top: 4px solid #000;
            margin-bottom: 25px;
            width: 100%;
        }

        .success-msg {
            background: #22c55e;
            color: white;
            padding: 15px 20px;
            margin-bottom: 20px;
            font-weight: 700;
            border: 2px solid #000;
        }

        /* --- 4. Event Info Box --- */
        .event-box {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            padding: 25px 30px;
            margin-bottom: 25px;
        }

        .event-box h3 {
            font-weight: 900;
            margin-bottom: 15px;
            font-size: 1.1rem;
            text-transform: uppercase;
        }

        .event-details {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .event-item span {
            display: block;
            color: #6b7280;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 5px;
        }

        .event-item {
            font-weight: 900;
            font-size: 1rem;
        }

        /* --- 5. Table --- */
        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            overflow: hidden;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: rgba(0, 0, 0, 0.05);
            padding: 15px 18px;
            text-align: left;
            border-bottom: 3px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.15);
            font-weight: 700;
        }

        tbody tr:hover {
            background: rgba(0, 0, 0, 0.03);
        }

        select,
        input[type="text"] {
            padding: 8px 12px;
            border: 2px solid #000;
            font-weight: 700;
            background: white;
            font-size: 0.85rem;
            width: 100%;
            max-width: 160px;
        }

        select:focus,
        input[type="text"]:focus {
            outline: none;
            border-color: #005596;
        }

        .status-present {
            color: #22c55e;
        }
        .status-late {
            color: #eab308;
        }
        .status-absent {
            color: #ef4444;
        }
        .status-helper {
            color: #3b82f6;
        }

        /* --- 6. Save Button --- */
        .save-area {
            margin-top: 25px;
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            align-items: center;
        }

        .btn-save {
            background: #000;
            color: white;
            padding: 14px 35px;
            border: none;
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            font-size: 1rem;
            transition: background 0.3s ease;
        }

        .btn-save:hover {
            background: #333;
        }

        .btn-back {
            background: white;
            color: #000;
            padding: 14px 35px;
            border: 2px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            font-size: 1rem;
            transition: background 0.3s ease;
        }

        .btn-back:hover {
            background: #f0f0f0;
        }

        .empty-row td {
            text-align: center;
            padding: 40px;
            color: #6b7280;
        }

        .empty-row i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
            color: #9ca3af;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }
            .main-content {
                padding: 20px;
            }
            .page-title {
                font-size: 1.8rem;
            }
            .event-details {
                grid-template-columns: repeat(2, 1fr);
            }
            .save-area {
                flex-direction: column;
                align-items: stretch;
            }
            th, td {
                padding: 10px;
                font-size: 11px;
            }
            select, input[type="text"] {
                max-width: 100%;
                font-size: 11px;
                padding: 5px 8px;
            }
        }
    </style>

</head>

<body>

    <!-- ========================================== -->
    <!-- HEADER IS ALREADY INCLUDED AT THE TOP -->
    <!-- ========================================== -->

    <div class="dashboard-container">

        <!-- ========================================= -->
        <!-- DYNAMIC SIDEBAR - BASED ON ROLE -->
        <!-- ========================================= -->
        <?php if ($role == 'Admin'): ?>
            <?php include '../includes/sidebar_admin.php'; ?>
        <?php else: ?>
            <?php include '../includes/sidebar_committee.php'; ?>
        <?php endif; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <h1 class="page-title">TAKE ATTENDANCE</h1>
            <p class="breadcrumb">DASHBOARD / ATTENDANCE / TAKE ATTENDANCE (<?php echo strtoupper($role); ?> PLATFORM)</p>
            <hr class="title-separator">

            <?php if ($success == '1'): ?>
                <div class="success-msg">
                    <i class="fa-solid fa-check-circle"></i> Attendance saved successfully!
                </div>
            <?php endif; ?>

            <!-- EVENT INFO -->
            <div class="event-box">
                <h3><i class="fa-solid fa-calendar-check"></i> Event Information</h3>
                <div class="event-details">
                    <div class="event-item">
                        <span>Event Name</span>
                        <?= htmlspecialchars($event['event_name'] ?? '-'); ?>
                    </div>
                    <div class="event-item">
                        <span>Date</span>
                        <?= htmlspecialchars($event['event_date'] ?? '-'); ?>
                    </div>
                    <div class="event-item">
                        <span>Venue</span>
                        <?= htmlspecialchars($event['venue'] ?? '-'); ?>
                    </div>
                    <div class="event-item">
                        <span>Registered</span>
                        <?= htmlspecialchars($event['max_participants'] ?? '-'); ?>
                    </div>
                </div>
            </div>

            <!-- ATTENDANCE TABLE -->
            <form method="POST">
                <div class="table-card">
                    <table>
                        <thead>
                            <tr>
                                <th>NO.</th>
                                <th>NAME</th>
                                <th>MATRIC ID</th>
                                <th>STATUS</th>
                                <th>REMARKS</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT * FROM users WHERE role IN ('Undergraduate', 'Postgraduate') ORDER BY full_name ASC";
                            $result = mysqli_query($conn, $sql);
                            
                            if (mysqli_num_rows($result) > 0) {
                                $number = 1;
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $user_id = $row['id'];
                                    $existing = $existing_attendance[$user_id] ?? null;
                                    $status = $existing['attendance_status'] ?? 'PRESENT';
                                    $remarks = $existing['remarks'] ?? '';
                            ?>
                                    <tr>
                                        <td><?= $number++; ?></td>
                                        <td><?= htmlspecialchars($row['full_name']); ?></td>
                                        <td><?= htmlspecialchars($row['student_id'] ?? 'N/A'); ?></td>
                                        <td>
                                            <select name="attendance[<?= $user_id ?>][status]" 
                                                    class="status-select"
                                                    data-user="<?= $user_id ?>">
                                                <option value="PRESENT" <?= $status == 'PRESENT' ? 'selected' : '' ?>>PRESENT</option>
                                                <option value="LATE" <?= $status == 'LATE' ? 'selected' : '' ?>>LATE</option>
                                                <option value="ABSENT" <?= $status == 'ABSENT' ? 'selected' : '' ?>>ABSENT</option>
                                                <option value="HELPER / VOLUNTEER" <?= $status == 'HELPER / VOLUNTEER' ? 'selected' : '' ?>>HELPER / VOLUNTEER</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   name="attendance[<?= $user_id ?>][remarks]" 
                                                   placeholder="Remarks (optional)"
                                                   value="<?= htmlspecialchars($remarks); ?>">
                                        </td>
                                    </tr>
                            <?php 
                                }
                            } else {
                                echo "<tr><td colspan='5' class='empty-row'>
                                        <i class='fa-solid fa-users'></i>
                                        No students found to take attendance.
                                      </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="save-area">
                    <a href="../module3/manage_events.php" class="btn-back">
                        <i class="fa-solid fa-arrow-left"></i> Back
                    </a>
                    <button type="submit" name="save_attendance" class="btn-save">
                        <i class="fa-solid fa-save"></i> Save Attendance
                    </button>
                </div>
            </form>

        </main>
    </div>

    <script>
        function toggleDropdown() {
            document.getElementById("profileDropdown").classList.toggle("show");
        }
        window.onclick = function(event) {
            if (!event.target.closest('.profile-container')) {
                var dropdowns = document.getElementsByClassName("dropdown-menu");
                for (var i = 0; i < dropdowns.length; i++) {
                    if (dropdowns[i].classList.contains('show')) {
                        dropdowns[i].classList.remove('show');
                    }
                }
            }
        }

        // Add color indicators for status selection
        document.querySelectorAll('.status-select').forEach(select => {
            select.addEventListener('change', function() {
                const value = this.value;
                const statusCell = this.closest('td');
                
                // Reset classes
                statusCell.className = '';
                
                // Add color based on status
                if (value === 'PRESENT') {
                    statusCell.classList.add('status-present');
                } else if (value === 'LATE') {
                    statusCell.classList.add('status-late');
                } else if (value === 'ABSENT') {
                    statusCell.classList.add('status-absent');
                } else if (value === 'HELPER / VOLUNTEER') {
                    statusCell.classList.add('status-helper');
                }
            });
            
            // Trigger initial color
            select.dispatchEvent(new Event('change'));
        });
    </script>

</body>
</html>