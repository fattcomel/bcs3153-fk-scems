<?php
session_start();

// ✅ CORRECT: config.php is in the root folder
include('../config.php');

// Admin AND Committee allowed
if (
    !isset($_SESSION['role']) ||
    !in_array(strtolower($_SESSION['role']), ['admin', 'committee'])
) {
    echo "<script>alert('Access denied! Only Admin and Committee can access.');</script>";
    exit();
}

$role = strtolower($_SESSION['role']);

// ==========================================
// SUMMARY QUERIES (Verified against fk_scems)
// ==========================================
$total_events_query = "SELECT COUNT(*) AS total_events FROM events";
$total_events_result = mysqli_query($conn, $total_events_query);
$total_events = $total_events_result ? mysqli_fetch_assoc($total_events_result) : ['total_events' => 0];

$total_participation_query = "SELECT COUNT(*) AS total_participation FROM attendance";
$total_participation_result = mysqli_query($conn, $total_participation_query);
$total_participation = $total_participation_result ? mysqli_fetch_assoc($total_participation_result) : ['total_participation' => 0];

$active_student_query = "SELECT users.name AS full_name,
                                SUM(attendance.points_earned) AS total_points
                         FROM attendance
                         INNER JOIN users ON attendance.user_id = users.user_id
                         GROUP BY attendance.user_id, users.name
                         ORDER BY total_points DESC
                         LIMIT 1";
$active_student_result = mysqli_query($conn, $active_student_query);
$active_student = $active_student_result ? mysqli_fetch_assoc($active_student_result) : null;

// Get total students
$total_students_query = "SELECT COUNT(*) AS total FROM users WHERE LOWER(role) = 'student'";
$total_students_result = mysqli_query($conn, $total_students_query);
$total_students = $total_students_result ? mysqli_fetch_assoc($total_students_result)['total'] : 0;

// Get total active clubs
$total_clubs_query = "SELECT COUNT(*) AS total FROM clubs WHERE LOWER(status) = 'active'";
$total_clubs_result = mysqli_query($conn, $total_clubs_query);
$total_clubs = $total_clubs_result ? mysqli_fetch_assoc($total_clubs_result)['total'] : 0;

// Get upcoming events count
$upcoming_query = "SELECT COUNT(*) AS total FROM events WHERE event_date >= CURDATE()";
$upcoming_result = mysqli_query($conn, $upcoming_query);
$upcoming_events = $upcoming_result ? mysqli_fetch_assoc($upcoming_result)['total'] : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Reports & Statistics | FK SCEMS</title>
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
        .admin-header,
        .committee-header {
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

        /* --- 2. Side Navigation --- */
        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Aligned with sidebar_admin.php (240px width) */
        .sidebar {
            width: 240px;
            background: rgba(255, 255, 255, 0.85);
            border-right: 2px solid #000;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .sidebar-brand {
            padding: 25px 22px;
            font-weight: 900;
            font-size: 1.3rem;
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
            gap: 15px;
            padding: 18px 22px;
            text-decoration: none;
            color: #000;
            font-weight: 900;
            font-size: 0.9rem;
            text-transform: uppercase;
            border-top: 2px solid #000;
            transition: 0.2s;
        }

        .nav-link i {
            width: 22px;
            text-align: center;
            font-size: 1rem;
        }

        .nav-link:hover {
            background: #f0f0f0;
        }

        .nav-link.active {
            background: #e5e7eb;
        }

        .last-item,
        .logout-link {
            border-bottom: 2px solid #000;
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

        /* --- 4. Summary Cards --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 2px solid #000;
            padding: 25px;
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
        }

        .stat-card .icon {
            font-size: 2rem;
            margin-bottom: 10px;
            color: #000;
        }

        .stat-card .label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 8px;
        }

        .stat-card .value {
            font-size: 2.5rem;
            font-weight: 900;
            color: #000;
        }

        .stat-card .sub {
            font-size: 0.8rem;
            font-weight: 700;
            color: #6b7280;
            margin-top: 5px;
        }

        /* --- 5. Section Titles --- */
        .section-title {
            font-size: 1.3rem;
            font-weight: 900;
            margin: 30px 0 15px 0;
            color: #000;
            padding-bottom: 10px;
            border-bottom: 3px solid #000;
        }

        .section-title i {
            margin-right: 10px;
        }

        /* --- 6. Tables --- */
        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            overflow: hidden;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: rgba(0, 0, 0, 0.05);
            padding: 14px 16px;
            text-align: center;
            border-bottom: 3px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.7rem;
        }

        thead th.text-left {
            text-align: left;
        }

        tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.12);
            font-weight: 700;
            text-align: center;
        }

        tbody tr:hover {
            background: rgba(0, 0, 0, 0.03);
        }

        .text-left {
            text-align: left;
        }

        .empty-row td {
            text-align: center;
            padding: 30px;
            color: #6b7280;
        }

        .empty-row i {
            font-size: 2rem;
            display: block;
            margin-bottom: 10px;
            color: #9ca3af;
        }

        .status-present {
            color: #22c55e;
            font-weight: 900;
        }

        .status-late {
            color: #eab308;
            font-weight: 900;
        }

        .status-absent {
            color: #ef4444;
            font-weight: 900;
        }

        .status-volunteer {
            color: #3b82f6;
            font-weight: 900;
        }

        /* --- 7. Responsive --- */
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

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .stats-grid .stat-card:last-child {
                grid-column: span 2;
            }

            th,
            td {
                padding: 8px 10px;
                font-size: 11px;
            }
        }
    </style>

</head>

<body>

    <!-- ========================================== -->
    <!-- HEADER BASED ON ROLE (WITH FALLBACK)       -->
    <!-- ========================================== -->
    <?php
    $header_file = ($role === 'admin') ? '../includes/header_admin.php' : '../includes/header_committee.php';
    if (file_exists($header_file)) {
        include $header_file;
    } else {
    ?>
        <header class="admin-header">
            <div class="header-left">
                <span class="system-name">FK SCEMS</span>
            </div>
            <div class="header-right">
                <div class="admin-pill">
                    <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                    <span><?= htmlspecialchars($_SESSION['name'] ?? strtoupper($role)); ?></span>
                </div>
            </div>
        </header>
    <?php } ?>

    <div class="dashboard-container">

        <!-- ========================================= -->
        <!-- SIDEBAR BASED ON ROLE (WITH FALLBACK)     -->
        <!-- ========================================= -->
        <?php
        $sidebar_file = ($role === 'admin') ? '../includes/sidebar_admin.php' : '../includes/sidebar_committee.php';
        if (file_exists($sidebar_file)) {
            include $sidebar_file;
        } else {
            include '../includes/sidebar_admin.php';
        }
        ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <h1 class="page-title">EVENT REPORTS & STATISTICS</h1>
            <p class="breadcrumb">DASHBOARD / REPORTS & STATISTICS</p>
            <hr class="title-separator">

            <!-- SUMMARY CARDS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon"><i class="fa-solid fa-calendar-check"></i></div>
                    <div class="label">Total Events Conducted</div>
                    <div class="value"><?php echo $total_events['total_events']; ?></div>
                    <div class="sub"><?php echo $upcoming_events; ?> upcoming events</div>
                </div>

                <div class="stat-card">
                    <div class="icon"><i class="fa-solid fa-users"></i></div>
                    <div class="label">Total Student Participation</div>
                    <div class="value"><?php echo $total_participation['total_participation']; ?></div>
                    <div class="sub"><?php echo $total_students; ?> registered students</div>
                </div>

                <div class="stat-card">
                    <div class="icon"><i class="fa-solid fa-trophy"></i></div>
                    <div class="label">Most Active Student</div>
                    <div class="value" style="font-size:1.5rem;">
                        <?php
                        if ($active_student) {
                            echo htmlspecialchars($active_student['full_name']);
                            echo '<div class="sub" style="font-size:0.8rem;">' . $active_student['total_points'] . ' points</div>';
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon"><i class="fa-solid fa-building"></i></div>
                    <div class="label">Total Active Clubs</div>
                    <div class="value"><?php echo $total_clubs; ?></div>
                    <div class="sub">Student organizations</div>
                </div>
            </div>

            <!-- PARTICIPANTS PER EVENT -->
            <div class="section-title">
                <i class="fa-solid fa-user-group"></i> Number of Participants Per Event
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th class="text-left">Event Name</th>
                            <th>Event Date</th>
                            <th>Participants</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $participant_query = "SELECT events.title AS event_name,
                                                     events.event_date,
                                                     COUNT(attendance.attendance_id) AS total_participants
                                              FROM events
                                              LEFT JOIN attendance ON events.event_id = attendance.event_id
                                              GROUP BY events.event_id, events.title, events.event_date
                                              ORDER BY total_participants DESC";
                        $participant_result = mysqli_query($conn, $participant_query);

                        if ($participant_result && mysqli_num_rows($participant_result) > 0) {
                            while ($row = mysqli_fetch_assoc($participant_result)) {
                                ?>
                                <tr>
                                    <td class="text-left"><?php echo htmlspecialchars($row['event_name']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['event_date'])); ?></td>
                                    <td><strong><?php echo $row['total_participants']; ?></strong></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr class='empty-row'><td colspan='3'>
                                    <i class='fa-solid fa-calendar-xmark'></i>
                                    No events found.
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- ATTENDANCE RATE -->
            <div class="section-title">
                <i class="fa-solid fa-clipboard-check"></i> Attendance Rate Per Event
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th class="text-left">Event Name</th>
                            <th>Present</th>
                            <th>Late</th>
                            <th>Absent</th>
                            <th>Volunteer / Helper</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $attendance_query = "SELECT events.title AS event_name,
                                                    SUM(CASE WHEN attendance.attendance_status='PRESENT' THEN 1 ELSE 0 END) AS present_count,
                                                    SUM(CASE WHEN attendance.attendance_status='LATE' THEN 1 ELSE 0 END) AS late_count,
                                                    SUM(CASE WHEN attendance.attendance_status='ABSENT' THEN 1 ELSE 0 END) AS absent_count,
                                                    SUM(CASE WHEN attendance.attendance_status='HELPER / VOLUNTEER' THEN 1 ELSE 0 END) AS volunteer_count
                                             FROM events
                                             LEFT JOIN attendance ON events.event_id = attendance.event_id
                                             GROUP BY events.event_id, events.title";
                        $attendance_result = mysqli_query($conn, $attendance_query);

                        if ($attendance_result && mysqli_num_rows($attendance_result) > 0) {
                            while ($row = mysqli_fetch_assoc($attendance_result)) {
                                ?>
                                <tr>
                                    <td class="text-left"><?php echo htmlspecialchars($row['event_name']); ?></td>
                                    <td class="status-present"><?php echo $row['present_count']; ?></td>
                                    <td class="status-late"><?php echo $row['late_count']; ?></td>
                                    <td class="status-absent"><?php echo $row['absent_count']; ?></td>
                                    <td class="status-volunteer"><?php echo $row['volunteer_count']; ?></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr class='empty-row'><td colspan='5'>
                                    <i class='fa-solid fa-calendar-xmark'></i>
                                    No attendance records found.
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- POINTS ACCUMULATED -->
            <div class="section-title">
                <i class="fa-solid fa-star"></i> Points Accumulated By Students
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th class="text-left">Student Name</th>
                            <th>Email</th>
                            <th>Total Points</th>
                            <th>Recognition</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $points_query = "
                            SELECT 
                                users.user_id,
                                users.email,
                                users.name AS full_name,
                                COALESCE(SUM(attendance.points_earned), 0) AS total_points
                            FROM users
                            LEFT JOIN attendance
                                ON users.user_id = attendance.user_id
                            WHERE LOWER(users.role) = 'student'
                            GROUP BY users.user_id, users.email, users.name
                            ORDER BY total_points DESC
                        ";
                        $points_result = mysqli_query($conn, $points_query);

                        if ($points_result && mysqli_num_rows($points_result) > 0) {
                            $rank = 1;
                            while ($row = mysqli_fetch_assoc($points_result)) {
                                $points = $row['total_points'] ?? 0;

                                if ($points < 20) {
                                    $recognition = "⚠️ Warning";
                                    $color = "#ef4444";
                                } else if ($points >= 20 && $points <= 49) {
                                    $recognition = "📜 Certificate";
                                    $color = "#eab308";
                                } else if ($points >= 50 && $points <= 79) {
                                    $recognition = "🏅 Active Award";
                                    $color = "#22c55e";
                                } else {
                                    $recognition = "⭐ Outstanding";
                                    $color = "#005596";
                                }
                                ?>
                                <tr>
                                    <td><strong>#<?php echo $rank++; ?></strong></td>
                                    <td class="text-left"><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                                    <td><strong><?php echo $points; ?></strong></td>
                                    <td style="color:<?php echo $color; ?>; font-weight:900;"><?php echo $recognition; ?></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr class='empty-row'><td colspan='5'>
                                    <i class='fa-solid fa-users'></i>
                                    No students found.
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

</body>

</html>