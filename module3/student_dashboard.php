<?php
// module3/student_dashboard.php
session_start();
include('../config.php');

// ==========================================
// CHECK STUDENT SESSION (Case-insensitive)
// ==========================================
$session_role = strtolower(trim($_SESSION['role'] ?? ''));
if (!in_array($session_role, ['student', 'undergraduate', 'postgraduate'])) {
    header('Location: ../module1/login.php?error=Access denied');
    exit();
}

$current_student_id = intval($_SESSION['user_id'] ?? 0);
$current_student_name = $_SESSION['name'] ?? ($_SESSION['full_name'] ?? 'Student');

// Fallback lookup by email if user_id missing
if ($current_student_id <= 0 && !empty($_SESSION['email'])) {
    $email_safe = mysqli_real_escape_string($conn, $_SESSION['email']);
    $user_query = "SELECT user_id, name FROM users WHERE email = '$email_safe' LIMIT 1";
    $user_result = mysqli_query($conn, $user_query);
    if ($user_result && ($user_data = mysqli_fetch_assoc($user_result))) {
        $current_student_id = intval($user_data['user_id']);
        $current_student_name = $user_data['name'];
        $_SESSION['user_id'] = $current_student_id;
        $_SESSION['name'] = $current_student_name;
    }
}

if ($current_student_id <= 0) {
    header('Location: ../module1/login.php');
    exit();
}

// ==========================================
// CHECK WHICH OPTIONAL TABLES / COLUMNS EXIST
// ==========================================
$has_reg_table = ($r = mysqli_query($conn, "SHOW TABLES LIKE 'event_registration'")) && mysqli_num_rows($r) > 0;
$has_pp_table = ($r = mysqli_query($conn, "SHOW TABLES LIKE 'participation_points'")) && mysqli_num_rows($r) > 0;
$has_cm_table = ($r = mysqli_query($conn, "SHOW TABLES LIKE 'club_members'")) && mysqli_num_rows($r) > 0;

$att_cols = [];
$col_res = mysqli_query($conn, "SHOW COLUMNS FROM attendance");
if ($col_res) {
    while ($c = mysqli_fetch_assoc($col_res)) {
        $att_cols[] = strtolower($c['Field']);
    }
}
$has_att_status = in_array('status', $att_cols);
$has_att_points = in_array('points_earned', $att_cols);

// ==========================================
// GET TOTAL EVENTS REGISTERED / ATTENDED
// ==========================================
if ($has_reg_table) {
    $query_count = "SELECT COUNT(*) AS total_joined FROM event_registration 
                    WHERE user_id = $current_student_id";
} else {
    $query_count = "SELECT COUNT(DISTINCT event_id) AS total_joined FROM attendance 
                    WHERE user_id = $current_student_id";
}
$res_count = mysqli_query($conn, $query_count);
$total_events_joined = ($res_count) ? intval(mysqli_fetch_assoc($res_count)['total_joined'] ?? 0) : 0;

// ==========================================
// GET TOTAL POINTS
// ==========================================
if ($has_pp_table) {
    $query_points = "SELECT COALESCE(SUM(points), 0) AS total_points FROM participation_points WHERE user_id = $current_student_id";
} elseif ($has_att_points) {
    $query_points = "SELECT COALESCE(SUM(points_earned), 0) AS total_points FROM attendance WHERE user_id = $current_student_id";
} else {
    $query_points = "SELECT COUNT(*) * 10 AS total_points FROM attendance WHERE user_id = $current_student_id";
}
$res_points = mysqli_query($conn, $query_points);
$total_points = ($res_points) ? intval(mysqli_fetch_assoc($res_points)['total_points'] ?? 0) : 0;

// ==========================================
// GET CLUBS JOINED
// ==========================================
$total_clubs = 0;
if ($has_cm_table) {
    $query_clubs = "SELECT COUNT(DISTINCT club_id) AS total_clubs FROM club_members WHERE user_id = $current_student_id";
    $res_clubs = mysqli_query($conn, $query_clubs);
    if ($res_clubs) {
        $total_clubs = intval(mysqli_fetch_assoc($res_clubs)['total_clubs'] ?? 0);
    }
}

// ==========================================
// GET PARTICIPATION HISTORY (Last 10)
// ==========================================
$history_rows = [];
$pts_col = $has_pp_table ? "COALESCE(pp.points, 10)" : ($has_att_points ? "COALESCE(a.points_earned, 10)" : "10");
$pp_join = $has_pp_table ? "LEFT JOIN participation_points pp ON pp.user_id = a.user_id AND pp.event_id = a.event_id" : "";
$status_select = $has_att_status ? "a.status AS att_status" : "'PRESENT' AS att_status";

$query_history = "
SELECT 
    a.attendance_id,
    e.title AS event_title,
    e.event_date,
    e.venue,
    $status_select,
    $pts_col AS points_earned
FROM attendance a
JOIN events e ON a.event_id = e.event_id
$pp_join
WHERE a.user_id = $current_student_id
ORDER BY e.event_date DESC
LIMIT 10
";
$history_result = mysqli_query($conn, $query_history);
if ($history_result) {
    while ($row = mysqli_fetch_assoc($history_result)) {
        $history_rows[] = $row;
    }
}

// ==========================================
// GET RANKING (All Students by Points)
// ==========================================
if ($has_pp_table) {
    $rank_points_expr = "COALESCE(SUM(pp.points), 0)";
    $rank_join = "LEFT JOIN participation_points pp ON u.user_id = pp.user_id";
} elseif ($has_att_points) {
    $rank_points_expr = "COALESCE(SUM(a.points_earned), 0)";
    $rank_join = "LEFT JOIN attendance a ON u.user_id = a.user_id";
} else {
    $rank_points_expr = "COUNT(a.attendance_id) * 10";
    $rank_join = "LEFT JOIN attendance a ON u.user_id = a.user_id";
}

$query_ranking = "
SELECT 
    u.user_id,
    u.name,
    u.email,
    $rank_points_expr AS total_points
FROM users u
$rank_join
WHERE LOWER(u.role) IN ('student', 'undergraduate', 'postgraduate')
GROUP BY u.user_id, u.name, u.email
ORDER BY total_points DESC, u.name ASC
";

$all_rankings = [];
$current_rank = 1;
$ranking_result = mysqli_query($conn, $query_ranking);
if ($ranking_result) {
    $pos = 1;
    while ($row = mysqli_fetch_assoc($ranking_result)) {
        $row['total_points'] = intval($row['total_points']);
        if (intval($row['user_id']) === $current_student_id) {
            $current_rank = $pos;
        }
        $all_rankings[] = $row;
        $pos++;
    }
}
$top_rankings = array_slice($all_rankings, 0, 10);

// ==========================================
// GET RECENT ACHIEVEMENTS
// ==========================================
$achievements = [];
foreach ($history_rows as $h) {
    if (intval($h['points_earned']) > 0 && count($achievements) < 5) {
        $achievements[] = $h;
    }
}

// ==========================================
// SEARCH CLUB
// ==========================================
$search = trim($_GET['search'] ?? "");
$clubs = [];

if ($search !== "") {
    $search_safe = mysqli_real_escape_string($conn, $search);
    $query_club = "SELECT * FROM clubs 
                   WHERE club_name LIKE '%$search_safe%'
                   OR description LIKE '%$search_safe%'";
    $result_club = mysqli_query($conn, $query_club);
    if ($result_club) {
        while ($row = mysqli_fetch_assoc($result_club)) {
            $clubs[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FK SCEMS - Student Dashboard</title>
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
        .student-header {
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

        /* --- 4. Welcome Card --- */
        .welcome-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 30px 35px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-card .welcome-text h3 {
            font-size: 1.8rem;
            font-weight: 900;
            color: var(--black);
            margin: 0 0 8px 0;
        }

        .welcome-card .welcome-text p {
            font-weight: 700;
            color: #666;
            font-size: 0.9rem;
        }

        .welcome-card .welcome-text p i {
            margin-right: 5px;
        }

        .rank-badge {
            background: var(--black);
            padding: 15px 30px;
            text-align: center;
            border: 3px solid var(--black);
        }

        .rank-badge .rank-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: white;
        }

        .rank-badge .rank-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: rgba(255, 255, 255, 0.7);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* --- 5. Search Box --- */
        .search-box {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px 30px;
            margin-bottom: 30px;
        }

        .search-box .search-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 15px;
        }

        .search-box .search-header h3 {
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--black);
            margin: 0;
        }

        .search-box .search-header i {
            font-size: 1.2rem;
        }

        .search-box form {
            display: flex;
            gap: 12px;
        }

        .search-box input {
            flex: 1;
            padding: 12px 18px;
            border: 2px solid var(--black);
            font-weight: 700;
            background: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-blue);
        }

        .search-box button {
            padding: 12px 28px;
            background: var(--black);
            color: white;
            border: none;
            font-weight: 900;
            cursor: pointer;
            text-transform: uppercase;
            transition: background 0.3s ease;
        }

        .search-box button:hover {
            background: #333;
        }

        .search-results {
            margin-top: 20px;
        }

        .search-results .result-count {
            font-weight: 700;
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 12px;
        }

        .club-result {
            background: rgba(255, 255, 255, 0.5);
            border: 2px solid var(--black);
            padding: 18px 20px;
            margin-top: 12px;
        }

        .club-result h3 {
            font-weight: 900;
            color: var(--black);
            font-size: 1rem;
            margin: 0 0 5px 0;
        }

        .club-result p {
            font-weight: 700;
            color: #666;
            font-size: 0.85rem;
            margin: 0 0 5px 0;
        }

        .view-btn {
            display: inline-block;
            margin-top: 10px;
            padding: 8px 18px;
            background: var(--black);
            color: white;
            text-decoration: none;
            font-weight: 900;
            font-size: 0.75rem;
            text-transform: uppercase;
            transition: background 0.3s ease;
            border: 2px solid var(--black);
        }

        .view-btn:hover {
            background: #333;
        }

        .no-results {
            text-align: center;
            padding: 30px 20px;
            color: #666;
            font-weight: 700;
        }

        .no-results i {
            font-size: 2rem;
            display: block;
            margin-bottom: 10px;
            color: #999;
        }

        /* --- 6. Stats Grid --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: 0.3s;
        }

        .stat-box:hover {
            background: rgba(255, 255, 255, 0.8);
            transform: translateY(-2px);
        }

        .stat-text h4 {
            font-size: 0.75rem;
            font-weight: 900;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 8px 0;
        }

        .stat-text .value {
            font-size: 2rem;
            font-weight: 900;
            color: var(--black);
        }

        .stat-icon {
            font-size: 2.2rem;
            opacity: 0.6;
        }

        /* --- 7. Dashboard Grid --- */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 30px;
        }

        .card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid var(--black);
        }

        .card-header h3 {
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--black);
        }

        .card-header h3 i {
            margin-right: 8px;
        }

        .card-header .see-all {
            font-size: 0.75rem;
            font-weight: 900;
            color: var(--black);
            text-decoration: none;
            text-transform: uppercase;
            padding: 4px 12px;
            border: 2px solid var(--black);
            transition: all 0.2s ease;
        }

        .card-header .see-all:hover {
            background: var(--black);
            color: white;
        }

        /* --- 8. Table --- */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 10px 12px;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            color: #666;
            border-bottom: 2px solid var(--black);
        }

        td {
            padding: 10px 12px;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--black);
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
        }

        tr:hover td {
            background: rgba(0, 0, 0, 0.02);
        }

        /* --- 9. Status Badges --- */
        .status-badge {
            padding: 3px 12px;
            border: 2px solid var(--black);
            font-size: 0.65rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-CONFIRMED,
        .status-PRESENT { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .status-LATE { background: #fef3c7; border-color: #f59e0b; color: #92400e; }
        .status-ABSENT { background: #fee2e2; border-color: #ef4444; color: #991b1b; }

        .points-earned {
            font-weight: 900;
        }

        .points-earned.positive { color: #22c55e; }
        .points-earned.negative { color: #ef4444; }

        /* --- 10. Ranking List --- */
        .ranking-list {
            list-style: none;
            padding: 0;
        }

        .ranking-item {
            display: flex;
            align-items: center;
            padding: 10px 12px;
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
            gap: 12px;
        }

        .ranking-item:last-child {
            border-bottom: none;
        }

        .ranking-item .rank-pos {
            width: 30px;
            text-align: center;
            font-weight: 900;
            font-size: 0.9rem;
            color: #666;
        }

        .ranking-item .rank-pos.top1 { color: #f59e0b; font-size: 1.2rem; }
        .ranking-item .rank-pos.top2 { color: #94a3b8; font-size: 1.1rem; }
        .ranking-item .rank-pos.top3 { color: #cd7f32; font-size: 1.1rem; }

        .ranking-item .rank-name {
            flex: 1;
            font-weight: 900;
            color: var(--black);
            font-size: 0.9rem;
        }

        .ranking-item .rank-name .matric {
            font-weight: 700;
            color: #666;
            font-size: 0.75rem;
            display: block;
        }

        .ranking-item .rank-points {
            font-weight: 900;
            color: var(--black);
            font-size: 0.85rem;
        }

        .ranking-item.current-user {
            background: rgba(0, 0, 0, 0.05);
            border: 2px solid var(--black);
        }

        /* --- 11. Achievements --- */
        .achievement-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border: 2px solid rgba(0, 0, 0, 0.1);
        }

        .achievement-item .ach-icon {
            font-size: 1.5rem;
        }

        .achievement-item .ach-info {
            flex: 1;
        }

        .achievement-item .ach-info .ach-title {
            font-weight: 900;
            color: var(--black);
            font-size: 0.9rem;
        }

        .achievement-item .ach-info .ach-desc {
            font-size: 0.75rem;
            font-weight: 700;
            color: #666;
        }

        .achievement-item .ach-points {
            font-weight: 900;
            color: #22c55e;
            font-size: 0.9rem;
        }

        .achievements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 12px;
        }

        /* --- 12. Empty State --- */
        .empty-state {
            text-align: center;
            padding: 30px 20px;
            color: #666;
            font-weight: 700;
        }

        .empty-state i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
            color: #999;
        }

        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }
            .page-title {
                font-size: 2rem;
            }
            .admin-header, .student-header {
                padding: 0 20px;
            }
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            .welcome-card {
                flex-direction: column;
                text-align: center;
            }
            .rank-badge {
                width: 100%;
            }
            .search-box form {
                flex-direction: column;
            }
            .search-box button {
                width: 100%;
                justify-content: center;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding: 15px;
            }
            .admin-header, .student-header {
                padding: 0 15px;
            }
            .profile-trigger .admin-label {
                display: none;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .achievements-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <?php
    if (file_exists('../includes/header_student.php')) {
        include('../includes/header_student.php');
    } else {
    ?>
        <header class="student-header">
            <span class="system-name">FK SCEMS</span>
            <div class="admin-pill">
                <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                <span><?= htmlspecialchars($current_student_name); ?></span>
            </div>
        </header>
    <?php } ?>

    <div class="dashboard-wrapper">

        <?php
        if (file_exists('../includes/sidebar_student.php')) {
            include('../includes/sidebar_student.php');
        }
        ?>

        <main class="main-content">

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fa-solid fa-gauge-high"></i> DASHBOARD</h1>
                    <p class="breadcrumb">STUDENT / DASHBOARD OVERVIEW</p>
                </div>
                <div class="last-updated">
                    <i class="fa-regular fa-clock"></i> Last updated: <?= date('d/m/Y h:i A'); ?>
                </div>
            </div>
            <hr class="title-separator">

            <!-- Welcome Card -->
            <div class="welcome-card">
                <div class="welcome-text">
                    <h3>Welcome Back, <?= htmlspecialchars($current_student_name); ?>! 👋</h3>
                    <p>
                        <i class="fa-regular fa-envelope"></i>
                        <?= htmlspecialchars($_SESSION['email'] ?? '-'); ?>
                        <span style="margin:0 12px;">|</span>
                        <i class="fa-regular fa-university"></i> Faculty of Computing (UMPSA Pekan)
                    </p>
                </div>
                <div class="rank-badge">
                    <div class="rank-number">#<?= $current_rank; ?></div>
                    <div class="rank-label">Overall Ranking</div>
                </div>
            </div>

            <!-- Search Club -->
            <div class="search-box">
                <div class="search-header">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <h3>Search Clubs</h3>
                </div>
                <form method="GET">
                    <input type="text" name="search" placeholder="Search club name or description..."
                        value="<?= htmlspecialchars($search); ?>">
                    <button type="submit">
                        <i class="fa-solid fa-search"></i> Search
                    </button>
                </form>

                <?php if ($search !== ""): ?>
                    <div class="search-results">
                        <div class="result-count">
                            <i class="fa-regular fa-list"></i> 
                            <?= count($clubs); ?> result(s) found for "<?= htmlspecialchars($search); ?>"
                        </div>
                        <?php if (count($clubs) > 0): ?>
                            <?php foreach ($clubs as $club): ?>
                                <div class="club-result">
                                    <h3><?= htmlspecialchars($club['club_name'] ?? 'Club'); ?></h3>
                                    <p><?= htmlspecialchars($club['description'] ?? 'No description available.'); ?></p>
                                    <a href="../module2/club_details.php?id=<?= $club['club_id']; ?>" class="view-btn">
                                        <i class="fa-regular fa-eye"></i> View Details
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-results">
                                <i class="fa-regular fa-face-sad-tear"></i>
                                No clubs found matching "<?= htmlspecialchars($search); ?>"
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-text">
                        <h4><i class="fa-regular fa-star"></i> Total Points</h4>
                        <div class="value"><?= number_format($total_points); ?> PB</div>
                    </div>
                    <div class="stat-icon">🏆</div>
                </div>

                <div class="stat-box">
                    <div class="stat-text">
                        <h4><i class="fa-regular fa-calendar-check"></i> Events Joined</h4>
                        <div class="value"><?= $total_events_joined; ?></div>
                    </div>
                    <div class="stat-icon">📅</div>
                </div>

                <div class="stat-box">
                    <div class="stat-text">
                        <h4><i class="fa-regular fa-building"></i> Clubs Joined</h4>
                        <div class="value"><?= $total_clubs; ?></div>
                    </div>
                    <div class="stat-icon">🏛️</div>
                </div>

                <div class="stat-box">
                    <div class="stat-text">
                        <h4><i class="fa-regular fa-trophy"></i> Current Rank</h4>
                        <div class="value">#<?= $current_rank; ?></div>
                    </div>
                    <div class="stat-icon">📊</div>
                </div>
            </div>

            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Participation History -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fa-regular fa-clock-rotate-left"></i> Recent Participation</h3>
                        <a href="student_history.php" class="see-all">See All →</a>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Points</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($history_rows) > 0): ?>
                                    <?php foreach ($history_rows as $row):
                                        $st = strtoupper($row['att_status'] ?? 'PRESENT');
                                        $pts = intval($row['points_earned']);
                                    ?>
                                        <tr>
                                            <td><strong><?= htmlspecialchars($row['event_title'] ?? 'Untitled Event'); ?></strong></td>
                                            <td><?= date('d/m/Y', strtotime($row['event_date'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?= $st; ?>">
                                                    <?= $st; ?>
                                                </span>
                                            </td>
                                            <td class="points-earned <?= $pts > 0 ? 'positive' : ($pts < 0 ? 'negative' : ''); ?>">
                                                <?= ($pts > 0) ? '+' . $pts : $pts; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">
                                            <div class="empty-state">
                                                <i class="fa-regular fa-circle"></i>
                                                <p>No participation history yet.</p>
                                                <a href="student_events.php" class="view-btn" style="margin-top:10px;display:inline-block;">
                                                    Browse Events
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ranking -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fa-regular fa-trophy"></i> Top 10 Students</h3>
                        <span style="font-size:0.7rem;font-weight:700;color:#666;">Ranking</span>
                    </div>
                    <ul class="ranking-list">
                        <?php
                        $rank_pos = 1;
                        $found_current = false;
                        if (count($top_rankings) > 0):
                            foreach ($top_rankings as $row):
                                $is_current = (intval($row['user_id']) === $current_student_id);
                                if ($is_current) {
                                    $found_current = true;
                                }
                                $medal = '';
                                $pos_class = '';
                                if ($rank_pos == 1) {
                                    $medal = '🥇';
                                    $pos_class = 'top1';
                                } elseif ($rank_pos == 2) {
                                    $medal = '🥈';
                                    $pos_class = 'top2';
                                } elseif ($rank_pos == 3) {
                                    $medal = '🥉';
                                    $pos_class = 'top3';
                                }
                                ?>
                                <li class="ranking-item <?= $is_current ? 'current-user' : ''; ?>">
                                    <span class="rank-pos <?= $pos_class; ?>">
                                        <?= $medal ?: '#' . $rank_pos; ?>
                                    </span>
                                    <span class="rank-name">
                                        <?= htmlspecialchars($row['name']); ?>
                                        <span class="matric"><?= htmlspecialchars($row['email'] ?? ''); ?></span>
                                    </span>
                                    <span class="rank-points"><?= number_format($row['total_points']); ?> PB</span>
                                </li>
                                <?php
                                $rank_pos++;
                            endforeach;
                        endif;
                        ?>

                        <!-- If current user not in top 10, show them at bottom -->
                        <?php if (!$found_current && $current_rank > 10): ?>
                            <li class="ranking-item current-user"
                                style="border-top:2px dashed #000;margin-top:5px;padding-top:12px;">
                                <span class="rank-pos">#<?= $current_rank; ?></span>
                                <span class="rank-name">
                                    <?= htmlspecialchars($current_student_name); ?>
                                    <span class="matric">(You)</span>
                                </span>
                                <span class="rank-points"><?= number_format($total_points); ?> PB</span>
                            </li>
                        <?php endif; ?>

                        <?php if (count($top_rankings) == 0): ?>
                            <li class="ranking-item">
                                <div class="empty-state" style="width:100%;">
                                    <i class="fa-regular fa-users"></i>
                                    <p>No rankings available yet.</p>
                                </div>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <!-- Recent Achievements -->
            <?php if (count($achievements) > 0): ?>
                <div class="card" style="margin-bottom:30px;">
                    <div class="card-header">
                        <h3><i class="fa-regular fa-medal"></i> Recent Achievements</h3>
                        <span style="font-size:0.7rem;font-weight:700;color:#666;">+ Points Earned</span>
                    </div>
                    <div class="achievements-grid">
                        <?php foreach ($achievements as $ach): ?>
                            <div class="achievement-item">
                                <div class="ach-icon">🏅</div>
                                <div class="ach-info">
                                    <div class="ach-title"><?= htmlspecialchars($ach['event_title']); ?></div>
                                    <div class="ach-desc">
                                        <?= date('d/m/Y', strtotime($ach['event_date'])); ?>
                                        · <?= strtoupper($ach['att_status'] ?? 'PRESENT'); ?>
                                    </div>
                                </div>
                                <div class="ach-points">+<?= intval($ach['points_earned']); ?> PB</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>

    <!-- Scripts -->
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