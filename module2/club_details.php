<?php
session_start();
include('../module3/db_conn.php');

// ==========================================
// ACCESS CONTROL - Student only (FIXED)
// ==========================================
if (
    !isset($_SESSION['role']) ||
    ($_SESSION['role'] != 'Undergraduate' &&
        $_SESSION['role'] != 'Postgraduate' &&
        $_SESSION['role'] != 'Admin' &&
        $_SESSION['role'] != 'Committee')
) {
    echo "<script>alert('Access denied! Student only.');</script>";
    exit();
}

// ==========================================
// GET CLUB ID
// ==========================================
if (!isset($_GET['id'])) {
    header("Location: ../module3/student_dashboard.php");
    exit();
}

$club_id = mysqli_real_escape_string($conn, $_GET['id']);

// ==========================================
// GET CLUB DATA
// ==========================================
$query = "SELECT * FROM clubs WHERE id='$club_id'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    echo "Club not found";
    exit();
}

$club = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Details | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* ===== RESET & GLOBAL ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(rgba(255,255,255,0.3), rgba(255,255,255,0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
            padding: 40px 20px;
        }

        /* ===== CARD (matching committee.php) ===== */
        .detail-card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            padding: 35px 40px;
            border-radius: 0; /* sharp corners to match */
            max-width: 900px;
            width: 100%;
            box-shadow: none;
        }

        .detail-card h1 {
            margin-top: 0;
            font-size: 2rem;
            font-weight: 900;
            border-bottom: 3px solid #000;
            padding-bottom: 15px;
            color: #000;
        }
        .detail-card h1 i {
            color: #000;
            margin-right: 12px;
        }

        .info-row {
            margin-bottom: 24px;
        }

        .label {
            font-weight: 900;
            color: #333;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
            display: block;
            margin-bottom: 4px;
        }
        .label i {
            margin-right: 6px;
        }

        .value {
            font-size: 1.1rem;
            font-weight: 700;
            color: #000;
            padding: 6px 0;
        }

        .status {
            display: inline-block;
            padding: 6px 18px;
            border: 2px solid #000;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
            background: #dcfce7;
            color: #166534;
        }
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }

        /* ===== COMMITTEE SECTION ===== */
        .committee-section {
            margin-top: 30px;
            border-top: 3px solid #000;
            padding-top: 25px;
        }

        .committee-section h3 {
            font-weight: 900;
            font-size: 1.2rem;
            color: #000;
            margin-bottom: 18px;
        }
        .committee-section h3 i {
            margin-right: 10px;
        }

        .committee-section table {
            width: 100%;
            border-collapse: collapse;
        }

        .committee-section th {
            background: #000;
            color: #fff;
            padding: 12px 15px;
            text-align: left;
            font-weight: 900;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }

        .committee-section td {
            padding: 12px 15px;
            border-bottom: 2px solid rgba(0,0,0,0.15);
            font-weight: 600;
            color: #000;
        }

        .committee-section tr:hover td {
            background: rgba(0,0,0,0.03);
        }

        .empty-committee {
            text-align: center;
            padding: 30px !important;
            color: #666;
            font-weight: 700;
        }
        .empty-committee i {
            display: block;
            font-size: 2rem;
            margin-bottom: 8px;
            color: #999;
        }

        /* ===== BUTTON (matching committee.php) ===== */
        .back-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 28px;
            background: #000;
            color: #fff;
            text-decoration: none;
            border: none;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.85rem;
            transition: background 0.2s ease;
            border-radius: 0;
        }
        .back-btn:hover {
            background: #333;
        }
        .back-btn i {
            margin-right: 10px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            body { padding: 20px; }
            .detail-card { padding: 20px; }
            .detail-card h1 { font-size: 1.5rem; }
            .committee-section table { font-size: 0.85rem; }
            .committee-section th,
            .committee-section td { padding: 8px 10px; }
        }
        @media (max-width: 480px) {
            body { padding: 12px; }
            .detail-card { padding: 15px; }
            .detail-card h1 { font-size: 1.2rem; padding-bottom: 10px; }
            .value { font-size: 1rem; }
        }
    </style>
</head>
<body>

    <!-- ===== CARD ONLY – NO HEADER, NO SIDEBAR ===== -->
    <div class="detail-card">
        <h1>
            <i class="fa-solid fa-building"></i>
            <?= htmlspecialchars($club['name']); ?>
        </h1>

        <div class="info-row">
            <span class="label"><i class="fa-regular fa-folder"></i> Category</span>
            <div class="value"><?= htmlspecialchars($club['category'] ?? 'N/A'); ?></div>
        </div>

        <div class="info-row">
            <span class="label"><i class="fa-regular fa-user"></i> Advisor</span>
            <div class="value"><?= htmlspecialchars($club['advisor'] ?? 'N/A'); ?></div>
        </div>

        <div class="info-row">
            <span class="label"><i class="fa-regular fa-align-left"></i> Description</span>
            <div class="value"><?= htmlspecialchars($club['description'] ?? 'No description available.'); ?></div>
        </div>

        <div class="info-row">
            <span class="label"><i class="fa-regular fa-circle"></i> Status</span>
            <div class="status <?= strtolower($club['status'] ?? 'Active') == 'inactive' ? 'status-inactive' : ''; ?>">
                <?= htmlspecialchars($club['status'] ?? 'Active'); ?>
            </div>
        </div>

        <!-- Committee Members -->
        <?php
        $committee_query = "SELECT * FROM committee WHERE club_id='$club_id'";
        $committee_result = mysqli_query($conn, $committee_query);
        ?>

        <div class="committee-section">
            <h3><i class="fa-solid fa-user-tie"></i> Committee Members</h3>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($committee_result) > 0): ?>
                        <?php $count = 1; while ($member = mysqli_fetch_assoc($committee_result)): ?>
                            <tr>
                                <td><?= $count++; ?></td>
                                <td><?= htmlspecialchars($member['name']); ?></td>
                                <td><?= htmlspecialchars($member['position']); ?></td>
                                <td><?= htmlspecialchars($member['email']); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty-committee">
                                <i class="fa-regular fa-users"></i>
                                No committee members assigned
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Back Button (role‑based dashboard link) -->
        <?php
        if ($_SESSION['role'] == 'Admin') {
            $dashboard_link = "../module1/admin_dashboard.php";
        } else if ($_SESSION['role'] == 'Committee') {
            $dashboard_link = "../module1/committee_dashboard.php";
        } else {
            $dashboard_link = "../module3/student_dashboard.php";
        }
        ?>
        <a href="<?= $dashboard_link; ?>" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>

    </div> <!-- /.detail-card -->

</body>
</html>