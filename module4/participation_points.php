<?php
session_start();

// ✅ CORRECT: config.php is in the root folder
include('../config.php');

// Admin AND Committee allowed
if (
    !isset($_SESSION['role']) ||
    !in_array(strtolower($_SESSION['role']), ['admin', 'committee'])
) {
    die("Access denied! Only Admin and Committee can access.");
}

// ==========================================
// FILTERS (GET)
// ==========================================
$filter_club = isset($_GET['club']) ? intval($_GET['club']) : 0;
$filter_event = isset($_GET['event']) ? intval($_GET['event']) : 0;

// ==========================================
// 1. ATTENDANCE STATS
// ==========================================
$stats_sql = "
    SELECT 
        COUNT(*) as total_records,
        SUM(CASE WHEN attendance_status = 'PRESENT' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN attendance_status = 'LATE' THEN 1 ELSE 0 END) as late_count,
        SUM(CASE WHEN attendance_status = 'ABSENT' THEN 1 ELSE 0 END) as absent_count
    FROM attendance
";
$stats_result = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_result);
if (!$stats) {
    $stats = ['total_records' => 0, 'present_count' => 0, 'late_count' => 0, 'absent_count' => 0];
}

// ==========================================
// 2. ATTENDANCE RECORDS TABLE (with filters)
// ==========================================
$where_conditions = [];
if ($filter_club > 0) {
    $where_conditions[] = "c.club_id = $filter_club";
}
if ($filter_event > 0) {
    $where_conditions[] = "e.event_id = $filter_event";
}
$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

$attendance_sql = "
    SELECT 
        u.name AS student_name,
        e.title AS event_name,
        c.club_name AS club_name,
        a.attendance_status,
        a.points_earned
    FROM attendance a
    JOIN users u ON a.user_id = u.user_id
    JOIN events e ON a.event_id = e.event_id
    LEFT JOIN clubs c ON e.club_id = c.club_id
    $where_clause
    ORDER BY a.attendance_id DESC
";

$attendance_result = mysqli_query($conn, $attendance_sql);

// ==========================================
// 3. PARTICIPATION RANKING (with recognition)
// ==========================================
$ranking_sql = "
    SELECT 
        u.user_id,
        u.name AS full_name,
        c.club_name AS club_name,
        IFNULL(SUM(a.points_earned), 0) AS total_points,
        CASE 
            WHEN IFNULL(SUM(a.points_earned), 0) < 20 THEN 'Warning / Reminder'
            WHEN IFNULL(SUM(a.points_earned), 0) BETWEEN 20 AND 49 THEN 'Certificate Eligible'
            WHEN IFNULL(SUM(a.points_earned), 0) BETWEEN 50 AND 79 THEN 'Active Student Award'
            ELSE 'Outstanding Participant'
        END AS recognition
    FROM users u
    LEFT JOIN attendance a ON u.user_id = a.user_id
    LEFT JOIN events e ON a.event_id = e.event_id
    LEFT JOIN clubs c ON e.club_id = c.club_id
    WHERE LOWER(u.role) = 'student'
    GROUP BY u.user_id, u.name, c.club_name
    ORDER BY total_points DESC
";

$ranking_result = mysqli_query($conn, $ranking_sql);

// ==========================================
// 4. GET DROPDOWN DATA (Clubs & Events)
// ==========================================
$clubs_sql = "SELECT club_id AS id, club_name AS name FROM clubs ORDER BY club_name";
$clubs_result = mysqli_query($conn, $clubs_sql);

$events_sql = "SELECT event_id, title AS event_name FROM events ORDER BY title";
$events_result = mysqli_query($conn, $events_sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Participation Points | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* --- Basic reset and layout (same as before) --- */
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

        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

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

        /* --- Stats Cards --- */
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
        }

        .stat-card .label {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #6b7280;
            margin-top: 5px;
        }

        .stat-card.total .number { color: #000; }
        .stat-card.present .number { color: #22c55e; }
        .stat-card.late .number { color: #eab308; }
        .stat-card.absent .number { color: #ef4444; }

        /* --- Filters --- */
        .filter-section {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 2px solid #000;
            padding: 15px 20px;
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .filter-section label {
            font-weight: 900;
            font-size: 0.8rem;
            text-transform: uppercase;
            color: #000;
        }

        .filter-section select {
            padding: 8px 12px;
            border: 2px solid #000;
            background: rgba(255,255,255,0.8);
            font-weight: 700;
            font-size: 0.9rem;
        }

        .filter-section select:focus {
            outline: none;
            border-color: #005596;
        }

        .btn-filter {
            padding: 8px 20px;
            background: #000;
            color: #fff;
            border: none;
            font-weight: 900;
            cursor: pointer;
            text-transform: uppercase;
        }

        .btn-filter:hover {
            background: #333;
        }

        .btn-reset {
            padding: 8px 20px;
            background: #fff;
            color: #000;
            border: 2px solid #000;
            font-weight: 900;
            cursor: pointer;
            text-transform: uppercase;
        }

        .btn-reset:hover {
            background: #f0f0f0;
        }

        /* --- Tables --- */
        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            overflow: hidden;
            margin-bottom: 30px;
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

        .status-badge {
            padding: 4px 12px;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid #000;
            display: inline-block;
        }

        .status-present {
            border-color: #22c55e;
            color: #22c55e;
        }

        .status-late {
            border-color: #eab308;
            color: #eab308;
        }

        .status-absent {
            border-color: #ef4444;
            color: #ef4444;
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
        .rank-1 { color: #f59e0b; }
        .rank-2 { color: #9ca3af; }
        .rank-3 { color: #d97706; }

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

        .section-subtitle {
            font-size: 1.3rem;
            font-weight: 900;
            margin: 30px 0 15px 0;
            color: #000;
            border-left: 6px solid #000;
            padding-left: 12px;
        }

        @media (max-width: 768px) {
            .sidebar { width: 200px; }
            .main-content { padding: 20px; }
            .page-title { font-size: 1.8rem; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .filter-section { flex-direction: column; align-items: stretch; }
            th, td { padding: 10px; font-size: 11px; }
        }
    </style>
</head>

<body>

    <?php include '../includes/header_admin.php'; ?>

    <div class="dashboard-container">

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar_admin.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <h1 class="page-title">PARTICIPATION POINTS</h1>
            <p class="breadcrumb">DASHBOARD / PARTICIPATION POINTS</p>
            <hr class="title-separator">

            <!-- Attendance Stats -->
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="number"><?= $stats['total_records']; ?></div>
                    <div class="label">Total Records</div>
                </div>
                <div class="stat-card present">
                    <div class="number"><?= $stats['present_count']; ?></div>
                    <div class="label">Present</div>
                </div>
                <div class="stat-card late">
                    <div class="number"><?= $stats['late_count']; ?></div>
                    <div class="label">Late</div>
                </div>
                <div class="stat-card absent">
                    <div class="number"><?= $stats['absent_count']; ?></div>
                    <div class="label">Absent</div>
                </div>
            </div>

            <!-- Filter Section -->
            <form method="GET" class="filter-section">
                <label><i class="fa-solid fa-sliders"></i> Filter:</label>
                <select name="club">
                    <option value="">All Clubs</option>
                    <?php while ($club = mysqli_fetch_assoc($clubs_result)): ?>
                        <option value="<?= $club['id']; ?>" <?= $filter_club == $club['id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($club['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <select name="event">
                    <option value="">All Events</option>
                    <?php while ($event = mysqli_fetch_assoc($events_result)): ?>
                        <option value="<?= $event['event_id']; ?>" <?= $filter_event == $event['event_id'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($event['event_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Apply</button>
                <a href="participation_points.php" class="btn-reset"><i class="fa-solid fa-times"></i> Reset</a>
            </form>

            <!-- Attendance Records Table -->
            <h2 class="section-subtitle">Attendance Records</h2>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Event</th>
                            <th>Club</th>
                            <th>Status</th>
                            <th>Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($attendance_result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($attendance_result)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['student_name']); ?></td>
                                    <td><?= htmlspecialchars($row['event_name']); ?></td>
                                    <td><?= htmlspecialchars($row['club_name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="status-badge status-<?= strtolower($row['attendance_status']); ?>">
                                            <?= $row['attendance_status']; ?>
                                        </span>
                                    </td>
                                    <td><?= $row['points_earned'] > 0 ? '+' . $row['points_earned'] : '0'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="5">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    No attendance records found for the selected filters.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Participation Ranking Table -->
            <h2 class="section-subtitle">Participation Ranking</h2>
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Student</th>
                            <th>Club</th>
                            <th>Total Points</th>
                            <th>Recognition</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rank = 1;
                        if (mysqli_num_rows($ranking_result) > 0):
                            while ($row = mysqli_fetch_assoc($ranking_result)):
                                $rank_class = '';
                                if ($rank == 1) $rank_class = 'rank-1';
                                elseif ($rank == 2) $rank_class = 'rank-2';
                                elseif ($rank == 3) $rank_class = 'rank-3';

                                // Recognition class mapping
                                $recog_map = [
                                    'Warning / Reminder' => 'recognition-warning',
                                    'Certificate Eligible' => 'recognition-certificate',
                                    'Active Student Award' => 'recognition-active',
                                    'Outstanding Participant' => 'recognition-outstanding'
                                ];
                                $recog_class = $recog_map[$row['recognition']] ?? '';
                        ?>
                                <tr>
                                    <td><span class="rank-number <?= $rank_class; ?>">#<?= $rank++; ?></span></td>
                                    <td><?= htmlspecialchars($row['full_name']); ?></td>
                                    <td><?= htmlspecialchars($row['club_name'] ?? 'N/A'); ?></td>
                                    <td><strong><?= $row['total_points']; ?></strong></td>
                                    <td>
                                        <span class="recognition-badge <?= $recog_class; ?>">
                                            <?= $row['recognition']; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr class="empty-row">
                                <td colspan="5">
                                    <i class="fa-solid fa-trophy"></i>
                                    No student data available.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

</body>
</html>