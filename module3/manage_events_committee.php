<?php
// manage_events_committee.php
session_start();
include('../config.php');

// Committee only (case-insensitive)
if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'committee'
) {
    header('Location: ../module1/login.php?error=Access denied');
    exit();
}

// Resolve current user ID safely
$current_user_id = intval($_SESSION['user_id'] ?? 0);
if ($current_user_id <= 0 && !empty($_SESSION['email'])) {
    $email = mysqli_real_escape_string($conn, $_SESSION['email']);
    $user_query = "SELECT user_id, name FROM users WHERE email = '$email' LIMIT 1";
    $user_result = mysqli_query($conn, $user_query);
    if ($user_result && ($user_data = mysqli_fetch_assoc($user_result))) {
        $current_user_id = intval($user_data['user_id']);
        $_SESSION['user_id'] = $current_user_id;
        $_SESSION['name'] = $user_data['name'];
    }
}

if ($current_user_id <= 0) {
    header('Location: ../module1/login.php');
    exit();
}

// Get committee's club safely (from club_members + clubs if available)
$club_id = 0;
$club_name = 'My Club';

$check_cm = mysqli_query($conn, "SHOW TABLES LIKE 'club_members'");
if ($check_cm && mysqli_num_rows($check_cm) > 0) {
    $club_query = "SELECT c.club_id, c.club_name 
                   FROM clubs c 
                   JOIN club_members cm ON c.club_id = cm.club_id 
                   WHERE cm.user_id = $current_user_id 
                   LIMIT 1";
    $club_result = mysqli_query($conn, $club_query);
    if ($club_result && ($club_data = mysqli_fetch_assoc($club_result))) {
        $club_id = intval($club_data['club_id']);
        $club_name = $club_data['club_name'];
    }
}

// Get events for this committee's club (or all events if no club_id mapped yet)
if ($club_id > 0) {
    $query = "SELECT * FROM events WHERE club_id = $club_id ORDER BY event_date DESC";
} else {
    $query = "SELECT * FROM events ORDER BY event_date DESC";
}

$result = mysqli_query($conn, $query);
$total_entries = ($result) ? mysqli_num_rows($result) : 0;
$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Event Management | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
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
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(rgba(255,255,255,0.3), rgba(255,255,255,0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
        }

        .admin-header,
        .committee-header {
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
        .header-right { display: flex; align-items: center; gap: 25px; }
        .icon-btn { font-size: 1.4rem; color: #333; cursor: pointer; }
        .profile-container { position: relative; }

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

        .admin-label { font-weight: 900; }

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

        .dashboard-wrapper { display: flex; flex: 1; overflow: hidden; }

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

        .page-title i { margin-right: 10px; }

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

        .club-info {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 15px 25px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .club-info i { font-size: 1.2rem; }
        .club-info strong { font-weight: 900; }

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

        .btn-add {
            padding: 12px 24px;
            background: var(--black);
            color: white;
            border: none;
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-transform: uppercase;
            transition: background 0.3s ease;
            font-size: 0.85rem;
        }

        .btn-add:hover { background: #333; }

        .table-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            overflow: hidden;
        }

        table { width: 100%; border-collapse: collapse; }

        thead th {
            background: rgba(0,0,0,0.05);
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
            border-bottom: 2px solid rgba(0,0,0,0.1);
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--black);
        }

        tbody tr:hover td { background: rgba(0,0,0,0.02); }

        .status-badge {
            padding: 6px 16px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
            min-width: 100px;
            text-align: center;
        }

        .status-UPCOMING { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .status-COMPLETED { background: #dbeafe; border-color: #1a73e8; color: #1a56db; }

        .action-icons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-icon {
            padding: 6px 12px;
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

        .action-icon:hover { background: var(--black); color: white; }
        .action-icon.edit { border-color: #005596; color: #005596; }
        .action-icon.edit:hover { background: #005596; color: white; }
        .action-icon.attendance { border-color: #22c55e; color: #22c55e; }
        .action-icon.attendance:hover { background: #22c55e; color: white; }
        .action-icon.delete { border-color: #dc2626; color: #dc2626; }
        .action-icon.delete:hover { background: #dc2626; color: white; }

        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #666;
            font-weight: 700;
        }

        .empty-state i { font-size: 3rem; display: block; margin-bottom: 15px; color: #999; }

        .footer-info {
            margin-top: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #666;
            padding: 12px 0;
        }

        .event-link {
            text-decoration: none;
            color: #005596;
            font-weight: bold;
        }

        .event-link:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .main-content { padding: 20px; }
            .page-title { font-size: 2rem; }
            .action-bar { flex-direction: column; align-items: stretch; }
            .admin-header, .committee-header { padding: 0 20px; }
            th, td { padding: 12px 15px; font-size: 0.8rem; }
            .action-icons { flex-direction: column; }
            .club-info { flex-direction: column; align-items: flex-start; }
        }

        @media (max-width: 480px) {
            .main-content { padding: 15px; }
            .admin-header, .committee-header { padding: 0 15px; }
            .profile-trigger .admin-label { display: none; }
            th, td { padding: 10px 12px; font-size: 0.7rem; }
            .status-badge { font-size: 0.6rem; padding: 4px 10px; min-width: 70px; }
        }
    </style>
</head>
<body>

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
                    <span><?= htmlspecialchars($_SESSION['name'] ?? 'Committee'); ?></span>
                </div>
            </div>
        </header>
    <?php } ?>

    <div class="dashboard-wrapper">
        <?php
        if (file_exists('../includes/sidebar_committee.php')) {
            include '../includes/sidebar_committee.php';
        }
        ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fa-solid fa-calendar-plus"></i> EVENT MANAGEMENT</h1>
                    <p class="breadcrumb">EVENT / EVENT MANAGEMENT / MY EVENTS</p>
                </div>
                <div class="last-updated">
                    <i class="fa-regular fa-clock"></i> Last updated: <?= date('d/m/Y h:i A'); ?>
                </div>
            </div>
            <hr class="title-separator">

            <div class="club-info">
                <i class="fa-solid fa-building"></i>
                <span>Club: <strong><?= htmlspecialchars($club_name); ?></strong></span>
            </div>

            <div class="action-bar">
                <h3><i class="fa-regular fa-list"></i> Event List & Status</h3>
                <a href="event_creation.php" class="btn-add">
                    <i class="fa-solid fa-plus"></i> Add New Event
                </a>
            </div>

            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 8%;">No</th>
                            <th style="width: 37%;">Event Name</th>
                            <th style="width: 20%;">Date</th>
                            <th style="width: 15%;">Status</th>
                            <th style="width: 20%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_entries > 0) {
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($result)) {
                                $evDate = date('Y-m-d', strtotime($row['event_date']));
                                $evStatus = ($evDate >= $today) ? 'UPCOMING' : 'COMPLETED';
                        ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <a href="event_details.php?id=<?= $row['event_id']; ?>" class="event-link">
                                            <strong><?= htmlspecialchars($row['title'] ?? 'Untitled Event'); ?></strong>
                                        </a>
                                    </td>
                                    <td><?= date('d/m/Y h:i A', strtotime($row['event_date'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $evStatus; ?>">
                                            <?= $evStatus; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-icons">
                                            <a href="event_edit.php?id=<?= $row['event_id']; ?>" class="action-icon edit" title="Edit Event">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </a>
                                            <a href="../module4/take_attendance.php?event_id=<?= $row['event_id']; ?>" class="action-icon attendance" title="Take Attendance">
                                                <i class="fa-solid fa-clipboard-check"></i> Attendance
                                            </a>
                                            <a href="event_delete.php?id=<?= $row['event_id']; ?>" class="action-icon delete" title="Delete Event"
                                               onclick="return confirm('Are you sure you want to permanently delete this event?')">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <i class="fa-solid fa-calendar-xmark"></i>
                                        No events found. Click "Add New Event" to get started.
                                    </div>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="footer-info">
                <i class="fa-solid fa-list"></i> Showing <?= $total_entries > 0 ? '1 to ' . $total_entries : '0'; ?> of <?= $total_entries; ?> entries
            </div>
        </main>
    </div>

    <script>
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
    </script>

</body>
</html>