<?php
session_start();
include '../config.php';

// Allow Admin and Committee to access Attendance Management
if (
    !isset($_SESSION['role']) ||
    !in_array(strtolower($_SESSION['role']), ['admin', 'committee'])
) {
    echo "<script>alert('Access denied! Only Admin and Committee can access.');</script>";
    exit();
}

// Display logged-in user's role and name
$role = strtolower($_SESSION['role']);
$userRole = ucfirst($role);
$userName = $_SESSION['name'] ?? $userRole;

// Retrieve events along with actual recorded attendance count from database
$sql = "SELECT e.*,
               COUNT(a.attendance_id) AS recorded_count
        FROM events e
        LEFT JOIN attendance a ON e.event_id = a.event_id
        GROUP BY e.event_id
        ORDER BY e.event_date DESC";
$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Database error: " . mysqli_error($conn));
}

// Store events in an array so both the filter dropdown and table can use them
$events = [];
while ($row = mysqli_fetch_assoc($result)) {
    $events[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management | FK SCEMS</title>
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

        /* --- Filter Section --- */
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

        .filter-section input,
        .filter-section select {
            padding: 10px 14px;
            border: 2px solid #000;
            background: rgba(255, 255, 255, 0.85);
            font-weight: 700;
            font-size: 0.9rem;
            width: 210px;
        }

        .filter-section input:focus,
        .filter-section select:focus {
            outline: none;
            border-color: #005596;
        }

        .scan-btn {
            background: #000;
            color: #fff;
            border: 2px solid #000;
            padding: 10px 24px;
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: 0.2s;
        }

        .scan-btn:hover {
            background: #333;
        }

        /* --- Table --- */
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
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.15);
            font-weight: 700;
            font-size: 0.9rem;
        }

        tbody td.text-left {
            text-align: left;
        }

        tbody tr:hover {
            background: rgba(0, 0, 0, 0.03);
        }

        .recorded-badge {
            padding: 4px 12px;
            font-size: 0.7rem;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid #000;
            display: inline-block;
        }

        .recorded-yes {
            border-color: #22c55e;
            color: #22c55e;
        }

        .recorded-no {
            border-color: #ef4444;
            color: #ef4444;
        }

        .take-btn {
            padding: 8px 16px;
            border: 2px solid #000;
            background: #fff;
            color: #000;
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            font-size: 0.75rem;
            transition: 0.2s;
        }

        .take-btn:hover {
            background: #000;
            color: #fff;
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

            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-section input,
            .filter-section select {
                width: 100%;
            }

            th,
            td {
                padding: 10px;
                font-size: 11px;
            }
        }
    </style>
</head>

<body>

    <!-- TOP HEADER -->
    <?php
    $header_file = ($role === 'admin') ? '../includes/header_admin.php' : '../includes/header_committee.php';
    if (file_exists($header_file)) {
        include $header_file;
    } else {
    ?>
        <header class="admin-header">
            <div class="header-left">
                <span class="system-name">FK SCEMS</span>
            </div>
            <div class="header-right">
                <div class="admin-pill">
                    <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                    <span><?php echo htmlspecialchars($userName . ' (' . $userRole . ')'); ?></span>
                </div>
            </div>
        </header>
    <?php } ?>

    <div class="dashboard-container">

        <!-- SHARED SIDEBAR -->
        <?php
        $sidebar_file = ($role === 'admin') ? '../includes/sidebar_admin.php' : '../includes/sidebar_committee.php';
        if (file_exists($sidebar_file)) {
            include $sidebar_file;
        } else {
            include '../includes/sidebar_admin.php';
        }
        ?>

        <!-- MAIN CONTENT -->
        <main class="main-content">

            <h1 class="page-title">Attendance Management</h1>
            <p class="breadcrumb">DASHBOARD / ATTENDANCE</p>
            <hr class="title-separator">

            <!-- FILTER -->
            <div class="filter-section">
                <input type="text" id="searchInput" placeholder="Search event name" onkeyup="filterEvents()">

                <select id="eventSelect" onchange="filterEvents()">
                    <option value="">All Events</option>
                    <?php foreach ($events as $ev): ?>
                        <option value="<?php echo htmlspecialchars(strtolower($ev['title'] ?? '')); ?>">
                            <?php echo htmlspecialchars($ev['title'] ?? ''); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="date" id="dateFilter" onchange="filterEvents()">

                <a href="scan_qr.php" style="text-decoration: none;">
                    <button class="scan-btn" type="button">
                        <i class="fa-solid fa-qrcode"></i> SCAN QR
                    </button>
                </a>
            </div>

            <!-- TABLE -->
            <div class="table-card">
                <table id="attendanceTable">
                    <thead>
                        <tr>
                            <th>NO.</th>
                            <th class="text-left">EVENT NAME</th>
                            <th>DATE</th>
                            <th>VENUE</th>
                            <th>MAX PARTICIPANTS</th>
                            <th>ATTENDANCE RECORDED</th>
                            <th>ACTIONS</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $number = 1;

                        if (count($events) > 0) {
                            foreach ($events as $row) {
                                $rawDate = !empty($row['event_date']) ? date('Y-m-d', strtotime($row['event_date'])) : '';
                                $displayDate = !empty($row['event_date']) ? date('d/m/Y h:i A', strtotime($row['event_date'])) : 'N/A';
                                $hasAttendance = ($row['recorded_count'] > 0);
                        ?>
                                <tr data-date="<?php echo $rawDate; ?>">
                                    <td><?php echo $number; ?></td>
                                    <td class="text-left"><?php echo htmlspecialchars($row['title'] ?? ''); ?></td>
                                    <td><?php echo $displayDate; ?></td>
                                    <td><?php echo htmlspecialchars($row['venue'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['max_participants'] ?? '0'); ?></td>
                                    <td>
                                        <span class="recorded-badge <?php echo $hasAttendance ? 'recorded-yes' : 'recorded-no'; ?>">
                                            <?php echo $hasAttendance ? 'YES (' . $row['recorded_count'] . ')' : 'NO'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="take_attendance.php?event_id=<?php echo urlencode($row['event_id']); ?>">
                                            <button class="take-btn" type="button">
                                                TAKE ATTENDANCE
                                            </button>
                                        </a>
                                    </td>
                                </tr>
                        <?php
                                $number++;
                            }
                        } else {
                        ?>
                            <tr class="empty-row">
                                <td colspan="7">
                                    <i class="fa-solid fa-calendar-xmark"></i>
                                    No events available.
                                </td>
                            </tr>
                        <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </main>

    </div>

    <script>
        function filterEvents() {
            const searchValue = document.getElementById('searchInput').value.toLowerCase();
            const selectValue = document.getElementById('eventSelect').value.toLowerCase();
            const dateValue = document.getElementById('dateFilter').value;
            const rows = document.querySelectorAll('#attendanceTable tbody tr');

            rows.forEach(row => {
                if (row.classList.contains('empty-row')) return;

                const eventName = row.cells[1].textContent.trim().toLowerCase();
                const rowDate = row.getAttribute('data-date');

                const matchesSearch = eventName.includes(searchValue);
                const matchesSelect = selectValue === '' || eventName === selectValue;
                const matchesDate = dateValue === '' || rowDate === dateValue;

                row.style.display = (matchesSearch && matchesSelect && matchesDate) ? '' : 'none';
            });
        }
    </script>

</body>
</html>