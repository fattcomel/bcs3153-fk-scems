<?php
session_start();
include('../config.php');

// Fix 1: Case-insensitive check so 'admin' and 'Admin' both work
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

// Get club name using club_id and club_name
$stmt = $conn->prepare("SELECT club_name FROM clubs WHERE club_id = ?");
$stmt->bind_param("i", $club_id);
$stmt->execute();
$club_row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$club_row) {
    header('Location: club.php');
    exit();
}
$club_name = $club_row['club_name'];

$error_msg = '';

// Assign committee member
if (isset($_POST['save'])) {
    $user_id  = intval($_POST['user_id'] ?? 0);
    $position = trim($_POST['position'] ?? '');

    if ($user_id <= 0 || $position === '') {
        $error_msg = 'Please select a student and a position.';
    } else {
        $u_stmt = $conn->prepare("SELECT name, email FROM users WHERE user_id = ?");
        $u_stmt->bind_param("i", $user_id);
        $u_stmt->execute();
        $user = $u_stmt->get_result()->fetch_assoc();
        $u_stmt->close();

        if (!$user) {
            $error_msg = 'User not found.';
        } else {
            $chk = $conn->prepare("SELECT id FROM committee WHERE club_id = ? AND user_id = ?");
            $chk->bind_param("ii", $club_id, $user_id);
            $chk->execute();
            $exists = $chk->get_result()->num_rows > 0;
            $chk->close();

            if ($exists) {
                $error_msg = 'This student is already a committee member for this club.';
            } else {
                $ins = $conn->prepare("INSERT INTO committee (club_id, user_id, name, position, email) VALUES (?, ?, ?, ?, ?)");
                $ins->bind_param("iisss", $club_id, $user_id, $user['name'], $position, $user['email']);
                $ins->execute();
                $ins->close();

                $upd = $conn->prepare("UPDATE users SET role = 'committee' WHERE user_id = ? AND LOWER(role) = 'student'");
                $upd->bind_param("i", $user_id);
                $upd->execute();
                $upd->close();

                header("Location: committee.php?id=" . $club_id . "&success=added");
                exit();
            }
        }
    }
}

// Delete committee member
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $del_stmt = $conn->prepare("SELECT user_id FROM committee WHERE id = ? AND club_id = ?");
    $del_stmt->bind_param("ii", $delete_id, $club_id);
    $del_stmt->execute();
    $del_row = $del_stmt->get_result()->fetch_assoc();
    $del_stmt->close();

    if ($del_row) {
        $target_uid = intval($del_row['user_id']);
        $d_exec = $conn->prepare("DELETE FROM committee WHERE id = ? AND club_id = ?");
        $d_exec->bind_param("ii", $delete_id, $club_id);
        $d_exec->execute();
        $d_exec->close();

        if ($target_uid > 0) {
            $chk_other = $conn->prepare("SELECT id FROM committee WHERE user_id = ?");
            $chk_other->bind_param("i", $target_uid);
            $chk_other->execute();
            $still_comm = $chk_other->get_result()->num_rows > 0;
            $chk_other->close();

            if (!$still_comm) {
                $rev = $conn->prepare("UPDATE users SET role = 'student' WHERE user_id = ? AND LOWER(role) = 'committee'");
                $rev->bind_param("i", $target_uid);
                $rev->execute();
                $rev->close();
            }
        }

        header("Location: committee.php?id=" . $club_id . "&success=deleted");
        exit();
    }
}

$success_msg = $_GET['success'] ?? '';

// Get students who are members of this club (or all students if none joined yet)
$students_stmt = $conn->prepare("
    SELECT u.user_id, u.name, u.email
    FROM users u
    WHERE LOWER(u.role) IN ('student', 'committee')
      AND u.user_id NOT IN (
          SELECT user_id FROM committee WHERE club_id = ? AND user_id IS NOT NULL
      )
    ORDER BY u.name ASC
");
$students_stmt->bind_param("i", $club_id);
$students_stmt->execute();
$students_result = $students_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Management | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow: hidden;
            background: linear-gradient(rgba(255,255,255,0.3), rgba(255,255,255,0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
        }
        .admin-header {
            height: 80px;
            background: rgba(255,255,255,0.9);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            border-bottom: 1px solid #ddd;
            z-index: 1000;
        }
        .header-left { display: flex; align-items: center; gap: 20px; }
        .header-logo { height: 60px; }
        .dots-separator { color: #cbd5e1; font-size: 2rem; letter-spacing: 5px; font-weight: bold; }
        .system-name { font-weight: 900; font-size: 1.8rem; letter-spacing: -0.5px; }
        .header-right { display: flex; align-items: center; gap: 25px; }
        .icon-btn { font-size: 1.4rem; color: #333; cursor: pointer; }
        .avatar-circle { width: 38px; height: 38px; background: #000; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; }
        .dashboard-container { display: flex; flex: 1; overflow: hidden; }
        .main-content { flex: 1; padding: 60px; overflow-y: auto; }
        .page-title { font-size: 2.5rem; font-weight: 900; margin: 0; color: #000; }
        .breadcrumb { font-weight: 800; font-size: 0.85rem; color: #000; margin: 10px 0; }
        .title-separator { border: 0; border-top: 4px solid #000; margin-bottom: 30px; width: 100%; }
        .card {
            background: rgba(255,255,255,0.5);
            backdrop-filter: blur(12px);
            border: 3px solid #000;
            padding: 30px;
        }
        .card h2 {
            color: #000;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 3px solid #000;
            font-weight: 900;
        }
        .club-info {
            background: #000;
            color: white;
            padding: 10px 20px;
            display: inline-block;
            margin-bottom: 20px;
            font-weight: 700;
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #000; font-weight: 900; text-transform: uppercase; font-size: 0.85rem; }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #000;
            font-size: 14px;
            background: rgba(255,255,255,0.85);
            font-weight: 700;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: #000;
            color: white;
            text-decoration: none;
            border: 2px solid #000;
            cursor: pointer;
            font-size: 14px;
            font-weight: 900;
            text-transform: uppercase;
        }
        .btn:hover { background: #333; }
        .btn-secondary { background: white; color: #000; }
        .table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .table th, .table td { padding: 14px; border-bottom: 2px solid rgba(0,0,0,0.2); font-weight: 700; text-align: left; }
        .table th { background: #000; color: white; font-weight: 900; text-transform: uppercase; font-size: 0.8rem; }
        .action-link { color: #dc2626; text-decoration: none; font-weight: 900; text-transform: uppercase; font-size: 0.75rem; padding: 6px 12px; border: 2px solid #dc2626; display: inline-block; background: #fff; }
        .action-link:hover { background: #dc2626; color: white; }
        .button-group { margin-top: 25px; display: flex; gap: 12px; flex-wrap: wrap; }

        .success-msg {
            background: #22c55e;
            color: white;
            padding: 15px 20px;
            margin-bottom: 20px;
            font-weight: 700;
            border: 2px solid #000;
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
        .error-msg { background: #fee2e2; color: #991b1b; padding: 15px 20px; margin-bottom: 20px; font-weight: 700; border: 2px solid #dc2626; }
        .empty-row td { text-align: center; padding: 40px; color: #666; }
    </style>
</head>
<body>

<?php include '../includes/header_admin.php'; ?>

<div class="dashboard-container">
    <?php include '../includes/sidebar_admin.php'; ?>

    <main class="main-content">
        <h1 class="page-title">COMMITTEE MANAGEMENT</h1>
        <p class="breadcrumb">DASHBOARD / CLUBS / COMMITTEE</p>
        <hr class="title-separator">

        <div class="card">
            <h2>Committee Management</h2>
            <div class="club-info">
                <i class="fa-solid fa-building"></i> Club: <?= htmlspecialchars($club_name); ?> (ID: <?= $club_id; ?>)
            </div>

            <?php if (in_array($success_msg, ['added', 'updated', 'deleted'])): ?>
                <div class="success-msg" id="successAlert">
                    <span>
                        <i class="fa-solid fa-check-circle"></i>
                        <?php
                        if ($success_msg === 'added') echo 'Committee member added successfully!';
                        elseif ($success_msg === 'updated') echo 'Committee role updated successfully!';
                        elseif ($success_msg === 'deleted') echo 'Committee member deleted successfully!';
                        ?>
                    </span>
                    <button type="button" class="close-alert" onclick="closeSuccessAlert()">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($error_msg !== ''): ?>
                <div class="error-msg"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error_msg); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label><i class="fa-solid fa-user-graduate"></i> Select Student</label>
                    <select name="user_id" class="form-control" required>
                        <option value="">-- Choose a student --</option>
                        <?php while ($student = $students_result->fetch_assoc()): ?>
                            <option value="<?= $student['user_id']; ?>">
                                <?= htmlspecialchars($student['name']); ?> (<?= htmlspecialchars($student['email']); ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fa-solid fa-briefcase"></i> Position</label>
                    <select name="position" class="form-control" required>
                        <option value="">Select Position</option>
                        <option value="President">President</option>
                        <option value="Vice President">Vice President</option>
                        <option value="Secretary">Secretary</option>
                        <option value="Treasurer">Treasurer</option>
                    </select>
                </div>

                <button type="submit" name="save" class="btn">
                    <i class="fa-solid fa-plus"></i> Assign as Committee
                </button>
            </form>

            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Position</th>
                        <th>Email</th>
                        <th>User ID</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $c_stmt = $conn->prepare("SELECT * FROM committee WHERE club_id = ? ORDER BY id DESC");
                    $c_stmt->bind_param("i", $club_id);
                    $c_stmt->execute();
                    $c_res = $c_stmt->get_result();

                    if ($c_res->num_rows > 0):
                        $no = 1;
                        while ($row = $c_res->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td><?= htmlspecialchars($row['name']); ?></td>
                            <td><?= htmlspecialchars($row['position']); ?></td>
                            <td><?= htmlspecialchars($row['email'] ?? 'N/A'); ?></td>
                            <td><?= htmlspecialchars($row['user_id'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="committee.php?id=<?= $club_id; ?>&delete=<?= $row['id']; ?>" class="action-link"
                                   onclick="return confirm('Delete this member?')">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php
                        endwhile;
                    else:
                    ?>
                        <tr class="empty-row">
                            <td colspan="6">No committee members found for this club.</td>
                        </tr>
                    <?php endif; $c_stmt->close(); ?>
                </tbody>
            </table>

            <div class="button-group">
                <a href="club.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Clubs</a>
            </div>
        </div>
    </main>
</div>
<script>
function closeSuccessAlert() {
    const alertBox = document.getElementById('successAlert');
    if (alertBox) {
        alertBox.style.opacity = '0';
        setTimeout(() => alertBox.remove(), 400);
    }
    if (window.history.replaceState) {
        const url = new URL(window.location.href);
        url.searchParams.delete('success');
        window.history.replaceState({}, '', url.toString());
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