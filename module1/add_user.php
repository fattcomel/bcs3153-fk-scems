<?php 
session_start();
include "../config.php"; 

// ==========================================
// ACCESS CONTROL - Admin only
// ==========================================
if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../module1/login.php");
    exit();
}

// ==========================================
// GET FORM DATA (for repopulating on error)
// ==========================================
$name = isset($_POST['name']) ? $_POST['name'] : '';
$email = isset($_POST['email']) ? $_POST['email'] : '';
$role = isset($_POST['role']) ? $_POST['role'] : '';
$error = '';
$success = '';

// ==========================================
// PROCESS FORM SUBMISSION
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));
    $role = strtolower(mysqli_real_escape_string($conn, trim($_POST['role'])));
    
    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $error = "All fields are required!";
    } elseif (strlen($password) < 3) {
        $error = "Password must be at least 3 characters long!";
    } elseif (!in_array($role, ['student', 'committee', 'admin'])) {
        $error = "Invalid role selected!";
    } else {
        $check_query = "SELECT user_id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Email already exists!";
        } else {
            // Note: Stored as plain text to match existing users table records ('123');
            // switch to password_hash($password, PASSWORD_DEFAULT) if your login.php uses password_verify().
            $insert_query = "INSERT INTO users (name, email, password, role) 
                             VALUES ('$name', '$email', '$password', '$role')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = "User added successfully!";
                $name = $email = $role = '';
            } else {
                $error = "Database error: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New User | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(rgba(241,245,249,0.3), rgba(241,245,249,0.3)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
            margin: 0;
            padding: 20px;
        }
        
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 40px;
            border: 3px solid #000;
            border-radius: 16px;
            width: 450px;
            max-width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            backdrop-filter: blur(10px);
        }
        
        .form-container h2 {
            font-size: 24px;
            font-weight: 900;
            color: #1a252f;
            margin-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-container .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 25px;
        }
        
        .form-group {
            margin-bottom: 18px;
        }
        
        .form-group label {
            display: block;
            font-weight: 700;
            font-size: 12px;
            color: #475569;
            text-transform: uppercase;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }
        
        .form-group label i {
            margin-right: 6px;
            color: #005596;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: 0.3s;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: white;
            box-sizing: border-box;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: #005596;
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 85, 150, 0.1);
        }
        
        .form-group select {
            appearance: none;
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%2364748b' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
        }
        
        .form-group small {
            color: #7f8c8d;
            font-size: 11px;
            display: block;
            margin-top: 4px;
        }
        
        .btn-save {
            background: #005596;
            color: white;
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 16px;
            transition: 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn-save:hover {
            background: #00407a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 85, 150, 0.3);
        }
        
        .btn-cancel {
            width: 100%;
            padding: 14px;
            background: white;
            color: #005596;
            border: 2px solid #005596;
            border-radius: 10px;
            cursor: pointer;
            font-weight: 700;
            font-size: 16px;
            transition: 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 10px;
            box-sizing: border-box;
        }
        
        .btn-cancel:hover {
            background: #005596;
            color: white;
            transform: translateY(-2px);
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-left: 4px solid;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #166534;
            border-color: #22c55e;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border-color: #ef4444;
        }
        
        .form-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 5px;
        }
        
        @media (max-width: 480px) {
            .form-container {
                padding: 25px;
            }
            .form-container h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<div class="form-container">
    <h2>
        <i class="fa-solid fa-user-plus" style="color:#005596;"></i> 
        Add New User
    </h2>
    <p class="subtitle">Register a new student, committee member, or admin</p>
    
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <!-- FULL NAME -->
        <div class="form-group">
            <label><i class="fa-regular fa-user"></i> Full Name</label>
            <input type="text" name="name" placeholder="Enter full name" 
                   value="<?php echo htmlspecialchars($name); ?>" required>
        </div>
        
        <!-- EMAIL -->
        <div class="form-group">
            <label><i class="fa-regular fa-envelope"></i> Email</label>
            <input type="email" name="email" placeholder="Enter email address" 
                   value="<?php echo htmlspecialchars($email); ?>" required>
            <small>This will be used for login</small>
        </div>
        
        <!-- PASSWORD -->
        <div class="form-group">
            <label><i class="fa-regular fa-lock"></i> Password</label>
            <input type="password" name="password" placeholder="Enter password (min 3 chars)" required minlength="3">
        </div>
        
        <!-- ROLE -->
        <div class="form-group">
            <label><i class="fa-regular fa-tag"></i> Role</label>
            <select name="role" required>
                <option value="">Select Role</option>
                <option value="student" <?php echo ($role == 'student') ? 'selected' : ''; ?>>Student</option>
                <option value="committee" <?php echo ($role == 'committee') ? 'selected' : ''; ?>>Committee Member</option>
                <option value="admin" <?php echo ($role == 'admin') ? 'selected' : ''; ?>>Administrator</option>
            </select>
        </div>
        
        <!-- FORM ACTIONS -->
        <div class="form-actions">
            <button type="submit" name="submit" class="btn-save">
                <i class="fa-solid fa-plus"></i> Register User
            </button>
            <a href="user_registration.php" class="btn-cancel">
                <i class="fa-solid fa-arrow-left"></i> Back to Users
            </a>
        </div>
    </form>
</div>

</body>
</html>