<?php
// module2/club.php - Admin Club Management
session_start();
include('../config.php');

// Check admin access (case-insensitive)
$session_role = strtolower(trim($_SESSION['role'] ?? ''));
if ($session_role !== 'admin') {
    header('Location: ../module1/login.php?error=Access denied! Admin only.');
    exit();
}

// Handle success message
$success_msg = $_GET['success'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Management | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        /* --- Root Variables for Branding --- */
        :root {
            --primary-blue: #005596;
            --white: #ffffff;
            --black: #000000;
            --sidebar-width: 320px;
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

        /* --- 2. Side Navigation --- */
        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        .sidebar {
            width: var(--sidebar-width);
            background: rgba(255, 255, 255, 0.8);
            border-right: 3px solid var(--black);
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
            color: var(--black);
            font-weight: 900;
            font-size: 1.1rem;
            text-transform: uppercase;
            border-top: 3px solid var(--black);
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

        .logout-item {
            border-bottom: 3px solid var(--black);
        }

        /* --- 3. Main Content Area --- */
        .content-view {
            flex: 1;
            padding: 60px;
            overflow-y: auto;
        }

        .page-title {
            font-size: 3.5rem;
            font-weight: 900;
            margin: 0;
            color: var(--black);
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

        /*--
        4. Success Message - Before
        .success { 
            background: #22c55e;
            color: white;
            padding: 15px 20px;
            border: 2px solid var(--black);
            margin-bottom: 20px;
            font-weight: 700;
        }--- */

        /**Success Message - After */
        .success {
            background: #22c55e;
            color: white;
            padding: 15px 20px;
            border: 2px solid var(--black);
            margin-bottom: 20px;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: opacity 0.4s ease;
        }

        .close-alert {
            background: none;
            border: none;
            color: white;
            font-size: 1.3rem;
            font-weight: 900;
            cursor: pointer;
            line-height: 1;
        }

        /* --- 5. Actions Bar --- */
        .actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 20px;
            flex-wrap: wrap;
        }

        .btn-add {
            background: var(--black);
            color: var(--white);
            padding: 14px 28px;
            border: 2px solid var(--black);
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-add:hover {
            background: #333;
        }

        .search-box {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .search-box input,
        .search-box select {
            padding: 12px 16px;
            border: 2px solid var(--black);
            font-weight: 700;
            background: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        .search-box input:focus,
        .search-box select:focus {
            outline: none;
            border-color: var(--primary-blue);
        }

        /* --- 6. Table UI --- */
        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            background: rgba(0, 0, 0, 0.05);
            padding: 22px;
            text-align: left;
            border-bottom: 3px solid var(--black);
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.9rem;
        }

        tbody td {
            padding: 20px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.2);
            font-weight: 700;
        }

        tbody tr:hover {
            background: rgba(0, 0, 0, 0.02);
        }

        .badge {
            padding: 6px 14px;
            border: 2px solid var(--black);
            font-size: 0.75rem;
            font-weight: 900;
            text-transform: uppercase;
            background: white;
            display: inline-block;
        }

        .badge.active {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }

        .badge.inactive {
            background: #ef4444;
            color: white;
            border-color: #ef4444;
        }

        .action-links {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .action-links a {
            text-decoration: none;
            padding: 6px 14px;
            font-size: 0.75rem;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid var(--black);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: white;
            color: var(--black);
            transition: all 0.2s ease;
        }

        .action-links a:hover {
            background: var(--black);
            color: var(--white);
        }

        .action-links a.delete-link {
            border-color: #dc2626;
            color: #dc2626;
        }

        .action-links a.delete-link:hover {
            background: #dc2626;
            color: white;
        }

        .action-links a.committee-link {
            border-color: #005596;
            color: #005596;
        }

        .action-links a.committee-link:hover {
            background: #005596;
            color: white;
        }

        .club-name-link {
            color: var(--black);
            text-decoration: none;
            font-weight: 900;
        }

        .club-name-link:hover {
            text-decoration: underline;
        }

        /* Logout link styling */
        .logout-link {
            border-bottom: 3px solid var(--black);
        }

        .logout-link .nav-link {
            color: #dc2626;
        }

        .logout-link .nav-link:hover {
            background: #fee2e2;
        }

        @media (max-width: 768px) {
            .actions {
                flex-direction: column;
                align-items: stretch;
            }
            .search-box {
                flex-direction: column;
            }
            .content-view {
                padding: 20px;
            }
            .page-title {
                font-size: 2rem;
            }
        }
    </style>
</head>

<body>

    <?php include '../includes/header_admin.php'; ?>

    <div class="dashboard-container">

        <?php include '../includes/sidebar_admin.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="content-view">
            <h1 class="page-title">CLUB MANAGEMENT</h1>
            <p class="breadcrumb">DASHBOARD / CLUB MANAGEMENT</p>
            <hr class="title-separator">

            <!-- Success Message - Before  
            <?php if ($success_msg == 'added'): ?>
                <div class="success">
                    <i class="fa-solid fa-check-circle"></i> Club added successfully!
                </div>
            <?php elseif ($success_msg == 'updated'): ?>
                <div class="success">
                    <i class="fa-solid fa-check-circle"></i> Club updated successfully!
                </div>
            <?php elseif ($success_msg == 'deleted'): ?>
                <div class="success">
                    <i class="fa-solid fa-check-circle"></i> Club deleted successfully!
                </div>
            <?php endif; ?>
            -->

            <!-- After-->
            <?php if (in_array($success_msg, ['added', 'updated', 'deleted'])): ?>
                <div class="success" id="successAlert">
                    <span>
                        <i class="fa-solid fa-check-circle"></i>
                        <?php
                        if ($success_msg === 'added') echo 'Club added successfully!';
                        elseif ($success_msg === 'updated') echo 'Club updated successfully!';
                        elseif ($success_msg === 'deleted') echo 'Club deleted successfully!';
                        ?>
                    </span>
                    <button type="button" class="close-alert" onclick="closeSuccessAlert()">&times;</button>
                </div>
            <?php endif; ?>
            <!-- Actions Bar -->
            <div class="actions">
                <a href="add_club.php" class="btn-add">
                    <i class="fa-solid fa-plus"></i> Add New Club
                </a>

                <div class="search-box">
                    <input type="text" placeholder="Search Club Name" id="searchInput" onkeyup="searchTable()">
                    <select id="statusFilter" onchange="searchTable()">
                        <option value="">All Statuses</option>
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <!-- Table -->
            <div class="table-card">
                <table id="clubTable">
                    <thead>
                        <tr>
                            <th>NO</th>
                            <th>CLUB NAME</th>
                            <th>DESCRIPTION</th>
                            <th>ADVISOR</th>
                            <th>STATUS</th>
                            <th>ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = mysqli_query($conn, "SELECT * FROM clubs ORDER BY club_id DESC");
                        $count = 1;

                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                $status_class = (strtolower($row['status'] ?? '') == 'active') ? 'active' : 'inactive';
                        ?>
                                <tr>
                                    <td><?= $count++ ?></td>
                                    <td>
                                        <a href="club_details.php?id=<?= $row['club_id'] ?>" class="club-name-link">
                                            <?= htmlspecialchars($row['club_name']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($row['description'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($row['advisor_name'] ?? 'N/A') ?></td>
                                    <td>
                                        <span class="badge <?= $status_class ?>">
                                            <?= strtoupper($row['status'] ?? 'ACTIVE') ?>
                                        </span>
                                    </td>
                                    <td class="action-links">
                                        <a href="edit_club.php?id=<?= $row['club_id'] ?>">
                                            <i class="fa-solid fa-pen-to-square"></i> Edit
                                        </a>
                                        <a href="delete_club.php?id=<?= $row['club_id'] ?>" class="delete-link"
                                           onclick="return confirm('Are you sure you want to delete this club?')">
                                            <i class="fa-solid fa-trash"></i> Delete
                                        </a>
                                        <a href="committee.php?id=<?= $row['club_id'] ?>" class="committee-link">
                                            <i class="fa-solid fa-user-tie"></i> Committee
                                        </a>
                                    </td>
                                </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 40px; color: #666;">
                                    <i class="fa-solid fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                                    No clubs found. Click "Add New Club" to create one.
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <script>
        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = document.getElementById('statusFilter');
            const table = document.getElementById('clubTable');
            const tr = table.getElementsByTagName('tr');

            const searchValue = input.value.toLowerCase();
            const statusValue = filter.value.toLowerCase();

            for (let i = 1; i < tr.length; i++) {
                const tdName = tr[i].getElementsByTagName('td')[1];
                const tdStatus = tr[i].getElementsByTagName('td')[4];

                if (tdName && tdStatus) {
                    const nameMatch = tdName.textContent.toLowerCase().includes(searchValue);
                    const statusMatch = statusValue === '' || tdStatus.textContent.trim().toLowerCase() === statusValue;

                    tr[i].style.display = (nameMatch && statusMatch) ? '' : 'none';
                }
            }
        }
        function closeSuccessAlert() {
            const alertBox = document.getElementById('successAlert');
            if (alertBox) {
                alertBox.style.opacity = '0';
                setTimeout(() => alertBox.remove(), 400);
            }
            if (window.history.replaceState) {
                const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('successAlert')) {
                setTimeout(closeSuccessAlert, 3500);
        }
    });
    </script>

</body>
</html>