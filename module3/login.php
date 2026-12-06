<?php
// login.php
session_start();
include('db_conn.php'); // panggil connection database kita tu

// kalau user dah sedia log masuk, terus hantar gi dashboard ikut role memasing
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'Admin') {
        header('Location: admin_dashboard.php');
    } elseif ($_SESSION['role'] == 'Committee') {
        header('Location: committee_dashboard.php');
    } elseif ($_SESSION['role'] == 'Student') {
        header('Location: student_dashboard.php'); 
    }
    exit();
}

// start proses bila user klik button sign in
if (isset($_POST['btn_login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $selected_role = mysqli_real_escape_string($conn, $_POST['role']);

    // check kat table user kot2 username, password ngan role ada matching dlm db
    $query = "SELECT * FROM user WHERE username = '$username' AND password = '$password' AND role = '$selected_role' AND status = 'Active'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $user_data = mysqli_fetch_assoc($result);
        
        // simpan data user dlm session sbb nk gune kat page lain nnt
        $_SESSION['user_id'] = $user_data['user_id'];
        $_SESSION['username'] = $user_data['username'];
        $_SESSION['full_name'] = $user_data['full_name'];
        $_SESSION['role'] = $user_data['role'];

        // hantar gi page memasing ikot peranan lps setel login
        if ($_SESSION['role'] == 'Admin') {
            echo "<script>alert('Login successful! Welcome Faculty Admin.'); window.location.href='admin_dashboard.php';</script>";
        } elseif ($_SESSION['role'] == 'Committee') {
            echo "<script>alert('Login successful! Welcome Club Committee.'); window.location.href='committee_dashboard.php';</script>";
        } elseif ($_SESSION['role'] == 'Student') {
            echo "<script>alert('Login successful! Welcome Student.'); window.location.href='student_dashboard.php';</script>";
        }
        exit();
    } else {
        // kalau data x match atau tak aktif, keluar alert ralat ni
        echo "<script>alert('Login Failed! Please ensure your Username, Password, and Role are correct.'); window.location.href='login.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FK SCEMS - Login Page</title>
    <style>
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 0; 
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(rgba(44, 62, 80, 0.4), rgba(44, 62, 80, 0.4)), url('../assets/bg.jpeg') no-repeat center center;
            background-size: cover;
        }
        /* box tengah utk form login */
        .login-container { 
            background: rgba(255, 255, 255, 0.95); 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.2); 
            width: 100%; 
            max-width: 400px; 
            box-sizing: border-box;
        }
        .login-container h2 { 
            text-align: center; 
            color: #2c3e50; 
            margin-bottom: 5px;
            font-size: 22px;
        }
        .login-container p {
            text-align: center;
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 0;
            margin-bottom: 30px;
        }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; color: #34495e; font-size: 14px; }
        input[type="text"], input[type="password"], select { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ccc; 
            border-radius: 6px; 
            box-sizing: border-box; 
            font-size: 14px;
        }
        input[type="text"]:focus, input[type="password"]:focus, select:focus {
            border-color: #3498db;
            outline: none;
        }
        .btn-login { 
            background-color: #2c3e50; 
            color: white; 
            padding: 12px; 
            border: none; 
            border-radius: 6px; 
            cursor: pointer; 
            font-size: 16px; 
            font-weight: bold;
            width: 100%; 
            margin-top: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-login:hover { background-color: #1a252f; }
    </style>
</head>
<body>

    <div class="login-container">
        <h2>FK SCEMS</h2>
        <p>Student Club & Event Management System</p>
        
        <form action="login.php" method="POST">
            
            <div class="form-group">
                <label for="username">USERNAME</label>
                <input type="text" id="username" name="username" required placeholder="Enter your username">
            </div>

            <div class="form-group">
                <label for="password">PASSWORD</label>
                <input type="password" id="password" name="password" required placeholder="Enter your password">
            </div>

            <div class="form-group">
                <label for="role">LOGIN AS (USER ROLE)</label>
                <select id="role" name="role" required>
                    <option value="" disabled selected>-- Select Your Role --</option>
                    <option value="Admin">Administrator (FK Staff)</option>
                    <option value="Committee">Committee Member</option>
                    <option value="Student">Undergraduate / Postgraduate Student</option>
                </select>
            </div>

            <button type="submit" name="btn_login" class="btn-login">SIGN IN</button>
        </form>
    </div>

</body>
</html>