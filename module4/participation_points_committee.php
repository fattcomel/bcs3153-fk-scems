<?php
// module4/participation_points_committee.php
session_start();

include('../config.php');

// COMMITTEE ONLY (case-insensitive)
if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'committee'
) {
    header('Location: ../module1/login.php?error=Access denied');
    exit();
}

$user_id = intval($_SESSION['user_id'] ?? 0);

// ===============================
// RESOLVE COMMITTEE'S CLUB (IF ASSIGNED)
// ===============================
$club_id = 0;
$check_cm = mysqli_query($conn, "SHOW TABLES LIKE 'club_members'");
if ($check_cm && mysqli_num_rows($check_cm) > 0 &&$user_id > 0) {
    $club_res = mysqli_query($conn, "SELECT club_id FROM club_members WHERE user_id = $user_id LIMIT 1");
    if ($club_res && ($club_row = mysqli_fetch_assoc($club_res))) {
        $club_id = intval($club_row['club_id']);
    }
}

$event_where = ($club_id > 0) ? "WHERE e.club_id = $club_id" : "";
$event_and = ($club_id > 0) ? "AND e.club_id = $club_id" : "";

// ===============================
// GET STUDENT PARTICIPATION POINTS
// ===============================
$check_pp = mysqli_query($conn, "SHOW TABLES LIKE 'participation_points'");
$has_pp_table = ($check_pp && mysqli_num_rows($check_pp) > 0);

// Detect status column in attendance table dynamically
$att_cols = [];
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM attendance");
if ($col_res) {
    while ($c = mysqli_fetch_assoc($col_res)) {
        $att_cols[] = strtolower($c['Field']);
    }
}

$has_status_col = in_array('status',$att_cols);
$has_att_status_col = in_array('attendance_status',$att_cols);

if ($has_status_col) {$point_expr = "CASE
        WHEN UPPER(a.status) = 'PRESENT' THEN 10
        WHEN UPPER(a.status) = 'LATE' THEN 5
        WHEN UPPER(a.status) = 'ABSENT' THEN -10
        ELSE 10
    END";
} elseif ($has_att_status_col) {$point_expr = "CASE
        WHEN UPPER(a.attendance_status) = 'PRESENT' THEN 10
        WHEN UPPER(a.attendance_status) = 'LATE' THEN 5
        WHEN UPPER(a.attendance_status) = 'ABSENT' THEN -10
        ELSE 10
    END";
} else {
    // Each row in attendance represents a valid check-in (10 pts)
    $point_expr = "10";
}

if ($has_pp_table) {$sql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        COALESCE(SUM(COALESCE(pp.points, $point_expr)), 0) AS total_points
    FROM attendance a
    JOIN users u ON a.user_id = u.user_id
    JOIN events e ON a.event_id = e.event_id
    LEFT JOIN participation_points pp ON pp.user_id = a.user_id AND pp.event_id = a.event_id
    WHERE LOWER(u.role) = 'student'
    $event_and
    GROUP BY u.user_id, u.name, u.email
    ORDER BY total_points DESC
    ";
} else {
    $sql = "
    SELECT
        u.user_id,
        u.name,
        u.email,
        COALESCE(SUM($point_expr), 0) AS total_points
    FROM attendance a
    JOIN users u ON a.user_id = u.user_id
    JOIN events e ON a.event_id = e.event_id
    WHERE LOWER(u.role) = 'student'
    $event_and
    GROUP BY u.user_id, u.name, u.email
    ORDER BY total_points DESC
    ";
}

$result = mysqli_query($conn,$sql);
$students = [];$stats = ['warning' => 0, 'certificate' => 0, 'active' => 0, 'outstanding' => 0];

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $pts = intval($row['total_points']);
        $row['total_points'] =$pts;
        $students[] =$row;

        if ($pts < 20) {$stats['warning']++;
        } elseif ($pts <= 49) {$stats['certificate']++;
        } elseif ($pts <= 79) {$stats['active']++;
        } else {
            $stats['outstanding']++;
        }
    }
}

$top_students = array_slice($students, 0, 3);

// Get list of events for reference
$events_sql = "SELECT e.event_id, e.title FROM events e $event_where ORDER BY e.event_date DESC";
$events_result = mysqli_query($conn, $events_sql);$total_events = ($events_result) ? mysqli_num_rows($events_result) : 0;
$latest_event_row = ($total_events > 0) ? mysqli_fetch_assoc($events_result) : null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participation Points | Committee | FK SCEMS</title>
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

        .system-name {
            font-weight: 900;
            font-size: 1.8rem;
            letter-spacing: -0.5px;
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

        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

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

        .info-box {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 2px solid #000;
            padding: 15px 20px;
            margin-bottom: 20px;
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .info-box span {
            font-weight: 700;
            font-size: 0.9rem;
        }

        .info-box .label {
            color: #6b7280;
            font-weight: 600;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 2px solid #000;
            padding: 20px;
            text-align: center;
        }

        .stat-card .number {
            font-size: 2rem;
            font-weight: 900;
            color: #000;
        }

        .stat-card .label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #6b7280;
            margin-top: 5px;
        }

        .stat-card.warning .number {
            color: #ef4444;
        }

        .stat-card.certificate .number {
            color: #eab308;
        }

        .stat-card.active .number {
            color: #22c55e;
        }

        .stat-card.outstanding .number {
            color: #005596;
        }

        .top-students {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            justify-content: center;
        }

        .top-student {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 2px solid #000;
            padding: 15px 25px;
            text-align: center;
            flex: 1;
            max-width: 220px;
        }

        .top-student .rank {
            font-size: 1.5rem;
            font-weight: 900;
            color: #000;
        }

        .top-student .name {
            font-weight: 700;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .top-student .points {
            font-weight: 900;
            font-size: 1.1rem;
            color: #005596;
            margin-top: 5px;
        }

        .top-student .medal {
            font-size: 2rem;
        }

        .top-student.gold {
            border-color: #f59e0b;
        }

        .top-student.silver {
            border-color: #9ca3af;
        }

        .top-student.bronze {
            border-color: #d97706;
        }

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
            text-align: center;
            border-bottom: 3px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        thead th.text-left {
            text-align: left;
        }

        tbody td {
            padding: 14px 18px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.15);
            font-weight: 700;
            text-align: center;
        }

        tbody td.text-left {
            text-align: left;
        }

        tbody tr:hover {
            background: rgba(0, 0, 0, 0.03);
        }

        .recognition-badge {
            padding: 4px 12px;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid #000;
            display: inline-block;
        }

        .recognition-warning {
            border-color: #ef4444;
            color: #ef4444;
        }

        .recognition-certificate {
            border-color: #eab308;
            color: #eab308;
        }

        .recognition-active {
            border-color: #22c55e;
            color: #22c55e;
        }

        .recognition-outstanding {
            border-color: #005596;
            background: #005596;
            color: white;
        }

        .rank-number {
            font-weight: 900;
            font-size: 1.1rem;
        }

        .rank-1 {
            color: #f59e0b;
        }

        .rank-2 {
            color: #9ca3af;
        }

        .rank-3 {
            color: #d97706;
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

        .btn-back {
            background: #000;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border: 2px solid #000;
            font-weight: 900;
            font-size: 0.85rem;
            text-transform: uppercase;
            transition: background 0.2s;
        }

        .btn-back:hover {
            background: #333;
        }

        .header-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .no-events {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            text-align: center;
            padding: 40px;
            color: #374151;
        }

        .no-events i {
            font-size: 3rem;
            display: block;
            margin-bottom: 15px;
            color: #6b7280;
        }

        .no-events a {
            display: inline-block;
            margin-top: 15px;
            background: #000;
            color: white;
            padding: 10px 25px;
            text-decoration: none;
            border: 2px solid #000;
            font-weight: 900;
            text-transform: uppercase;
        }

        .no-events a:hover {
            background: #333;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .top-students {
                flex-direction: column;
                align-items: center;
            }

            .top-student {
                max-width: 100%;
                width: 100%;
            }

            th,
            td {
                padding: 10px;
                font-size: 11px;
            }

            .header-area {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .info-box {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>

<body>

    <?php
    if (file_exists('../includes/header_committee.php')) {
        include '../includes/header_committee.php';
    } else {
    ?>
        <header class="committee-header">
            <span class="system-name">FK SCEMS</span>
            <div class="admin-pill">
                <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                <span><?= htmlspecialchars($_SESSION['name'] ?? 'Committee'); ?></span>
            </div>
        </header>
    <?php } ?>

    <div class="dashboard-container">

        <?php
        if (file_exists('../includes/sidebar_committee.php')) {
            include '../includes/sidebar_committee.php';
        }
        ?>

        <main class="main-content">

            <div class="header-area">
                <div>
                    <h1 class="page-title">PARTICIPATION POINTS</h1>
                    <p class="breadcrumb">DASHBOARD / PARTICIPATION POINTS</p>
                </div>
                <a href="../module1/committee_dashboard.php" class="btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
            <hr class="title-separator">

            <!-- Info Box -->
            <div class="info-box">
                <span><span class="label">📋 Events:</span> <?= $total_events ?> event(s)</span>
                <span><span class="label">👥 Total Students:</span> <?= count($students) ?> student(s)</span>
                <?php if ($latest_event_row): ?>
                    <span><span class="label">📅 Latest Event:</span>
                        <?= htmlspecialchars($latest_event_row['title'] ?? 'N/A'); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Stats Cards -->
            <?php if ($total_events > 0): ?>
                <div class="stats-grid">
                    <div class="stat-card warning">
                        <div class="number"><?= $stats['warning'] ?></div>
                        <div class="label">Warning / Reminder</div>
                    </div>
                    <div class="stat-card certificate">
                        <div class="number"><?= $stats['certificate'] ?></div>
                        <div class="label">Certificate Eligible</div>
                    </div>
                    <div class="stat-card active">
                        <div class="number"><?= $stats['active'] ?></div>
                        <div class="label">Active Student Award</div>
                    </div>
                    <div class="stat-card outstanding">
                        <div class="number"><?= $stats['outstanding'] ?></div>
                        <div class="label">Outstanding Participant</div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Top Students -->
            <?php if (!empty($top_students) &&$total_events > 0): ?>
                <div class="top-students">
                    <?php
                    $medals = ['🥇', '🥈', '🥉'];
                    $classes = ['gold', 'silver', 'bronze'];
                    for ($i = 0; $i < min(3, count($top_students));$i++):
                        ?>
                        <div class="top-student <?= $classes[$i] ?>">
                            <div class="medal"><?= $medals[$i] ?></div>
                            <div class="rank">#<?= $i + 1 ?></div>
                            <div class="name"><?= htmlspecialchars($top_students[$i]['name']) ?></div>
                            <div class="points"><?= $top_students[$i]['total_points'] ?> pts</div>
                        </div>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

            <!-- Table -->
            <?php if ($total_events > 0): ?>
                <div class="table-card">
                    <table>
                        <thead>
                            <tr>
                                <th>RANK</th>
                                <th class="text-left">STUDENT NAME</th>
                                <th class="text-left">EMAIL</th>
                                <th>TOTAL POINTS</th>
                                <th>RECOGNITION LEVEL</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;

                            if (count($students) > 0) {
                                foreach ($students as $row) {$points = $row['total_points'];$rank_class = '';
                                    if ($rank == 1)$rank_class = 'rank-1';
                                    elseif ($rank == 2)$rank_class = 'rank-2';
                                    elseif ($rank == 3)$rank_class = 'rank-3';

                                    if ($points < 20) {$recognition = "Warning / Reminder";
                                        $recognition_class = "recognition-warning";
                                    } else if ($points >= 20 && $points <= 49) {$recognition = "Certificate Eligible";
                                        $recognition_class = "recognition-certificate";
                                    } else if ($points >= 50 && $points <= 79) {$recognition = "Active Student Award";
                                        $recognition_class = "recognition-active";
                                    } else {
                                        $recognition = "Outstanding Participant ⭐";
                                        $recognition_class = "recognition-outstanding";
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="rank-number <?= $rank_class ?>">
                                                #<?= $rank++ ?>
                                            </span>
                                        </td>
                                        <td class="text-left"><?= htmlspecialchars($row['name']); ?></td>
                                        <td class="text-left"><?= htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                                        <td><strong><?= $points; ?></strong></td>
                                        <td>
                                            <span class="recognition-badge <?= $recognition_class ?>">
                                                <?= $recognition; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            } else {
                                echo "<tr><td colspan='5' class='empty-row'>
                                    <i class='fa-solid fa-users-slash'></i>
                                    No students have attended your events yet.
                                  </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-events">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <h3>No Events Created Yet</h3>
                    <p>You haven't created any events. Participation points will appear once students attend your events.</p>
                    <a href="../module3/manage_events_committee.php">
                        <i class="fa-solid fa-plus"></i> Create Event
                    </a>
                </div>
            <?php endif; ?>

        </main>
    </div>

</body>

</html>