<?php
// module2/edit_club.php - Edit Club
session_start();
include('../config.php');

// Check admin access (case-insensitive)
$session_role = strtolower(trim($_SESSION['role'] ?? ''));
if ($session_role !== 'admin') {
    header('Location: ../module1/login.php?error=Access denied! Admin only.');
    exit();
}

$club_id = intval($_GET['id'] ?? 0);
if ($club_id <= 0) {
    header('Location: club.php');
    exit();
}

// Fetch existing club record using club_id
$stmt = $conn->prepare("SELECT * FROM clubs WHERE club_id = ?");
$stmt->bind_param("i", $club_id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) {
    header('Location: club.php');
    exit();
}

$error_msg = '';

if (isset($_POST['update'])) {
    $club_name    = trim($_POST['club_name'] ?? '');
    $advisor_name = trim($_POST['advisor_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $status       = trim($_POST['status'] ?? 'Active');

    if ($club_name === '' || $advisor_name === '') {
        $error_msg = 'Club Name and Advisor Name are required.';
    } else {
        $update_stmt = $conn->prepare("UPDATE clubs SET club_name = ?, advisor_name = ?, description = ?, status = ? WHERE club_id = ?");
        $update_stmt->bind_param("ssssi", $club_name, $advisor_name, $description, $status, $club_id);

        if ($update_stmt->execute()) {
            $update_stmt->close();
            header("Location: club.php?success=updated");
            exit();
        } else {
            $error_msg = "Database error: " . $update_stmt->error;
            $update_stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Club | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #005596;
            --white: #ffffff;
            --black: #000000;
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

        .content-view {
            flex: 1;
            padding: 60px;
            overflow-y: auto;
        }

        .page-title {
            font-size: 3rem;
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
            margin-bottom: 30px;
            width: 100%;
        }

        .form-card {
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(12px);
            border: 3px solid var(--black);
            padding: 35px;
            max-width: 750px;
        }

        .error-box {
            background: #fee2e2;
            color: #991b1b;
            border: 2px solid #dc2626;
            padding: 14px 18px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.85rem;
            margin-bottom: 8px;
            color: var(--black);
        }

        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--black);
            background: rgba(255, 255, 255, 0.85);
            font-size: 0.95rem;
            font-weight: 700;
            font-family: inherit;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-blue);
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }

        .btn-submit {
            background: var(--black);
            color: var(--white);
            padding: 14px 28px;
            border: 2px solid var(--black);
            font-weight: 900;
            text-transform: uppercase;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background: #333;
        }

        .btn-cancel {
            background: var(--white);
            color: var(--black);
            padding: 14px 28px;
            border: 2px solid var(--black);
            font-weight: 900;
            text-transform: uppercase;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #f0f0f0;
        }
    </style>
</head>
<body>

    <?php include '../includes/header_admin.php'; ?>

    <div class="dashboard-container">

        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="content-view">
            <h1 class="page-title">EDIT CLUB</h1>
            <p class="breadcrumb">DASHBOARD / CLUB MANAGEMENT / EDIT CLUB</p>
            <hr class="title-separator">

            <?php if ($error_msg !== ''): ?>
                <div class="error-box">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error_msg) ?>
                </div>
            <?php endif; ?>

            <div class="form-card">
                <form method="POST">
                    <div class="form-group">
                        <label for="club_name">Club Name</label>
                        <input type="text" id="club_name" name="club_name" class="form-control"
                               value="<?= htmlspecialchars($data['club_name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="advisor_name">Advisor Name</label>
                        <input type="text" id="advisor_name" name="advisor_name" class="form-control"
                               value="<?= htmlspecialchars($data['advisor_name'] ?? '') ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="4" class="form-control"><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="Active" <?= strcasecmp($data['status'] ?? 'Active', 'Active') === 0 ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= strcasecmp($data['status'] ?? '', 'Inactive') === 0 ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="btn-group">
                        <button type="submit" name="update" class="btn-submit">
                            <i class="fa-solid fa-floppy-disk"></i> Update Club
                        </button>
                        <a href="club.php" class="btn-cancel">
                            <i class="fa-solid fa-arrow-left"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

</body>
</html>