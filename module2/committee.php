<?php
session_start();
include('db.php');

// Check admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] != "Admin") {
    echo "<script>alert('Access denied! Admin only.');</script>";
    exit();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_GET['id'])) die("Club ID Missing");
$club_id = $_GET['id'];

// Get club name
$club_name_query = "SELECT name FROM clubs WHERE id = '$club_id'";
$club_name_result = mysqli_query($conn, $club_name_query);
$club_name_data = mysqli_fetch_assoc($club_name_result);
$club_name = $club_name_data['name'] ?? 'Unknown Club';

// Save member
if (isset($_POST['save'])) {
    $user_id = mysqli_real_escape_string($conn, $_POST['user_id']);
    $position = mysqli_real_escape_string($conn, $_POST['position']);

    $user_query = "SELECT full_name, email FROM users WHERE id = '$user_id'";
    $user_result = mysqli_query($conn, $user_query);
    if (mysqli_num_rows($user_result) == 0) die("User not found.");
    $user = mysqli_fetch_assoc($user_result);
    $name = $user['full_name'];
    $email = $user['email'];

    // Check duplicate
    $check = "SELECT id FROM committee 
              WHERE (club_id = '$club_id' AND user_id = '$user_id') 
              OR (club_id = '$club_id' AND email = '$email' AND email IS NOT NULL)";
    $check_result = mysqli_query($conn, $check);
    if (mysqli_num_rows($check_result) > 0) {
        echo "<script>alert('This user is already a committee member for this club.'); window.location.href='committee.php?id=$club_id';</script>";
        exit();
    }

    $sql = "INSERT INTO committee (club_id, name, position, email, user_id) 
            VALUES ('$club_id', '$name', '$position', '$email', '$user_id')";
    if (!mysqli_query($conn, $sql)) die("Insert Error: " . mysqli_error($conn));

    $update_role = "UPDATE users SET role = 'Committee' WHERE id = '$user_id'";
    mysqli_query($conn, $update_role);

    header("Location: committee.php?id=" . $club_id . "&success=added");
    exit();
}

// Delete member
if (isset($_GET['delete'])) {
    $delete_id = mysqli_real_escape_string($conn, $_GET['delete']);
    $del_query = "SELECT user_id, email FROM committee WHERE id = '$delete_id' AND club_id = '$club_id'";
    $del_result = mysqli_query($conn, $del_query);
    if ($del_row = mysqli_fetch_assoc($del_result)) {
        $user_id = $del_row['user_id'];
        $email = $del_row['email'];
        $delete_sql = "DELETE FROM committee WHERE id = '$delete_id' AND club_id = '$club_id'";
        if (mysqli_query($conn, $delete_sql)) {
            $check_other = "SELECT id FROM committee WHERE user_id = '$user_id' OR (email = '$email' AND email IS NOT NULL)";
            $other_result = mysqli_query($conn, $check_other);
            if (mysqli_num_rows($other_result) == 0) {
                $revert_role = "UPDATE users SET role = 'Undergraduate' WHERE id = '$user_id'";
                mysqli_query($conn, $revert_role);
            }
            header("Location: committee.php?id=" . $club_id . "&success=deleted");
            exit();
        }
    }
}

$success_msg = isset($_GET['success']) ? $_GET['success'] : '';

// Get eligible students
$students_query = "SELECT u.id, u.full_name, u.email 
                   FROM users u
                   INNER JOIN club_members cm ON u.id = cm.user_id
                   WHERE u.role IN ('Undergraduate', 'Postgraduate')
                   AND cm.club_id = '$club_id'
                   AND u.id NOT IN (
                       SELECT user_id FROM committee WHERE club_id = '$club_id' AND user_id IS NOT NULL
                   )
                   AND (u.email NOT IN (
                       SELECT email FROM committee WHERE club_id = '$club_id'
                   ) OR u.email IS NULL)
                   ORDER BY u.full_name ASC";
$students_result = mysqli_query($conn, $students_query);
if (!$students_result) die("Query Error: " . mysqli_error($conn));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Management - FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        .avatar-circle { width: 38px; height: 38px; background: #000; border-radius: 50%; color: #fff; display: flex; align-items: center; justify-content: center; }
        .dashboard-container { display: flex; flex: 1; overflow: hidden; }
        .sidebar {
            width: 320px;
            background: rgba(255,255,255,0.8);
            border-right: 3px solid #000;
            display: flex;
            flex-direction: column;
        }
        .sidebar-brand { padding: 40px 30px; font-weight: 900; font-size: 1.6rem; text-transform: uppercase; }
        .nav-menu { list-style: none; padding: 0; margin: 0; }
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
        .nav-link i { width: 25px; text-align: center; font-size: 1.3rem; }
        .nav-link:hover { background: #f0f0f0; }
        .nav-link.active { background: #e5e7eb; }
        .logout-link { border-bottom: 3px solid #000; }
        .logout-link .nav-link { color: #dc2626; }
        .logout-link .nav-link:hover { background: #fee2e2; }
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
        label { display: block; margin-bottom: 8px; color: #000; font-weight: 700; }
        .form-control {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #000;
            font-size: 14px;
            background: rgba(255,255,255,0.8);
            box-sizing: border-box;
            font-weight: 600;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .form-control option {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .form-control:focus { outline: none; border-color: #005596; }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #000;
            color: white;
            text-decoration: none;
            border: none;
            border-radius: 0;
            cursor: pointer;
            font-size: 14px;
            font-weight: 900;
            text-transform: uppercase;
            transition: background 0.3s ease;
        }
        .btn:hover { background: #333; }
        .btn-primary { background: #000; color: white; }
        .btn-primary:hover { background: #333; }
        .btn-secondary { background: white; color: #000; border: 2px solid #000; }
        .btn-secondary:hover { background: #f0f0f0; }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            table-layout: fixed;
        }
        .table th, .table td {
            padding: 15px;
            border-bottom: 2px solid rgba(0,0,0,0.2);
            font-weight: 700;
            word-break: break-word;
        }
        .table th {
            background: #000;
            color: white;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.8rem;
            text-align: left;
        }
        .table tr:hover td { background: rgba(0,0,0,0.05); }
        .table th:nth-child(1) { width: 5%; }
        .table th:nth-child(2) { width: 25%; }
        .table th:nth-child(3) { width: 20%; }
        .table th:nth-child(4) { width: 25%; }
        .table th:nth-child(5) { width: 10%; }
        .table th:nth-child(6) { width: 15%; }
        .action-link {
            color: #dc2626;
            text-decoration: none;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.75rem;
            padding: 6px 12px;
            border: 2px solid #dc2626;
            display: inline-block;
            transition: all 0.2s ease;
        }
        .action-link:hover { background: #dc2626; color: white; }
        .button-group { margin-top: 20px; display: flex; gap: 10px; flex-wrap: wrap; }
        .success-msg {
            background: #22c55e;
            color: white;
            padding: 15px 20px;
            margin-bottom: 20px;
            font-weight: 700;
            border: 2px solid #000;
        }
        .empty-row td { text-align: center; padding: 40px; color: #666; font-weight: 700; }
        @media (max-width: 768px) {
            .sidebar { width: 200px; }
            .main-content { padding: 20px; }
            .table th, .table td { padding: 10px; font-size: 12px; }
            .page-title { font-size: 1.8rem; }
        }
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
                <i class="fa-solid fa-building"></i> Club: <?= htmlspecialchars($club_name); ?> (ID: <?= htmlspecialchars($club_id); ?>)
            </div>

            <?php if ($success_msg == 'added'): ?>
                <div class="success-msg"><i class="fa-solid fa-check-circle"></i> Committee member added successfully!</div>
            <?php elseif ($success_msg == 'deleted'): ?>
                <div class="success-msg"><i class="fa-solid fa-check-circle"></i> Committee member deleted successfully!</div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label><i class="fa-solid fa-user-graduate"></i> Select Student (Club Members Only)</label>
                    <select name="user_id" class="form-control" required>
                        <option value="">-- Choose a student --</option>
                        <?php while ($student = mysqli_fetch_assoc($students_result)): 
                            // Only display the student's name (no email)
                            $display_name = strlen($student['full_name']) > 35 ? substr($student['full_name'], 0, 33) . '…' : $student['full_name'];
                        ?>
                            <option value="<?= $student['id']; ?>" title="<?= htmlspecialchars($student['full_name']); ?> (ID: <?= $student['id']; ?>)">
                                <?= htmlspecialchars($display_name); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <?php if (mysqli_num_rows($students_result) == 0): ?>
                        <p style="color:#ef4444; font-weight:700; margin-top:8px;">
                            <i class="fa-solid fa-exclamation-circle"></i> No eligible students found. 
                            Only students who have joined this club can be assigned as committee.
                        </p>
                    <?php endif; ?>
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

                <button type="submit" name="save" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i> Assign as Committee
                </button>
            </form>

            <br><br>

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
                    $result = mysqli_query($conn, "SELECT * FROM committee WHERE club_id='$club_id' ORDER BY id DESC");
                    if (mysqli_num_rows($result) > 0) {
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($row['name']); ?></td>
                                <td><?= htmlspecialchars($row['position']); ?></td>
                                <td><?= htmlspecialchars($row['email'] ?? '(No email)'); ?></td>
                                <td><?= htmlspecialchars($row['user_id'] ?? 'N/A'); ?></td>
                                <td>
                                    <a href="committee.php?id=<?= $club_id; ?>&delete=<?= $row['id']; ?>" class="action-link"
                                       onclick="return confirm('Delete this member?')">
                                        <i class="fa-solid fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr><td colspan="6" class="empty-row">
                            <i class="fa-solid fa-users" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                            No committee members found for this club.
                        </td></tr>
                    <?php } ?>
                </tbody>
            </table>

            <div class="button-group">
                <a href="club.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Clubs</a>
                <a href="club_details.php?id=<?= $club_id; ?>" class="btn btn-primary">Next: Club Details <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        </div>
    </main>
</div>

</body>
</html>