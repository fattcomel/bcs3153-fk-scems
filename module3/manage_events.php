<?php
session_start();
include('../config.php');

// ==========================================
// ✅ ALLOW BOTH ADMIN AND COMMITTEE
// ==========================================
if (
    !isset($_SESSION['role']) ||
    !in_array(strtolower($_SESSION['role']), ['admin', 'committee'])
) {
    echo "<script>alert('Access denied! Only Admin and Committee can access.');</script>";
    exit();
}

$role = strtolower($_SESSION['role']);

// ==========================================
// GET EVENTS FROM DATABASE
// ==========================================
$query = "SELECT e.*, c.club_name 
          FROM events e 
          LEFT JOIN clubs c ON e.club_id = c.club_id 
          ORDER BY e.event_id DESC";

$result = mysqli_query($conn, $query);
$total_entries = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management | FK SCEMS</title>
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

        /* Sidebar styles - keep these for the sidebar to work */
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
            padding: 60px;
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
            margin-bottom: 30px;
            width: 100%;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 900;
            margin: 20px 0 15px 0;
            color: #000;
        }

        /* --- 4. Table --- */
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
            padding: 18px 20px;
            text-align: left;
            border-bottom: 3px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.8rem;
        }

        tbody td {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.15);
            font-weight: 700;
        }

        tbody tr:hover {
            background: rgba(0, 0, 0, 0.03);
        }

        .status-badge {
            padding: 6px 14px;
            border: 2px solid #000;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-ACTIVE {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }

        .status-DRAFT {
            background: #eab308;
            color: white;
            border-color: #eab308;
        }

        .status-CANCELLED {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
        }

        .status-COMPLETED {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .action-links {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .btn-action {
            text-decoration: none;
            padding: 6px 12px;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid #000;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: white;
            color: #000;
            transition: all 0.2s ease;
        }

        .btn-action:hover {
            background: #000;
            color: white;
        }

        .btn-approve {
            border-color: #22c55e;
            color: #22c55e;
        }

        .btn-approve:hover {
            background: #22c55e;
            color: white;
        }

        .btn-reject {
            border-color: #ef4444;
            color: #ef4444;
        }

        .btn-reject:hover {
            background: #ef4444;
            color: white;
        }

        .btn-view {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        .btn-view:hover {
            background: #3b82f6;
            color: white;
        }

        .btn-edit {
            border-color: #8b5cf6;
            color: #8b5cf6;
        }

        .btn-edit:hover {
            background: #8b5cf6;
            color: white;
        }

        .processed-text {
            color: #6b7280;
            font-weight: 700;
            font-size: 0.8rem;
        }

        .entries-info {
            margin-top: 20px;
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 700;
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

        /* --- 5. Add Event Button --- */
        .actions-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .btn-add {
            background: #000;
            color: white;
            padding: 12px 24px;
            border: none;
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }

        .btn-add:hover {
            background: #333;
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

            .actions-bar {
                flex-direction: column;
                align-items: stretch;
            }

            th,
            td {
                padding: 10px;
                font-size: 11px;
            }

            .action-links {
                flex-direction: column;
                gap: 5px;
            }
        }
    </style>

</head>

<body>

    <!-- ========================================== -->
    <!-- HEADER BASED ON ROLE                       -->
    <!-- ========================================== -->
    <?php if ($role === 'admin'): ?>
        <?php include '../includes/header_admin.php'; ?>
    <?php else: ?>
        <?php include '../includes/header_committee.php'; ?>
    <?php endif; ?>

    <div class="dashboard-container">

        <!-- ========================================= -->
        <!-- DYNAMIC SIDEBAR - BASED ON ROLE -->
        <!-- ========================================= -->
        <?php if ($role === 'admin'): ?>
            <?php include '../includes/sidebar_admin.php'; ?>
        <?php else: ?>
            <?php include '../includes/sidebar_committee.php'; ?>
        <?php endif; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <h1 class="page-title">EVENT MANAGEMENT</h1>
            <p class="breadcrumb">DASHBOARD / EVENT MANAGEMENT (<?php echo strtoupper($role); ?> PLATFORM)</p>
            <hr class="title-separator">

            <!-- Actions Bar -->
            <div class="actions-bar">
                <a href="create_event.php" class="btn-add">
                    <i class="fa-solid fa-plus"></i> Create New Event
                </a>
            </div>

            <!-- Table -->
            <div class="table-card">
                <table>
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>EVENT NAME</th>
                            <th>DATE</th>
                            <th>VENUE</th>
                            <th>MAX PARTICIPANTS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if ($total_entries > 0) {
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($result)) {
                                ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td><?= htmlspecialchars($row['title']); ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['event_date'])); ?></td>
                                    <td><?= htmlspecialchars($row['venue'] ?? 'N/A'); ?></td>
                                    <td><?= htmlspecialchars($row['max_participants'] ?? 'N/A'); ?></td>
                                </tr>
                                <?php
                            }
                        } else {
                            echo "<tr><td colspan='5' class='empty-row'>
                                    <i class='fa-solid fa-calendar-xmark'></i>
                                    No events found. Click 'Create New Event' to get started.
                                  </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="entries-info">
                <i class="fa-solid fa-list"></i> Showing <?= $total_entries > 0 ? 1 : 0; ?> to <?= $total_entries; ?> of <?= $total_entries; ?> entries
            </div>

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
    </script>

</body>
</html>