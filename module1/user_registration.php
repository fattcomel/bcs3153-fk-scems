<?php
// user_registration.php
session_start();
include('../config.php');

// ==========================================
// ACCESS CONTROL - Admin only (case-insensitive)
// ==========================================
if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header('Location: ../module1/login.php');
    exit();
}

// ==========================================
// HANDLE DELETE REQUEST
// ==========================================
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);

    // Check if user exists before deleting
    $check_query = "SELECT user_id FROM users WHERE user_id = $delete_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if ($check_result && mysqli_num_rows($check_result) > 0) {
        if ($delete_id === intval($_SESSION['user_id'] ?? 0)) {
            $_SESSION['error'] = "You cannot delete your own logged-in account!";
        } else {
            $delete_query = "DELETE FROM users WHERE user_id = $delete_id";
            
            if (mysqli_query($conn, $delete_query)) {
                $_SESSION['success'] = "User deleted successfully!";
            } else {
                $_SESSION['error'] = "Error deleting record: " . mysqli_error($conn);
            }
        }
    } else {
        $_SESSION['error'] = "User not found!";
    }
    
    header("Location: user_registration.php");
    exit();
}

// ==========================================
// HANDLE BULK DELETE (if implemented)
// ==========================================
if (isset($_POST['delete_selected']) && isset($_POST['selected_users'])) {
    $selected = array_map('intval', $_POST['selected_users']);
    $ids = implode(",", $selected);
    
    $delete_query = "DELETE FROM users WHERE user_id IN ($ids)";
    
    if (mysqli_query($conn, $delete_query)) {
        $_SESSION['success'] = "Selected users deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting records: " . mysqli_error($conn);
    }
    
    header("Location: user_registration.php");
    exit();
}

// ==========================================
// GET FILTERS
// ==========================================
$filter_role = isset($_GET['role']) ? strtolower(mysqli_real_escape_string($conn, trim($_GET['role']))) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, trim($_GET['search'])) : '';

// ==========================================
// BUILD QUERY WITH FILTERS
// ==========================================
$query = "SELECT * FROM users WHERE 1=1";

if ($filter_role !== '') {
    $query .= " AND LOWER(role) = '$filter_role'";
}

if ($search !== '') {
    $query .= " AND (name LIKE '%$search%' 
              OR email LIKE '%$search%' 
              OR CAST(user_id AS CHAR) LIKE '%$search%')";
}

$query .= " ORDER BY user_id DESC";
$result = mysqli_query($conn, $query);

// ==========================================
// GET STATS (Matched to fk_scems schema)
// ==========================================
$total_users_query = "SELECT COUNT(*) as total FROM users";
$total_users_result = mysqli_query($conn, $total_users_query);
$total_users = mysqli_fetch_assoc($total_users_result)['total'] ?? 0;

$committee_count_query = "SELECT COUNT(*) as total FROM users WHERE LOWER(role) = 'committee'";
$committee_count_result = mysqli_query($conn, $committee_count_query);
$committee_count = mysqli_fetch_assoc($committee_count_result)['total'] ?? 0;

$admin_count_query = "SELECT COUNT(*) as total FROM users WHERE LOWER(role) = 'admin'";
$admin_count_result = mysqli_query($conn, $admin_count_query);
$admin_count = mysqli_fetch_assoc($admin_count_result)['total'] ?? 0;

$student_count_query = "SELECT COUNT(*) as total FROM users WHERE LOWER(role) = 'student'";
$student_count_result = mysqli_query($conn, $student_count_query);
$student_count = mysqli_fetch_assoc($student_count_result)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | FK SCEMS</title>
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
        .admin-header {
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

        .profile-trigger {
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

        /* --- 4. Stats Grid --- */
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

        .stat-card .stat-number {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--black);
        }

        .stat-card .stat-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 5px;
        }

        .stat-card .stat-icon {
            font-size: 2rem;
            float: right;
            opacity: 0.6;
        }

        /* --- 5. Alert Messages --- */
        .alert {
            padding: 15px 20px;
            border: 3px solid var(--black);
            margin-bottom: 20px;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #dcfce7;
            color: #166534;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }

        /* --- 6. Filter Section --- */
        .filter-section {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 20px 25px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-section label {
            font-weight: 900;
            font-size: 0.85rem;
            color: var(--black);
            text-transform: uppercase;
        }

        .filter-section select,
        .filter-section input {
            padding: 10px 16px;
            border: 2px solid var(--black);
            font-weight: 700;
            background: rgba(255, 255, 255, 0.8);
            font-size: 0.9rem;
        }

        .filter-section select:focus,
        .filter-section input:focus {
            outline: none;
            border-color: var(--primary-blue);
        }

        .btn-apply {
            padding: 10px 24px;
            background: var(--black);
            color: white;
            border: none;
            font-weight: 900;
            cursor: pointer;
            text-transform: uppercase;
            transition: background 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-apply:hover {
            background: #333;
        }

        .btn-reset {
            padding: 10px 24px;
            background: white;
            color: var(--black);
            border: 2px solid var(--black);
            font-weight: 900;
            cursor: pointer;
            text-transform: uppercase;
            transition: background 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-reset:hover {
            background: #f0f0f0;
        }

        /* --- 7. Table Card --- */
        .table-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 25px;
            overflow-x: auto;
        }

        .table-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 3px solid var(--black);
            flex-wrap: wrap;
            gap: 10px;
        }

        .table-card .card-header h3 {
            font-size: 1.1rem;
            font-weight: 900;
            color: var(--black);
        }

        .table-card .card-header h3 i {
            margin-right: 8px;
        }

        .btn-add-user {
            padding: 10px 24px;
            background: var(--black);
            color: white;
            border: none;
            font-weight: 900;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            transition: background 0.3s ease;
            font-size: 0.8rem;
        }

        .btn-add-user:hover {
            background: #333;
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

        .role-pill {
            padding: 4px 14px;
            border: 2px solid var(--black);
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            display: inline-block;
        }

        .role-admin { background: #dbeafe; border-color: #1a56db; color: #1a56db; }
        .role-committee { background: #dcfce7; border-color: #166534; color: #166534; }
        .role-student { background: #fef3c7; border-color: #92400e; color: #92400e; }

        .action-container {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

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

        .btn-edit {
            border-color: #1a73e8;
            color: #1a73e8;
        }

        .btn-edit:hover {
            background: #1a73e8;
            color: white;
        }

        .btn-delete {
            border-color: #dc2626;
            color: #dc2626;
        }

        .btn-delete:hover {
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
            font-size: 3rem;
            display: block;
            margin-bottom: 15px;
            color: #999;
        }

        .empty-state a {
            color: var(--black);
            font-weight: 900;
        }

        .empty-state a:hover {
            text-decoration: underline;
        }

        /* --- 8. Responsive --- */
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
            .filter-section {
                flex-direction: column;
                align-items: stretch;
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
            .action-container {
                flex-direction: column;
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

    <!-- HEADER -->
    <header class="admin-header">
        <div class="header-left">
            <img src="../assets/logo.png" alt="UMP Logo" class="header-logo">
            <span class="dots-separator">• • •</span>
            <span class="system-name">FK SCEMS</span>
        </div>
        <div class="header-right">
            <i class="fa-regular fa-bell icon-btn"></i>
            <div class="profile-container">
                <div class="profile-trigger" onclick="toggleDropdown()">
                    <div class="avatar-circle">
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <span class="admin-label">
                        <?= htmlspecialchars($_SESSION['name'] ?? ($_SESSION['full_name'] ?? 'Admin')); ?>
                    </span>
                    <i class="fa-solid fa-chevron-down" style="font-size:0.7rem;"></i>
                </div>
                <div class="dropdown-menu" id="profileDropdown">
                    <a href="profile.php"><i class="fa-regular fa-user"></i> My Profile</a>
                    <a href="settings.php"><i class="fa-regular fa-gear"></i> Settings</a>
                    <a href="../module1/logout.php"><i class="fa-solid fa-right-from-bracket"></i> Log Out</a>
                </div>
            </div>
        </div>
    </header>

    <!-- DASHBOARD WRAPPER -->
    <div class="dashboard-wrapper">

        <!-- SIDEBAR -->
        <?php include '../includes/sidebar_admin.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fa-solid fa-users"></i> USER MANAGEMENT</h1>
                    <p class="breadcrumb">DASHBOARD / USER MANAGEMENT</p>
                </div>
                <div class="last-updated">
                    <i class="fa-regular fa-clock"></i> Last updated: <?= date('d/m/Y h:i A'); ?>
                </div>
            </div>
            <hr class="title-separator">

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-icon"><i class="fa-regular fa-users"></i></span>
                    <div class="stat-number"><?= $total_users; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon"><i class="fa-regular fa-user-tie"></i></span>
                    <div class="stat-number"><?= $committee_count; ?></div>
                    <div class="stat-label">Committee Members</div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon"><i class="fa-solid fa-user-shield"></i></span>
                    <div class="stat-number"><?= $admin_count; ?></div>
                    <div class="stat-label">Administrators</div>
                </div>
                <div class="stat-card">
                    <span class="stat-icon"><i class="fa-regular fa-user-graduate"></i></span>
                    <div class="stat-number"><?= $student_count; ?></div>
                    <div class="stat-label">Students</div>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Filter Section -->
            <div class="filter-section">
                <label><i class="fa-solid fa-sliders"></i> Filters:</label>
                <form method="GET" action="" style="display:contents; gap:10px; flex-wrap:wrap; align-items:center; width:100%;">
                    <select name="role">
                        <option value="">All Roles</option>
                        <option value="admin" <?= $filter_role == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="committee" <?= $filter_role == 'committee' ? 'selected' : ''; ?>>Committee</option>
                        <option value="student" <?= $filter_role == 'student' ? 'selected' : ''; ?>>Student</option>
                    </select>
                    <input type="text" name="search" placeholder="Search by name, email, or ID..." value="<?= htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-apply"><i class="fa-solid fa-filter"></i> Apply</button>
                    <a href="user_registration.php" class="btn-reset"><i class="fa-solid fa-times"></i> Reset</a>
                </form>
            </div>

            <!-- Table Card -->
            <div class="table-card">
                <div class="card-header">
                    <h3><i class="fa-regular fa-list"></i> Registered Users</h3>
                    <a href="add_user.php" class="btn-add-user">
                        <i class="fa-solid fa-plus"></i> Add New User
                    </a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <?php $roleLower = strtolower($row['role']); ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($row['user_id']); ?></strong></td>
                                    <td><?= htmlspecialchars($row['name']); ?></td>
                                    <td><?= htmlspecialchars($row['email']); ?></td>
                                    <td>
                                        <span class="role-pill role-<?= htmlspecialchars($roleLower); ?>">
                                            <?= strtoupper(htmlspecialchars($row['role'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-container">
                                            <a href="edit_user.php?id=<?= htmlspecialchars($row['user_id']); ?>" 
                                               class="btn-action btn-edit" title="Edit User">
                                                <i class="fa-solid fa-pen"></i> Edit
                                            </a>
                                            <a href="?delete_id=<?= htmlspecialchars($row['user_id']); ?>" 
                                               class="btn-action btn-delete" title="Delete User"
                                               onclick="return confirm('Are you sure you want to delete user <?= htmlspecialchars($row['name']); ?>? This action cannot be undone!');">
                                                <i class="fa-solid fa-trash"></i> Delete
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <i class="fa-regular fa-users-slash"></i>
                                        <h3>No Users Found</h3>
                                        <p>Try adjusting your filters or <a href="add_user.php">add a new user</a>.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <!-- ==========================================
         SCRIPTS
    ========================================== -->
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