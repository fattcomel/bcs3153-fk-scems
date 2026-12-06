<?php
session_start();
include('db_conn.php');

// ==========================================
// CHECK IF USER IS LOGGED IN
// ==========================================
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

// ==========================================
// GET USER DATA (READ - CRUD "R")
// ==========================================
$uname = $_SESSION['username'];
$sql = "SELECT * FROM users WHERE username='$uname'";
$result = mysqli_query($conn, $sql);
$user_data = mysqli_fetch_assoc($result);

if (!$user_data) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// ==========================================
// UPDATE PROFILE (UPDATE - CRUD "U")
// ==========================================
$success_message = '';
$error_message = '';

if (isset($_POST['update_profile'])) {
    
    $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $programme = mysqli_real_escape_string($conn, trim($_POST['programme']));
    $student_id = mysqli_real_escape_string($conn, trim($_POST['student_id']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    
    if (empty($full_name) || empty($email)) {
        $error_message = "❌ Full Name and Email are required!";
    } else {
        $check_email_sql = "SELECT * FROM users WHERE email='$email' AND username != '$uname'";
        $check_email_result = mysqli_query($conn, $check_email_sql);
        
        if (mysqli_num_rows($check_email_result) > 0) {
            $error_message = "❌ This email is already used by another user!";
        } else {
            $update_sql = "UPDATE users 
                           SET full_name = '$full_name', 
                               email = '$email',
                               student_id = '$student_id',
                               programme = '$programme',
                               username = '$username'
                           WHERE username = '$uname'";
            
            if (mysqli_query($conn, $update_sql)) {
                $_SESSION['full_name'] = $full_name;
                $_SESSION['username'] = $username;
                $_SESSION['student_id'] = $student_id;
                
                $success_message = "✅ Profile updated successfully!";
                
                $result = mysqli_query($conn, $sql);
                $user_data = mysqli_fetch_assoc($result);
            } else {
                $error_message = "❌ Error updating profile: " . mysqli_error($conn);
            }
        }
    }
}

// ==========================================
// HANDLE PROFILE PICTURE UPLOAD - UPDATED!
// ==========================================
if (isset($_POST['upload_photo']) && isset($_FILES['profile_photo'])) {
    
    // ✅ UPDATED: Store in assets/profiles/
    $target_dir = "../assets/profiles/user.jpg";
    
    // Create directory if it doesn't exist
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $imageFileType = strtolower(pathinfo($_FILES["profile_photo"]["name"], PATHINFO_EXTENSION));
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    // Check if file is an actual image
    $check = getimagesize($_FILES["profile_photo"]["tmp_name"]);
    if ($check === false) {
        $error_message = "❌ File is not an image!";
    } elseif (!in_array($imageFileType, $allowed_types)) {
        $error_message = "❌ Only JPG, JPEG, PNG, GIF, and WEBP files are allowed!";
    } else {
        // Generate unique filename
        $new_filename = $uname . "_" . time() . "." . $imageFileType;
        $target_file = $target_dir . $new_filename;
        $db_path = "assets/profiles/" . $new_filename;
        
        if (move_uploaded_file($_FILES["profile_photo"]["tmp_name"], $target_file)) {
            // Delete old photo if exists
            if (!empty($user_data['profile_photo']) && file_exists("../" . $user_data['profile_photo'])) {
                unlink("../" . $user_data['profile_photo']);
            }
            
            // Update database with new photo path
            $photo_update = "UPDATE users SET profile_photo = '$db_path' WHERE username = '$uname'";
            if (mysqli_query($conn, $photo_update)) {
                $success_message = "✅ Profile photo updated successfully!";
                // Refresh data
                $result = mysqli_query($conn, $sql);
                $user_data = mysqli_fetch_assoc($result);
            } else {
                $error_message = "❌ Database error: " . mysqli_error($conn);
            }
        } else {
            $error_message = "❌ Error uploading file. Please check folder permissions.";
        }
    }
}

// Determine role for sidebar
$role = $user_data['role'];
$is_admin = ($role == 'Admin');
$is_committee = ($role == 'Committee');
$is_student = ($role == 'Undergraduate' || $role == 'Postgraduate');

// Set profile photo path
$profile_photo = !empty($user_data['profile_photo']) ? "../" . $user_data['profile_photo'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
            flex-shrink: 0;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-logo {
            height: 55px;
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

        .dashboard-container {
            display: flex;
            flex: 1;
            overflow: hidden;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.9);
            border-right: 3px solid #000;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .sidebar-brand {
            padding: 35px 25px;
            font-weight: 900;
            font-size: 1.3rem;
            text-transform: uppercase;
            border-bottom: 3px solid #000;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex: 1;
        }

        .nav-item {
            border-bottom: 2px solid #000;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 18px 25px;
            text-decoration: none;
            color: #000;
            font-weight: 800;
            font-size: 0.9rem;
            text-transform: uppercase;
            transition: 0.2s;
        }

        .nav-link:hover {
            background: #f0f0f0;
        }

        .nav-link.active {
            background: #e5e7eb;
        }

        .nav-link i {
            width: 22px;
            font-size: 1.1rem;
        }

        .logout-item {
            border-bottom: 2px solid #000;
        }

        .logout-item .nav-link {
            color: #dc2626;
        }

        .logout-item .nav-link:hover {
            background: #fee2e2;
        }

        /* Profile Styles */
        .profile-wrapper {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
            overflow-y: auto;
        }

        .profile-card {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            padding: 40px 45px;
            border-radius: 20px;
            border: 3px solid #000;
            text-align: center;
            max-width: 520px;
            width: 100%;
            box-shadow: 12px 12px 0px #000;
        }

        .profile-pic-container {
            width: 140px;
            height: 140px;
            background: #eee;
            border-radius: 50%;
            margin: 0 auto 18px;
            border: 4px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.8rem;
            overflow: hidden;
            position: relative;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .profile-pic-container:hover { transform: scale(1.03); }
        
        .profile-pic-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-btn {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0,0,0,0.8);
            color: white;
            font-size: 0.7rem;
            padding: 6px 0;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        h2 { 
            margin: 8px 0 5px; 
            font-weight: 900; 
            text-transform: uppercase; 
            letter-spacing: -0.5px;
            font-size: 1.4rem;
        }
        
        .role-badge {
            background: #000;
            color: #fff;
            padding: 5px 18px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 1px;
            display: inline-block;
        }

        .success-msg {
            background: #22c55e;
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-weight: 700;
            font-size: 0.95rem;
            text-align: left;
        }

        .error-msg {
            background: #ef4444;
            color: white;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-weight: 700;
            font-size: 0.95rem;
            text-align: left;
        }

        .info-group { 
            margin-top: 20px; 
            text-align: left; 
            border-top: 2px solid #000; 
            padding-top: 18px; 
        }

        .info-label { 
            font-size: 0.6rem; 
            font-weight: 800; 
            color: #666; 
            text-transform: uppercase; 
            margin-bottom: 3px; 
            letter-spacing: 0.5px;
        }

        .info-value { 
            font-weight: 700; 
            margin-bottom: 14px; 
            font-size: 0.95rem; 
            color: #000; 
        }

        .info-value input {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #000;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            background: white;
            transition: border-color 0.2s;
        }

        .info-value input:focus {
            outline: none;
            border-color: #005596;
        }

        .info-value .readonly-field {
            background: #f3f4f6;
            padding: 10px 14px;
            border-radius: 8px;
            border: 2px solid #e5e7eb;
        }

        .btn-save {
            background: #000;
            color: #fff;
            border: none;
            padding: 14px 25px;
            border-radius: 8px;
            font-weight: 800;
            cursor: pointer;
            width: 100%;
            margin-top: 12px;
            transition: 0.3s;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-save:hover { background: #333; }

        .action-links {
            margin-top: 18px;
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .action-links a {
            text-decoration: none;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .back-btn {
            color: #000;
        }

        .back-btn:hover { text-decoration: underline; }

        .logout-link-profile {
            color: #dc2626;
        }

        .logout-link-profile:hover { text-decoration: underline; }

        #fileInput {
            display: none;
        }

        @media (max-width: 768px) {
            .admin-header { padding: 0 20px; height: 65px; }
            .header-logo { height: 40px; }
            .system-name { font-size: 1.2rem; }
            .sidebar { width: 200px; }
            .profile-card { padding: 25px; margin: 15px; }
            .profile-pic-container { width: 100px; height: 100px; font-size: 2.5rem; }
            h2 { font-size: 1.1rem; }
            .nav-link { padding: 12px 18px; font-size: 0.75rem; }
        }

        @media (max-width: 480px) {
            .sidebar { width: 160px; }
            .profile-card { padding: 18px; }
            .info-value input { font-size: 0.85rem; padding: 8px 12px; }
            .btn-save { font-size: 0.85rem; padding: 12px 18px; }
        }
    </style>
</head>
<body>

    <header class="admin-header">
        <div class="header-left">
            <img src="../assets/UMPSA.png" alt="UMPSA Logo" class="header-logo">
            <span class="dots-separator">•••</span>
            <span class="system-name">FK SCEMS</span>
        </div>
        <div class="header-right">
            <i class="fa-regular fa-bell icon-btn"></i>
            <div class="admin-pill">
                <div class="avatar-circle"><i class="fa-solid fa-user"></i></div>
                <span><?php echo strtoupper($role); ?> <i class="fa-solid fa-chevron-down" style="margin-left: 5px; font-size: 0.7rem;"></i></span>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        
        <?php 
        if ($is_admin) {
            include '../includes/sidebar_admin.php';
        } elseif ($is_committee) {
            include '../includes/sidebar_committee.php';
        } else {
            include '../includes/sidebar_student.php';
        }
        ?>

        <div class="profile-wrapper">
            <div class="profile-card">
                
                <?php if (!empty($success_message)): ?>
                    <div class="success-msg">
                        <i class="fa-solid fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="error-msg">
                        <i class="fa-solid fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Picture -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="profile-pic-container" onclick="document.getElementById('fileInput').click();">
                        <?php if (!empty($profile_photo) && file_exists($profile_photo)): ?>
                            <img src="<?php echo $profile_photo; ?>" alt="Profile Photo">
                        <?php else: ?>
                            <i class="fa-solid fa-user"></i>
                        <?php endif; ?>
                        <div class="upload-btn">
                            <i class="fa-solid fa-camera"></i> Change Photo
                        </div>
                    </div>
                    <input type="file" id="fileInput" name="profile_photo" accept="image/*">
                    <input type="hidden" name="upload_photo" value="1">
                </form>

                <h2><?php echo htmlspecialchars($user_data['full_name']); ?></h2>
                <span class="role-badge"><?php echo htmlspecialchars($role); ?></span>

                <!-- Edit Form -->
                <form method="POST">
                    <div class="info-group">
                        
                        <div class="info-label"><i class="fa-regular fa-user"></i> Full Name</div>
                        <div class="info-value">
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user_data['full_name']); ?>" required>
                        </div>

                        <div class="info-label"><i class="fa-regular fa-envelope"></i> Email</div>
                        <div class="info-value">
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user_data['email'] ?? $user_data['username']); ?>" required>
                        </div>

                        <div class="info-label"><i class="fa-regular fa-id-card"></i> Student / Staff ID</div>
                        <div class="info-value">
                            <div class="readonly-field"><?php echo htmlspecialchars($user_data['student_id'] ?? 'N/A'); ?></div>
                            <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($user_data['student_id'] ?? ''); ?>">
                        </div>

                        <div class="info-label"><i class="fa-regular fa-user-circle"></i> Username</div>
                        <div class="info-value">
                            <input type="text" name="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" required>
                        </div>

                        <div class="info-label"><i class="fa-regular fa-graduation-cap"></i> Programme</div>
                        <div class="info-value">
                            <input type="text" name="programme" value="<?php echo htmlspecialchars($user_data['programme'] ?? 'N/A'); ?>">
                        </div>

                        <div class="info-label"><i class="fa-regular fa-briefcase"></i> Role</div>
                        <div class="info-value">
                            <div class="readonly-field"><?php echo htmlspecialchars($role); ?></div>
                        </div>

                        <div class="info-label"><i class="fa-regular fa-circle-check"></i> Account Status</div>
                        <div class="info-value">
                            <div class="readonly-field" style="color: #22c55e; font-weight: 800;">
                                <i class="fa-solid fa-circle" style="font-size: 0.5rem;"></i> 
                                <?php echo htmlspecialchars($user_data['status'] ?? 'Active'); ?>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="update_profile" class="btn-save">
                        <i class="fa-solid fa-floppy-disk"></i> UPDATE PROFILE
                    </button>
                </form>

                <div class="action-links">
                    <a href="admin_dashboard.php" class="back-btn">
                        <i class="fa-solid fa-arrow-left"></i> BACK TO DASHBOARD
                    </a>
                    <a href="logout.php" class="logout-link-profile">
                        <i class="fa-solid fa-door-open"></i> LOGOUT
                    </a>
                </div>

            </div>
        </div>

    </div>

    <script>
        // Auto-submit form when file is selected
        document.getElementById('fileInput').addEventListener('change', function() {
            this.form.submit();
        });

        // Auto-hide messages after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const messages = document.querySelectorAll('.success-msg, .error-msg');
            messages.forEach(function(msg) {
                setTimeout(function() {
                    msg.style.transition = 'opacity 0.5s';
                    msg.style.opacity = '0';
                    setTimeout(function() {
                        msg.style.display = 'none';
                    }, 500);
                }, 5000);
            });
        });

        // Profile picture preview
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    const container = document.querySelector('.profile-pic-container');
                    const img = container.querySelector('img');
                    if (img) {
                        img.src = e.target.result;
                    } else {
                        const newImg = document.createElement('img');
                        newImg.src = e.target.result;
                        const icon = container.querySelector('.fa-user');
                        if (icon) icon.style.display = 'none';
                        container.appendChild(newImg);
                    }
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>

</body>
</html>