<?php
// module3/student_events.php - Student Events Browse & Registrations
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

$current_student_id = intval($_SESSION['user_id'] ?? $_SESSION['id'] ?? 0);

// Resolve user_id from database if missing in session
if ($current_student_id <= 0 && (!empty($_SESSION['email']) || !empty($_SESSION['username']))) {
    $login_id = mysqli_real_escape_string($conn, $_SESSION['email'] ?? $_SESSION['username']);
    $u_cols = [];
    $u_res = mysqli_query($conn, "SHOW COLUMNS FROM users");
    if ($u_res) {
        while ($c = mysqli_fetch_assoc($u_res)) {
            $u_cols[] = strtolower($c['Field']);
        }
    }
    $uid_col = in_array('user_id', $u_cols) ? 'user_id' : 'id';
    $where_u = in_array('username', $u_cols)
        ? "(email = '$login_id' OR username = '$login_id')"
        : "email = '$login_id'";

    $user_query = "SELECT $uid_col AS uid, name FROM users WHERE $where_u LIMIT 1";
    $user_result = mysqli_query($conn, $user_query);
    if ($user_result && ($user_data = mysqli_fetch_assoc($user_result))) {
        $current_student_id = intval($user_data['uid']);
        $_SESSION['user_id'] = $current_student_id;
        if (!empty($user_data['name'])) {
            $_SESSION['name'] = $user_data['name'];
        }
    }
}

if ($current_student_id <= 0) {
    header('Location: ../module1/login.php');
    exit();
}

// ==========================================
// DETECT EVENTS & REGISTRATION SCHEMA SAFELY
// ==========================================
$event_cols = [];
$e_res = mysqli_query($conn, "SHOW COLUMNS FROM events");
if ($e_res) {
    while ($c = mysqli_fetch_assoc($e_res)) {
        $event_cols[] = strtolower($c['Field']);
    }
}
$eid_col = in_array('event_id', $event_cols) ? 'event_id' : 'id';
$ename_col = in_array('event_name', $event_cols) ? 'event_name' : 'title';
$has_status = in_array('event_status', $event_cols);
$has_max = in_array('max_participants', $event_cols);
$has_curr = in_array('current_participants', $event_cols);
$has_venue = in_array('venue', $event_cols);
$has_club_id = in_array('club_id', $event_cols);

$has_reg_table = ($r = mysqli_query($conn, "SHOW TABLES LIKE 'event_registration'")) && mysqli_num_rows($r) > 0;
$has_att_table = ($r = mysqli_query($conn, "SHOW TABLES LIKE 'attendance'")) && mysqli_num_rows($r) > 0;

// Optional club filter when coming from club_list.php "Events" button
$club_filter_id = isset($_GET['club_id']) ? intval($_GET['club_id']) : 0;

$where_clauses = [];
if ($has_status) {
    $where_clauses[] = "UPPER(e.event_status) = 'ACTIVE'";
}
if ($has_club_id && $club_filter_id > 0) {
    $where_clauses[] = "e.club_id = $club_filter_id";
}
$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// Participant count subquery
if ($has_curr) {
    $filled_expr = "COALESCE(e.current_participants, 0)";
} elseif ($has_reg_table) {
    $filled_expr = "(SELECT COUNT(*) FROM event_registration er WHERE er.event_id = e.$eid_col)";
} elseif ($has_att_table) {
    $filled_expr = "(SELECT COUNT(*) FROM attendance a WHERE a.event_id = e.$eid_col)";
} else {
    $filled_expr = "0";
}

$max_expr = $has_max ? "COALESCE(e.max_participants, 0)" : "0";

// 1. Fetch active/available events
$query_active = "SELECT e.*, $filled_expr AS filled_count, $max_expr AS max_cap
                 FROM events e
                 $where_sql
                 ORDER BY e.event_date ASC";
$result_active = mysqli_query($conn, $query_active);
$available_events = [];
if ($result_active) {
    while ($row = mysqli_fetch_assoc($result_active)) {
        $available_events[] = $row;
    }
}

// 2. Fetch student's registrations & build lookup map
$my_registrations = [];
$student_registrations = [];

if ($has_reg_table) {
    $reg_cols = [];
    $rc_res = mysqli_query($conn, "SHOW COLUMNS FROM event_registration");
    if ($rc_res) {
        while ($c = mysqli_fetch_assoc($rc_res)) {
            $reg_cols[] = strtolower($c['Field']);
        }
    }
    $reg_id_col = in_array('registration_id', $reg_cols) ? 'registration_id' : 'id';
    $order_reg = in_array('registration_date', $reg_cols) ? 'er.registration_date DESC' : "er.$reg_id_col DESC";

    $query_my_reg = "SELECT er.*, er.$reg_id_col AS reg_pk, e.$ename_col AS display_name, e.event_date
                     FROM event_registration er
                     JOIN events e ON er.event_id = e.$eid_col
                     WHERE er.user_id = $current_student_id
                     ORDER BY $order_reg";
    $result_my_reg = mysqli_query($conn, $query_my_reg);
    if ($result_my_reg) {
        while ($reg_row = mysqli_fetch_assoc($result_my_reg)) {
            $status = strtoupper($reg_row['registration_status'] ?? 'CONFIRMED');
            $reg_row['registration_status'] = $status;
            $my_registrations[] = $reg_row;
            $student_registrations[$reg_row['event_id']] = $status;
        }
    }
} elseif ($has_att_table) {
    $query_my_att = "SELECT a.attendance_id AS reg_pk, a.event_id, e.$ename_col AS display_name, e.event_date
                     FROM attendance a
                     JOIN events e ON a.event_id = e.$eid_col
                     WHERE a.user_id = $current_student_id
                     ORDER BY e.event_date DESC";
    $result_my_att = mysqli_query($conn, $query_my_att);
    if ($result_my_att) {
        while ($att_row = mysqli_fetch_assoc($result_my_att)) {
            $att_row['registration_status'] = 'CONFIRMED';
            $my_registrations[] = $att_row;
            $student_registrations[$att_row['event_id']] = 'CONFIRMED';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FK SCEMS - Student Events</title>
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

        .section-title {
            font-size: 1.3rem;
            font-weight: 900;
            color: var(--black);
            margin: 30px 0 15px 0;
        }

        .section-title i {
            margin-right: 8px;
        }

        .filter-bar {
            margin-bottom: 20px;
        }

        .btn-clear {
            padding: 8px 16px;
            font-weight: 900;
            text-decoration: none;
            text-transform: uppercase;
            font-size: 0.75rem;
            border: 2px solid var(--black);
            background: white;
            color: var(--black);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-clear:hover {
            background: var(--black);
            color: white;
        }

        .event-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .event-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            text-align: center;
            transition: 0.3s;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .event-card:hover {
            background: rgba(255, 255, 255, 0.8);
            transform: translateY(-3px);
        }

        .event-card h4 {
            font-size: 1.05rem;
            font-weight: 900;
            color: var(--black);
            margin: 0 0 10px 0;
            text-transform: uppercase;
        }

        .event-card .event-meta {
            font-size: 0.8rem;
            font-weight: 700;
            color: #444;
            margin-bottom: 6px;
        }

        .event-card .slots {
            font-size: 0.85rem;
            font-weight: 700;
            color: #666;
            margin-bottom: 5px;
        }

        .event-card .slots strong {
            color: var(--black);
        }

        .event-card .points-tag {
            font-size: 0.75rem;
            font-weight: 900;
            color: #005596;
            margin-bottom: 20px;
            letter-spacing: 0.5px;
        }

        .event-card .points-tag i {
            margin-right: 4px;
        }

        .btn {
            padding: 10px 24px;
            font-weight: 900;
            text-decoration: none;
            text-transform: uppercase;
            font-size: 0.75rem;
            border: 2px solid var(--black);
            display: inline-block;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-register {
            background: var(--black);
            color: white;
        }

        .btn-register:hover {
            background: #333;
        }

        .btn-confirmed {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
            cursor: default;
        }

        .btn-waiting {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
            cursor: default;
        }

        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            margin-top: 10px;
            overflow-x: auto;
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

        .status-badge {
            padding: 4px 14px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-CONFIRMED {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
        }

        .status-WAITING {
            background: #fef3c7;
            border-color: #f59e0b;
            color: #92400e;
        }

        .action-links {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .action-link {
            font-size: 0.75rem;
            font-weight: 900;
            text-decoration: none;
            text-transform: uppercase;
            padding: 4px 12px;
            border: 2px solid var(--black);
            transition: all 0.2s ease;
            background: white;
            color: var(--black);
        }

        .action-link:hover {
            background: var(--black);
            color: white;
        }

        .action-link.ticket {
            border-color: #1a73e8;
            color: #1a73e8;
        }

        .action-link.ticket:hover {
            background: #1a73e8;
            color: white;
        }

        .action-link.cancel {
            border-color: #dc2626;
            color: #dc2626;
        }

        .action-link.cancel:hover {
            background: #dc2626;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
            font-weight: 700;
        }

        .empty-state i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
            color: #999;
        }

        .empty-state p {
            font-style: italic;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 20px;
            }
            .page-title {
                font-size: 2rem;
            }
            .event-grid {
                grid-template-columns: 1fr;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            .action-links {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .main-content {
                padding: 15px;
            }
            th, td {
                padding: 10px 12px;
                font-size: 0.75rem;
            }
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
                    <h1 class="page-title"><i class="fa-solid fa-calendar-plus"></i> EVENTS</h1>
                    <p class="breadcrumb">STUDENT / EVENTS / BROWSE</p>
                </div>
                <div style="font-weight:700;color:#666;font-size:0.85rem;">
                    <i class="fa-regular fa-clock"></i> Last updated: <?= date('d/m/Y h:i A'); ?>
                </div>
            </div>
            <hr class="title-separator">

            <?php if ($club_filter_id > 0): ?>
                <div class="filter-bar">
                    <a href="student_events.php" class="btn-clear">
                        <i class="fa-solid fa-times"></i> Showing Club Events Only — View All Events
                    </a>
                </div>
            <?php endif; ?>

            <!-- Available Events -->
            <h3 class="section-title"><i class="fa-regular fa-calendar-check"></i> Available Events</h3>
            
            <div class="event-grid">
                <?php if (count($available_events) > 0): ?>
                    <?php foreach ($available_events as $row):
                        $slots_filled = intval($row['filled_count']);
                        $max_slots = intval($row['max_cap']);
                        $this_event_id = intval($row[$eid_col]);
                        $event_title = $row[$ename_col] ?? 'Untitled Event';
                    ?>
                        <div class="event-card">
                            <div>
                                <h4><?= htmlspecialchars($event_title); ?></h4>
                                <?php if (!empty($row['event_date'])): ?>
                                    <div class="event-meta">
                                        <i class="fa-regular fa-calendar"></i> <?= date('d M Y, h:i A', strtotime($row['event_date'])); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($has_venue && !empty($row['venue'])): ?>
                                    <div class="event-meta">
                                        <i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['venue']); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="slots">
                                    <i class="fa-regular fa-users"></i> 
                                    <strong><?= $max_slots > 0 ? ($slots_filled . "/" . $max_slots) : $slots_filled; ?></strong> SLOTS
                                </div>
                                <div class="points-tag">
                                    <i class="fa-regular fa-star"></i> POINTS AVAILABLE
                                </div>
                            </div>
                            
                            <div>
                                <?php if (array_key_exists($this_event_id, $student_registrations)):
                                    $current_status = $student_registrations[$this_event_id];
                                    if ($current_status === 'CONFIRMED'): ?>
                                        <span class="btn btn-confirmed"><i class="fa-solid fa-check"></i> CONFIRMED</span>
                                    <?php elseif ($current_status === 'WAITING'): ?>
                                        <span class="btn btn-waiting"><i class="fa-regular fa-clock"></i> WAITING</span>
                                    <?php else: ?>
                                        <span class="btn btn-confirmed"><i class="fa-solid fa-check"></i> <?= htmlspecialchars($current_status); ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="student_register_form.php?id=<?= $this_event_id; ?>" class="btn btn-register">
                                        <i class="fa-solid fa-plus"></i> REGISTER NOW
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state" style="grid-column:1/-1;background:rgba(255,255,255,0.5);backdrop-filter:blur(12px);border:3px solid var(--black);padding:60px 20px;">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <p>No active events available at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- My Registrations -->
            <div class="table-card">
                <div class="card-header">
                    <h3><i class="fa-regular fa-list"></i> My Registrations</h3>
                    <span style="font-size:0.75rem;font-weight:700;color:#666;">Registered Events</span>
                </div>
                <table>
                    <thead>
                        <tr>
                            <th style="width: 45%;">Event</th>
                            <th style="width: 25%;">Status</th>
                            <th style="width: 30%;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($my_registrations) > 0): ?>
                            <?php foreach ($my_registrations as $row_reg):
                                $reg_status = $row_reg['registration_status'];
                                $display_status = $reg_status;
                                if ($reg_status === 'WAITING' && !empty($row_reg['queue_position'])) {
                                    $display_status = "Waiting (Position: " . $row_reg['queue_position'] . ")";
                                }
                            ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row_reg['display_name'] ?? 'Untitled Event'); ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?= htmlspecialchars($reg_status); ?>">
                                            <?= htmlspecialchars($display_status); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-links">
                                            <?php if ($reg_status === 'CONFIRMED'): ?>
                                                <a href="generate_ticket.php?reg_id=<?= $row_reg['reg_pk']; ?>" 
                                                   target="_blank" 
                                                   class="action-link ticket">
                                                    <i class="fa-solid fa-ticket"></i> View Ticket
                                                </a>
                                            <?php endif; ?>
                                            
                                            <?php if ($has_reg_table): ?>
                                                <a href="student_cancel_reg.php?id=<?= $row_reg['reg_pk']; ?>" 
                                                   class="action-link cancel" 
                                                   onclick="return confirm('Are you sure you want to cancel this registration?')">
                                                    <i class="fa-solid fa-xmark"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">
                                    <div class="empty-state">
                                        <i class="fa-regular fa-circle"></i>
                                        <p>You have not registered for any events yet.</p>
                                    </div>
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