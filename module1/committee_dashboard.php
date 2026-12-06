<?php
// committee_dashboard.php
session_start();
include("../config.php");

// ==========================================
// ACCESS CONTROL - Committee only (case-insensitive)
// ==========================================
if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'committee'
) {
    header("Location: ../module1/login.php?error=Access denied");
    exit();
}

$committee_id = intval($_SESSION['user_id'] ?? 0);$committee_name = $_SESSION['name'] ?? ($_SESSION['full_name'] ?? 'Committee Member');

// ==========================================
// GET COMMITTEE'S CLUB (Safe lookup across club_members / clubs)
// ==========================================
$club_id = 0;
$club_name = "No Club Assigned";
$position = "Committee Member";

$check_cm_table = mysqli_query($conn, "SHOW TABLES LIKE 'club_members'");
if ($check_cm_table && mysqli_num_rows($check_cm_table) > 0) {$club_query = "
        SELECT c.club_id, c.club_name, cm.role_in_club
        FROM clubs c
        JOIN club_members cm ON c.club_id = cm.club_id
        WHERE cm.user_id = $committee_id
        LIMIT 1
    ";
    $club_result = mysqli_query($conn,$club_query);
    if ($club_result && ($club_data = mysqli_fetch_assoc($club_result))) {
        $club_id =$club_data['club_id'];
        $club_name =$club_data['club_name'];
        $position =$club_data['role_in_club'] ?? 'Committee Member';
    }
}

// ==========================================
// DASHBOARD STATS (Aligned with fk_scems events & attendance tables)
// ==========================================
$today = date('Y-m-d');
$club_filter = ($club_id > 0) ? "WHERE club_id = $club_id" : "";
$club_and_filter = ($club_id > 0) ? "AND club_id = $club_id" : "";

// UPCOMING EVENTS
$upcoming_events_query = "SELECT COUNT(*) AS total 
                          FROM events 
                          WHERE DATE(event_date) >= '$today'$club_and_filter";
$upcoming_events_result = mysqli_query($conn, $upcoming_events_query);$upcoming_events = ($upcoming_events_result) ? (mysqli_fetch_assoc($upcoming_events_result)['total'] ?? 0) : 0;

// PAST / COMPLETED EVENTS
$past_events_query = "SELECT COUNT(*) AS total 
                      FROM events 
                      WHERE DATE(event_date) < '$today'$club_and_filter";
$past_events_result = mysqli_query($conn, $past_events_query);$past_events = ($past_events_result) ? (mysqli_fetch_assoc($past_events_result)['total'] ?? 0) : 0;

// TOTAL PARTICIPANTS (Recorded in attendance)
$total_participants_query = ($club_id > 0)
    ? "SELECT COUNT(DISTINCT a.user_id) AS total 
       FROM attendance a
       JOIN events e ON a.event_id = e.event_id
       WHERE e.club_id = $club_id"
    : "SELECT COUNT(DISTINCT user_id) AS total FROM attendance";
$total_participants_result = mysqli_query($conn, $total_participants_query);$total_participants = ($total_participants_result) ? (mysqli_fetch_assoc($total_participants_result)['total'] ?? 0) : 0;

// TOTAL EVENTS ORGANIZED
$total_events_query = "SELECT COUNT(*) AS total FROM events $club_filter";
$total_events_result = mysqli_query($conn, $total_events_query);$total_events = ($total_events_result) ? (mysqli_fetch_assoc($total_events_result)['total'] ?? 0) : 0;

// ==========================================
// RECENT EVENTS (Last 5)
// ==========================================
$recent_events_query = "SELECT * 
                        FROM events 
                        $club_filter
                        ORDER BY event_date DESC 
                        LIMIT 5";
$recent_events_result = mysqli_query($conn,$recent_events_query);

// ==========================================
// UPCOMING EVENTS LIST (Next 5)
// ==========================================
$upcoming_list_query = "SELECT * 
                        FROM events 
                        WHERE DATE(event_date) >= '$today'$club_and_filter
                        ORDER BY event_date ASC 
                        LIMIT 5";
$upcoming_list_result = mysqli_query($conn,$upcoming_list_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Dashboard | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* --- Root Variables for Branding --- */
        :root {
            --primary-blue: #005596;
            --white: #ffffff;
            --black: #000000;
            --sidebar-width: 240px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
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

        .profile-container {
            position: relative;
        }

        .profile-trigger,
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
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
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

        /* --- 2. Side Navigation --- */
        .dashboard-wrapper {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* --- 3. Main Content Area --- */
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

        /* --- 4. Club Assigned Card --- */
        .club-assigned {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 15px 25px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .club-assigned i {
            font-size: 1.2rem;
        }

        .club-assigned strong {
            font-weight: 900;
        }

        .position-tag {
            background: var(--black);
            color: white;
            padding: 4px 16px;
            font-weight: 900;
            font-size: 0.8rem;
            text-transform: uppercase;
        }

        /* --- 5. Stats Grid --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            background: rgba(255, 255, 255, 0.8);
        }

        .stat-card .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .stat-card .stat-header h4 {
            font-size: 0.8rem;
            font-weight: 900;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }

        .stat-card .stat-header .stat-icon {
            font-size: 2rem;
            opacity: 0.6;
        }

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--black);
        }

        .stat-card .stat-footer {
            margin-top: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            color: #666;
        }

        /* --- 6. Table Card --- */
        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            margin-bottom: 30px;
        }

        .table-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid var(--black);
        }

        .table-card .card-header h3 {
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--black);
        }

        .table-card .card-header h3 i {
            margin-right: 8px;
        }

        .table-card .card-header .see-all {
            font-size: 0.8rem;
            font-weight: 900;
            color: var(--black);
            text-decoration: none;
            text-transform: uppercase;
            padding: 6px 14px;
            border: 2px solid var(--black);
            transition: all 0.2s ease;
        }

        .table-card .card-header .see-all:hover {
            background: var(--black);
            color: white;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 12px 16px;
            font-size: 0.75rem;
            font-weight: 900;
            text-transform: uppercase;
            color: #666;
            border-bottom: 3px solid var(--black);
        }

        td {
            padding: 12px 16px;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--black);
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
        }

        tr:hover td {
            background: rgba(0, 0, 0, 0.02);
        }

        /* --- 7. Status Badges --- */
        .status-badge {
            padding: 4px 14px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-COMPLETED { background: #dbeafe; border-color: #1a73e8; color: #1a56db; }
        .status-UPCOMING { background: #dcfce7; border-color: #22c55e; color: #166534; }

        /* --- 8. Action Buttons --- */
        .btn-action {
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
        }

        .btn-action:hover {
            background: var(--black);
            color: white;
        }

        .btn-view {
            border-color: #1a73e8;
            color: #1a73e8;
        }

        .btn-view:hover {
            background: #1a73e8;
            color: white;
        }

        /* --- 9. Empty State --- */
        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: #666;
            font-weight: 700;
        }

        .empty-state i {
            font-size: 2rem;
            display: block;
            margin-bottom: 10px;
            color: #999;
        }

        /* --- 10. Responsive --- */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            .table-card {
                padding: 15px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .admin-header {
                padding: 0 20px;
            }
            .page-title {
                font-size: 2rem;
            }
            .club-assigned {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .main-content {
                padding: 15px;
            }
            .admin-header {
                padding: 0 15px;
            }
            .profile-trigger .admin-label {
                display: none;
            }
        }
    </style>
</head>
<body>

    <!-- ==========================================
         HEADER
    ========================================== -->
    <?php
    if (file_exists('../includes/header_committee.php')) {
        include '../includes/header_committee.php';
    } else {
    ?>
        <header class="admin-header">
            <div class="header-left">
                <span class="system-name">FK SCEMS</span>
            </div>
            <div class="header-right">
                <div class="admin-pill">
                    <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                    <span><?= htmlspecialchars($committee_name); ?></span>
                </div>
            </div>
        </header>
    <?php } ?>

    <!-- ==========================================
         DASHBOARD WRAPPER
    ========================================== -->
    <div class="dashboard-wrapper">

        <!-- ==========================================
             SIDEBAR
        ========================================== -->
        <?php
        if (file_exists('../includes/sidebar_committee.php')) {
            include '../includes/sidebar_committee.php';
        }
        ?>

        <!-- ==========================================
             MAIN CONTENT
        ========================================== -->
        <main class="main-content">

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fa-solid fa-gauge-high"></i> COMMITTEE DASHBOARD</h1>
                    <p class="breadcrumb">DASHBOARD / OVERVIEW</p>
                </div>
                <div class="last-updated">
                    <i class="fa-regular fa-clock"></i> Last updated: <?= date('d/m/Y h:i A'); ?>
                </div>
            </div>
            <hr class="title-separator">

            <!-- Club Assigned -->
            <div class="club-assigned">
                <i class="fa-regular fa-building"></i>
                <span>Managing Club: <strong><?= htmlspecialchars($club_name); ?></strong></span>
                <?php if ($club_id > 0): ?>
                    <span class="position-tag">
                        <i class="fa-regular fa-user"></i> <?= htmlspecialchars($position); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- ==========================================
                 STATS ROW - 4 CARDS
            ========================================== -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <h4><i class="fa-regular fa-calendar-check"></i> Upcoming Events</h4>
                        <span class="stat-icon">📅</span>
                    </div>
                    <div class="stat-number"><?= $upcoming_events; ?></div>
                    <div class="stat-footer">Scheduled events</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h4><i class="fa-regular fa-clock"></i> Past Events</h4>
                        <span class="stat-icon">✅</span>
                    </div>
                    <div class="stat-number"><?= $past_events; ?></div>
                    <div class="stat-footer">Completed events</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h4><i class="fa-regular fa-users"></i> Total Participants</h4>
                        <span class="stat-icon">👥</span>
                    </div>
                    <div class="stat-number"><?= $total_participants; ?></div>
                    <div class="stat-footer">Recorded attendance</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <h4><i class="fa-regular fa-calendar-plus"></i> Total Events</h4>
                        <span class="stat-icon">📊</span>
                    </div>
                    <div class="stat-number"><?= $total_events; ?></div>
                    <div class="stat-footer">Total events organized</div>
                </div>
            </div>

            <!-- Recent Events Table -->
            <div class="table-card">
                <div class="card-header">
                    <h3><i class="fa-regular fa-clock-rotate-left"></i> Recent Events</h3>
                    <a href="../module3/manage_events.php" class="see-all">See All →</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recent_events_result && mysqli_num_rows($recent_events_result) > 0): ?>
                            <?php while ($event = mysqli_fetch_assoc($recent_events_result)): ?>
                                <?php
                                $evDate = date('Y-m-d', strtotime($event['event_date']));$evStatus = ($evDate >=$today) ? 'UPCOMING' : 'COMPLETED';
                                ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($event['title'] ?? 'Untitled Event'); ?></strong></td>
                                    <td><?= date('d/m/Y h:i A', strtotime($event['event_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $evStatus; ?>">
                                            <?= $evStatus; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="../module4/take_attendance.php?event_id=<?= $event['event_id']; ?>" class="btn-action btn-view">
                                            <i class="fa-regular fa-eye"></i> Attendance
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        <i class="fa-regular fa-calendar-xmark"></i>
                                        No events found
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Upcoming Events Table -->
            <div class="table-card">
                <div class="card-header">
                    <h3><i class="fa-regular fa-calendar-check"></i> Upcoming Events</h3>
                    <a href="../module3/manage_events.php" class="see-all">See All →</a>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($upcoming_list_result && mysqli_num_rows($upcoming_list_result) > 0): ?>
                            <?php while ($event = mysqli_fetch_assoc($upcoming_list_result)): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($event['title'] ?? 'Untitled Event'); ?></strong></td>
                                    <td><?= date('d/m/Y h:i A', strtotime($event['event_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-UPCOMING">
                                            UPCOMING
                                        </span>
                                    </td>
                                    <td>
                                        <a href="../module4/take_attendance.php?event_id=<?= $event['event_id']; ?>" class="btn-action btn-view">
                                            <i class="fa-regular fa-eye"></i> Attendance
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4">
                                    <div class="empty-state">
                                        <i class="fa-regular fa-calendar-check"></i>
                                        No upcoming events
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>