<?php
// test_login.php
session_start();
include('db_conn.php'); // panggil connection db, sbb kali ni kita nk pakai sql betul2

// kalau user ada klik mana-mana butang 'Simulate Login' kat jadual bawah, proses yg ni dulu
if (isset($_GET['action']) && $_GET['action'] == 'simulate' && isset($_GET['user_id'])) {
    $target_id = intval($_GET['user_id']);
    
    // tarik data user spesifik yg di-klik dari database
    $query_user = "SELECT * FROM user WHERE user_id = '$target_id' AND status = 'Active'";
    $res_user = mysqli_query($conn, $query_user);
    
    if (mysqli_num_rows($res_user) == 1) {
        $user_data = mysqli_fetch_assoc($res_user);
        
        // masukkan data user dinamik tadi ke dlm session simulation
        $_SESSION['user_id']   = $user_data['user_id'];
        $_SESSION['username']  = $user_data['username'];
        $_SESSION['role']      = $user_data['role'];
        $_SESSION['full_name'] = $user_data['full_name'];
        
        // tentukan dashboard mana nak kena hantar ikut role dlm database
        if ($_SESSION['role'] == 'Admin') {
            $redirect_page = 'admin_dashboard.php';
        } elseif ($_SESSION['role'] == 'Committee') {
            $redirect_page = 'committee_dashboard.php';
        } else {
            $redirect_page = 'student_dashboard.php';
        }
        
        echo "<script>alert('Simulation Success! Logged in as: " . htmlspecialchars($_SESSION['full_name']) . " (" . $_SESSION['role'] . ")'); window.location.href='" . $redirect_page . "';</script>";
        exit();
    } else {
        echo "<script>alert('User not found or inactive.'); window.location.href='test_login.php';</script>";
        exit();
    }
}

// tarik senarai semua user aktif dari table phpmyadmin tu utk display dlm table simulation
$query_all = "SELECT user_id, username, full_name, role FROM user WHERE status = 'Active' ORDER BY user_id ASC";
$result_all = mysqli_query($conn, $query_all);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FK SCEMS - General Test Login Platform</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f6f9; padding: 40px; text-align: center; }
        .test-box { max-width: 700px; background: white; margin: 0 auto; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 5px; }
        p.subtitle { color: #7f8c8d; font-size: 13px; margin-bottom: 25px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; text-align: left; }
        th, td { padding: 12px 15px; border-bottom: 1px solid #eef2f5; }
        th { background-color: #34495e; color: white; font-weight: bold; font-size: 14px; }
        .btn-sim { background-color: #1a73e8; color: white; padding: 6px 14px; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 12px; display: inline-block; }
        .btn-sim:hover { background-color: #1557b0; }
        .role-badge { font-size: 11px; font-weight: bold; padding: 3px 8px; border-radius: 10px; background: #e8f0fe; color: #1a73e8; text-transform: uppercase; }
    </style>
</head>
<body>

    <div class="test-box">
        <h2>System Login Simulation</h2>
        <p class="subtitle">Klik memana user kat bawah (termasuk user baru dlm phpMyAdmin) bgi test simulation role dashboard tanpa pakai password.</p>
        
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>USERNAME</th>
                    <th>FULL NAME</th>
                    <th>ROLE</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (mysqli_num_rows($result_all) > 0) {
                    while($row = mysqli_fetch_assoc($result_all)) {
                ?>
                <tr>
                    <td><?php echo $row['user_id']; ?></td>
                    <td><code><?php echo htmlspecialchars($row['username']); ?></code></td>
                    <td><strong><?php echo htmlspecialchars($row['full_name']); ?></strong></td>
                    <td><span class="role-badge"><?php echo $row['role']; ?></span></td>
                    <td>
                        <a href="test_login.php?action=simulate&user_id=<?php echo $row['user_id']; ?>" class="btn-sim">Simulate Login ➔</a>
                    </td>
                </tr>
                <?php 
                    }
                } else {
                    echo "<tr><td colspan='5' style='text-align:center; color:#95a5a6;'>No active users found in database.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

</body>
</html>