<?php
session_start();

include "../config.php";

// ==========================================
// ADMIN ACCESS CHECK
// ==========================================
if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../module1/login.php");
    exit();
}

// ==========================================
// LOGOUT
// ==========================================
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();

    header("Location: ../module1/login.php");
    exit();
}

// ==========================================
// DATABASE STATISTICS
// ==========================================
function getCount($conn, $table) {
    $allowedTables = [
        "users",
        "clubs",
        "events",
        "attendance"
    ];

    if (!in_array($table, $allowedTables)) {
        return 0;
    }

    $sql = "SELECT COUNT(*) AS total FROM `$table`";
    $result = mysqli_query($conn, $sql);

    if ($result) {
        $row = mysqli_fetch_assoc($result);
        return $row['total'];
    }

    return 0;
}

$totalUsers = getCount($conn, "users");
$totalClubs = getCount($conn, "clubs");
$totalEvents = getCount($conn, "events");
$totalAttendance = getCount($conn, "attendance");

// ==========================================
// USER ROLE STATISTICS
// ==========================================
$adminCount = 0;
$committeeCount = 0;
$studentCount = 0;

$sql = "SELECT role, COUNT(*) AS total
        FROM users
        GROUP BY role";

$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $role = strtolower(trim($row['role']));

        if ($role == "admin") {
            $adminCount = $row['total'];
        } elseif ($role == "committee") {
            $committeeCount = $row['total'];
        } elseif (
            $role == "undergraduate" ||
            $role == "postgraduate" ||
            $role == "student"
        ) {
            $studentCount += $row['total'];
        }
    }
}

// ==========================================
// ADMIN NAME
// ==========================================
$adminName = $_SESSION['name']
    ?? $_SESSION['full_name']
    ?? $_SESSION['username']
    ?? "Administrator";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | FK SCEMS</title>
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

        /* --- Top Header --- */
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

        /* --- Layout Container --- */
        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* --- Main Content --- */
        .main-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
            min-width: 0;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 900;
            margin: 0;
            color: #000;
            text-transform: uppercase;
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

        /* --- Statistics Grid --- */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 2px solid #000;
            padding: 25px;
            text-align: center;
            transition: transform 0.2s ease;
        }

        .card:hover {
            transform: translateY(-3px);
        }

        .card h3 {
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            color: #4b5563;
            margin-bottom: 12px;
        }

        .card .number {
            font-size: 2.5rem;
            font-weight: 900;
            color: #000;
        }

        /* --- Sections --- */
        .section {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            padding: 25px;
            margin-bottom: 25px;
        }

        .section h2 {
            color: #000;
            margin-bottom: 20px;
            font-size: 1.3rem;
            font-weight: 900;
            text-transform: uppercase;
            padding-bottom: 10px;
            border-bottom: 3px solid #000;
        }

        .role-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .role-box {
            background: rgba(255, 255, 255, 0.75);
            border: 2px solid #000;
            padding: 20px;
            text-align: center;
        }

        .role-box h3 {
            color: #374151;
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .role-box p {
            color: #000;
            font-size: 2rem;
            font-weight: 900;
        }

        /* --- Quick Links --- */
        .quick-links {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }

        .quick-links a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #000;
            color: #fff;
            text-decoration: none;
            padding: 12px 22px;
            border: 2px solid #000;
            font-weight: 900;
            font-size: 0.85rem;
            text-transform: uppercase;
            transition: 0.2s;
        }

        .quick-links a:hover {
            background: #fff;
            color: #000;
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: #000;
            font-weight: 700;
            font-size: 0.85rem;
        }

        /* --- Responsive --- */
        @media (max-width: 1000px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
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

            .stats,
            .role-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <?php
    if (file_exists('../includes/header_admin.php')) {
        include '../includes/header_admin.php';
    } else {
    ?>
        <header class="admin-header">
            <div class="header-left">
                <span class="system-name">FK SCEMS</span>
            </div>
            <div class="header-right">
                <div class="admin-pill">
                    <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                    <span><?php echo htmlspecialchars($adminName); ?></span>
                </div>
            </div>
        </header>
    <?php } ?>

    <div class="dashboard-container">

        <!-- SHARED ADMIN SIDEBAR -->
        <?php include '../includes/sidebar_admin.php'; ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <h1 class="page-title">Dashboard Overview</h1>
            <p class="breadcrumb">FK SCEMS / ADMINISTRATOR / DASHBOARD</p>
            <hr class="title-separator">

            <!-- STATISTICS -->
            <div class="stats">
                <div class="card">
                    <h3>Total Users</h3>
                    <div class="number"><?php echo $totalUsers; ?></div>
                </div>

                <div class="card">
                    <h3>Total Clubs</h3>
                    <div class="number"><?php echo $totalClubs; ?></div>
                </div>

                <div class="card">
                    <h3>Total Events</h3>
                    <div class="number"><?php echo $totalEvents; ?></div>
                </div>

                <div class="card">
                    <h3>Total Attendance Records</h3>
                    <div class="number"><?php echo $totalAttendance; ?></div>
                </div>
            </div>

            <!-- ROLE SUMMARY -->
            <div class="section">
                <h2>User Role Statistics</h2>
                <div class="role-grid">
                    <div class="role-box">
                        <h3>Administrators</h3>
                        <p><?php echo $adminCount; ?></p>
                    </div>

                    <div class="role-box">
                        <h3>Committee Members</h3>
                        <p><?php echo $committeeCount; ?></p>
                    </div>

                    <div class="role-box">
                        <h3>Students</h3>
                        <p><?php echo $studentCount; ?></p>
                    </div>
                </div>
            </div>

            <!-- QUICK ACCESS -->
            <div class="section">
                <h2>Quick Access</h2>
                <div class="quick-links">
                    <a href="../module4/index.php">
                        <i class="fa-solid fa-clipboard-user"></i> Attendance Management
                    </a>

                    <a href="../module4/participation_points.php">
                        <i class="fa-solid fa-star"></i> Participation Points
                    </a>

                    <a href="../module4/event_reports.php">
                        <i class="fa-solid fa-file-invoice"></i> Event Reports
                    </a>
                </div>
            </div>

            <!-- FOOTER -->
            <div class="footer">
                FK Student Club &amp; Event Management System<br>
                Universiti Malaysia Pahang Al-Sultan Abdullah
            </div>

        </main>

    </div>

</body>

</html>