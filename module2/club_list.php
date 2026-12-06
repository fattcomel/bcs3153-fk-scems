<?php
// module2/club_list.php - Student Club Browse Page
session_start();
include('../config.php');

// ==========================================
// ACCESS CONTROL - Student only (Case-insensitive)
// ==========================================
$session_role = strtolower(trim($_SESSION['role'] ?? ''));
if (!in_array($session_role, ['student', 'undergraduate', 'postgraduate'])) {
    header('Location: ../module1/login.php?error=Access denied');
    exit();
}

$user_id = intval($_SESSION['user_id'] ?? 0);

// Check if club_members table exists for "Member" badge / Join button
$has_cm_table = ($r = mysqli_query($conn, "SHOW TABLES LIKE 'club_members'")) && mysqli_num_rows($r) > 0;

// ==========================================
// GET FILTERS
// ==========================================
$search_filter = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$search_safe = mysqli_real_escape_string($conn, $search_filter);

// ==========================================
// BUILD QUERY (Aligned with clubs table: club_id, club_name, advisor_name, status)
// ==========================================
$member_subquery = $has_cm_table
    ? "(SELECT 1 FROM club_members WHERE club_id = c.club_id AND user_id = $user_id LIMIT 1)"
    : "0";

$sql = "SELECT c.*, $member_subquery AS is_member
        FROM clubs c
        WHERE 1=1";

if ($search_filter !== '') {
    $sql .= " AND (c.club_name LIKE '%$search_safe%' OR c.description LIKE '%$search_safe%' OR c.advisor_name LIKE '%$search_safe%')";
}

if ($status_filter !== '') {
    $status_safe = mysqli_real_escape_string($conn, $status_filter);
    $sql .= " AND LOWER(c.status) = LOWER('$status_safe')";
}

$sql .= " ORDER BY c.club_name ASC";

$result = mysqli_query($conn, $sql);
$clubs = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $clubs[] = $row;
    }
}

$message = $_SESSION['club_msg'] ?? '';
$msg_type = $_SESSION['club_msg_type'] ?? 'success';
unset($_SESSION['club_msg'], $_SESSION['club_msg_type']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clubs | FK SCEMS</title>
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

        .dashboard-wrapper {
            display: flex;
            flex: 1;
            overflow: hidden;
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

        .club-count {
            font-weight: 700;
            font-size: 0.9rem;
            color: #666;
        }

        .alert {
            padding: 15px 20px;
            margin-bottom: 20px;
            border: 2px solid var(--black);
            font-weight: 700;
        }

        .alert-success { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .alert-error { background: #fee2e2; border-color: #ef4444; color: #991b1b; }

        .filter-section {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px 30px;
            margin-bottom: 30px;
        }

        .filter-section form {
            display: flex;
            width: 100%;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-section input[type="text"] {
            flex: 1;
            min-width: 240px;
            padding: 12px 16px;
            border: 2px solid var(--black);
            font-weight: 700;
            background: rgba(255,255,255,0.8);
            font-size: 0.9rem;
        }

        .filter-section select {
            padding: 12px 16px;
            border: 2px solid var(--black);
            font-weight: 700;
            background: rgba(255,255,255,0.8);
            font-size: 0.9rem;
            min-width: 150px;
            cursor: pointer;
        }

        .btn {
            padding: 12px 24px;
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
            cursor: pointer;
        }

        .btn:hover { background: var(--black); color: white; }
        .btn-primary { background: var(--black); color: white; }
        .btn-primary:hover { background: #333; }

        .clubs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 25px;
        }

        .club-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            display: flex;
            flex-direction: column;
            transition: 0.3s;
        }

        .club-card:hover {
            background: rgba(255,255,255,0.8);
            transform: translateY(-3px);
        }

        .club-card .club-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            gap: 10px;
        }

        .club-card .club-name {
            font-size: 1.25rem;
            font-weight: 900;
            color: var(--black);
        }

        .club-card .club-status {
            display: inline-block;
            padding: 4px 12px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .status-active { background: #dcfce7; border-color: #22c55e; color: #166534; }
        .status-inactive { background: #fee2e2; border-color: #ef4444; color: #991b1b; }

        .club-card .club-description {
            color: #333;
            font-size: 0.9rem;
            font-weight: 700;
            line-height: 1.6;
            margin: 10px 0;
            flex: 1;
        }

        .club-card .club-meta {
            display: flex;
            gap: 15px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #555;
            margin: 12px 0;
            flex-wrap: wrap;
        }

        .club-card .club-meta i { margin-right: 5px; }

        .club-card .club-actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-view {
            flex: 1;
            padding: 10px 16px;
            font-weight: 900;
            text-decoration: none;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
            border: 2px solid var(--black);
            background: var(--black);
            color: white;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-view:hover { background: #333; }

        .btn-events {
            padding: 10px 16px;
            font-weight: 900;
            text-decoration: none;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
            border: 2px solid var(--black);
            background: white;
            color: var(--black);
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-events:hover { background: var(--black); color: white; }

        .btn-join {
            padding: 10px 16px;
            font-weight: 900;
            text-decoration: none;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
            border: 2px solid var(--black);
            background: #005596;
            color: white;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-join:hover { background: #004080; }

        .btn-joined {
            padding: 10px 16px;
            font-weight: 900;
            text-align: center;
            text-transform: uppercase;
            font-size: 0.75rem;
            border: 2px solid #22c55e;
            background: #dcfce7;
            color: #166534;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .no-results {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            grid-column: 1 / -1;
        }

        .no-results i { font-size: 3rem; color: #999; margin-bottom: 15px; display: block; }
        .no-results h3 { color: #666; font-weight: 900; margin-bottom: 8px; }
        .no-results p { color: #999; font-weight: 700; }

        @media (max-width: 768px) {
            .main-content { padding: 20px; }
            .page-title { font-size: 2rem; }
            .clubs-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

    <?php include('../includes/header_student.php'); ?>

    <div class="dashboard-wrapper">

        <?php include('../includes/sidebar_student.php'); ?>

        <main class="main-content">

            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fa-solid fa-handshake"></i> CLUBS</h1>
                    <p class="breadcrumb">STUDENT / CLUBS / BROWSE</p>
                </div>
                <div class="club-count">
                    <i class="fa-regular fa-layer-group"></i> <?= count($clubs); ?> club(s) available
                </div>
            </div>
            <hr class="title-separator">

            <?php if ($message !== ''): ?>
                <div class="alert alert-<?= htmlspecialchars($msg_type); ?>">
                    <i class="fa-solid fa-<?= $msg_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?= htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Filter Section -->
            <div class="filter-section">
                <form method="GET">
                    <input type="text" name="search" placeholder="Search club name, description, or advisor..." value="<?= htmlspecialchars($search_filter); ?>">
                    <select name="status">
                        <option value="">All Statuses</option>
                        <option value="Active" <?= strcasecmp($status_filter, 'Active') === 0 ? 'selected' : ''; ?>>Active</option>
                        <option value="Inactive" <?= strcasecmp($status_filter, 'Inactive') === 0 ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-filter"></i> Filter
                    </button>
                    <?php if ($search_filter !== '' || $status_filter !== ''): ?>
                        <a href="club_list.php" class="btn">
                            <i class="fa-solid fa-times"></i> Clear
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Clubs Grid -->
            <div class="clubs-grid">
                <?php if (count($clubs) > 0): ?>
                    <?php foreach ($clubs as $club):
                        $cid = intval($club['club_id']);
                        $cname = $club['club_name'] ?? 'Untitled Club';
                        $is_member = isset($club['is_member']) && $club['is_member'] == 1;
                        $status_val = $club['status'] ?? 'Active';
                        $status_class = (strtolower($status_val) === 'inactive') ? 'inactive' : 'active';
                    ?>
                        <div class="club-card">
                            <div class="club-header">
                                <div class="club-name"><?= htmlspecialchars($cname); ?></div>
                                <span class="club-status status-<?= $status_class; ?>">
                                    <?= htmlspecialchars($status_val); ?>
                                </span>
                            </div>

                            <div class="club-description">
                                <?= htmlspecialchars(mb_strimwidth($club['description'] ?? 'No description available.', 0, 140, '...')); ?>
                            </div>

                            <div class="club-meta">
                                <span>
                                    <i class="fa-regular fa-user"></i> Advisor: <?= htmlspecialchars($club['advisor_name'] ?? 'N/A'); ?>
                                </span>
                            </div>

                            <div class="club-actions">
                                <a href="club_details.php?id=<?= $cid; ?>" class="btn-view">
                                    <i class="fa-solid fa-eye"></i> View Details
                                </a>
                                <a href="../module3/student_events.php?club_id=<?= $cid; ?>" class="btn-events">
                                    <i class="fa-solid fa-calendar"></i> Events
                                </a>
                                <?php if ($is_member): ?>
                                    <span class="btn-joined"><i class="fa-solid fa-check-circle"></i> Member</span>
                                <?php elseif (file_exists('join_club.php')): ?>
                                    <a href="join_club.php?club_id=<?= $cid; ?>" class="btn-join"
                                       onclick="return confirm('Join <?= htmlspecialchars($cname); ?>?')">
                                        <i class="fa-solid fa-user-plus"></i> Join Club
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-results">
                        <i class="fa-solid fa-search"></i>
                        <h3>No clubs found</h3>
                        <p>Try adjusting your filters or search terms.</p>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

</body>
</html>