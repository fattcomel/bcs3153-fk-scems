<?php
// module4/event_reports_committee.php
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
if ($check_cm && mysqli_num_rows($check_cm) > 0 && $user_id > 0) {
    $club_res = mysqli_query($conn, "SELECT club_id FROM club_members WHERE user_id = $user_id LIMIT 1");
    if ($club_res && ($club_row = mysqli_fetch_assoc($club_res))) {
        $club_id = intval($club_row['club_id']);
    }
}

$event_where = ($club_id > 0) ? "WHERE e.club_id = $club_id" : "";
$today = date('Y-m-d');

// ===============================
// GET ALL EVENTS + ATTENDANCE COUNTS
// ===============================
$events_sql = "
SELECT 
    e.event_id,
    e.title,
    e.event_date,
    e.venue,
    COALESCE(e.max_participants, 0) AS max_participants,
    COUNT(a.attendance_id) AS attended_count
FROM events e
LEFT JOIN attendance a ON e.event_id = a.event_id
$event_where
GROUP BY e.event_id, e.title, e.event_date, e.venue, e.max_participants
ORDER BY e.event_date DESC
";

$events_result = mysqli_query($conn, $events_sql);

$events = [];
$total_events = 0;
$completed_events = 0;
$total_participants = 0;

if ($events_result) {
    while ($row = mysqli_fetch_assoc($events_result)) {
        $total_events++;
        $ev_date = date('Y-m-d', strtotime($row['event_date']));
        $row['computed_status'] = ($ev_date < $today) ? 'COMPLETED' : 'UPCOMING';
        if ($row['computed_status'] === 'COMPLETED') {
            $completed_events++;
        }

        $attended = intval($row['attended_count']);
        $capacity = intval($row['max_participants']);
        $row['attended_count'] = $attended;
        $row['fill_rate'] = ($capacity > 0) ? round(($attended / $capacity) * 100, 1) : 0;

        $total_participants += $attended;
        $events[] = $row;
    }
}

$avg_participants = ($total_events > 0) ? ($total_participants / $total_events) : 0;

// Sort copy of events by attendance count descending for Top Performing Events
$top_events = $events;
usort($top_events, function ($a, $b) {
    return $b['attended_count'] <=> $a['attended_count'];
});
$top_events = array_slice($top_events, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Reports | Committee | FK SCEMS</title>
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
            background: linear-gradient(rgba(255,255,255,0.3), rgba(255,255,255,0.3)), url('../assets/bg.jpeg');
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

        .header-area {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(255,255,255,0.5);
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

        .stat-card.primary .number { color: #005596; }
        .stat-card.success .number { color: #22c55e; }
        .stat-card.warning .number { color: #eab308; }
        .stat-card.danger .number { color: #ef4444; }

        .table-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            overflow: hidden;
            margin-bottom: 25px;
        }

        .table-card .card-header {
            padding: 15px 20px;
            border-bottom: 3px solid #000;
            font-weight: 900;
            font-size: 1.1rem;
            background: rgba(0,0,0,0.03);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: rgba(0,0,0,0.05);
            padding: 12px 18px;
            text-align: left;
            border-bottom: 2px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        tbody td {
            padding: 12px 18px;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            font-weight: 600;
        }

        tbody tr:hover {
            background: rgba(0,0,0,0.03);
        }

        .status-badge {
            padding: 4px 12px;
            border: 2px solid #000;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-UPCOMING { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .status-COMPLETED { background: #dbeafe; border-color: #1a73e8; color: #1a56db; }

        .fill-bar {
            background: #e5e7eb;
            border-radius: 10px;
            height: 8px;
            width: 100px;
            display: inline-block;
            overflow: hidden;
            margin-right: 6px;
        }

        .fill-bar .fill {
            height: 100%;
            background: #005596;
            border-radius: 10px;
        }

        .fill-bar .fill.high { background: #22c55e; }
        .fill-bar .fill.medium { background: #eab308; }
        .fill-bar .fill.low { background: #ef4444; }

        .btn-create {
            display: inline-block;
            background: #000;
            color: white;
            padding: 10px 25px;
            text-decoration: none;
            border: 2px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            margin-top: 15px;
        }

        .btn-create:hover {
            background: #333;
        }

        .no-events {
            background: rgba(255,255,255,0.5);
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

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .header-area { flex-direction: column; align-items: flex-start; gap: 15px; }
            th, td { padding: 10px; font-size: 11px; }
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
                    <h1 class="page-title">EVENT REPORTS</h1>
                    <p class="breadcrumb">DASHBOARD / REPORTS</p>
                </div>
                <a href="../module1/committee_dashboard.php" class="btn-back">
                    <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
            <hr class="title-separator">

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card primary">
                    <div class="number"><?= $total_events ?></div>
                    <div class="label">Total Events</div>
                </div>
                <div class="stat-card success">
                    <div class="number"><?= $completed_events ?></div>
                    <div class="label">Completed</div>
                </div>
                <div class="stat-card warning">
                    <div class="number"><?= $total_participants ?></div>
                    <div class="label">Total Attended</div>
                </div>
                <div class="stat-card danger">
                    <div class="number"><?= number_format($avg_participants, 1) ?></div>
                    <div class="label">Avg Attended/Event</div>
                </div>
            </div>

            <?php if ($total_events > 0): ?>
                <!-- Top Events -->
                <div class="table-card">
                    <div class="card-header">
                        <i class="fa-solid fa-trophy"></i> Top Performing Events
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Attended</th>
                                <th>Capacity</th>
                                <th>Fill Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_events as $row):
                                $fill_rate = min(100, $row['fill_rate']);
                                $fill_class = $fill_rate >= 80 ? 'high' : ($fill_rate >= 50 ? 'medium' : 'low');
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['title'] ?? 'Untitled Event') ?></strong></td>
                                    <td><?= $row['attended_count'] ?></td>
                                    <td><?= $row['max_participants'] ?></td>
                                    <td>
                                        <div class="fill-bar">
                                            <div class="fill <?= $fill_class ?>" style="width: <?= $fill_rate ?>%"></div>
                                        </div>
                                        <?= $row['fill_rate'] ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- All Events -->
                <div class="table-card">
                    <div class="card-header">
                        <i class="fa-regular fa-calendar"></i> All Events
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Event Name</th>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Attended</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $row): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['title'] ?? 'Untitled Event') ?></strong></td>
                                    <td><?= date('d M Y', strtotime($row['event_date'])) ?></td>
                                    <td><?= htmlspecialchars($row['venue'] ?? 'N/A') ?></td>
                                    <td><?= $row['attended_count'] ?> / <?= $row['max_participants'] ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $row['computed_status'] ?>">
                                            <?= $row['computed_status'] ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-events">
                    <i class="fa-regular fa-calendar-xmark"></i>
                    <h3>No Events Created Yet</h3>
                    <p>Create your first event to start tracking reports and performance.</p>
                    <a href="../module3/manage_events_committee.php" class="btn-create">
                        <i class="fa-solid fa-plus"></i> Create Event
                    </a>
                </div>
            <?php endif; ?>

        </main>
    </div>
</body>
</html>