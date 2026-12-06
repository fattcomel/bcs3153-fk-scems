<?php
session_start();
include "../config.php";

if (
    !isset($_SESSION['role']) ||
    strtolower(trim($_SESSION['role'])) !== 'admin'
) {
    header("Location: ../module1/login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: user_registration.php");
    exit();
}

$user_id = intval($_GET['id']);

$query = "SELECT * FROM users WHERE user_id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    header("Location: user_registration.php");
    exit();
}

if (isset($_POST['update_member'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $role = strtolower(mysqli_real_escape_string($conn, trim($_POST['role'])));

    $update_query = "UPDATE users SET name = '$name', email = '$email', role = '$role' WHERE user_id = $user_id";

    if (mysqli_query($conn, $update_query)) {
        header("Location: user_registration.php?msg=UpdatedSuccessfully");
        exit();
    } else {
        echo "<script>alert('Error updating record: " . mysqli_error($conn) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member | FK SCEMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --black: #000000;
            --white: #ffffff;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(rgba(255,255,255,0.4), rgba(255,255,255,0.4)), url('../assets/bg.jpeg');
            background-size: cover;
            background-position: center;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .edit-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(15px);
            border: 3px solid var(--black);
            width: 450px;
            padding: 40px;
            box-shadow: 10px 10px 0px rgba(0,0,0,1);
        }

        .card-title {
            font-size: 2rem;
            font-weight: 900;
            margin-top: 0;
            text-transform: uppercase;
            letter-spacing: -1px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 900;
            text-transform: uppercase;
            font-size: 0.85rem;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="email"],
        select {
            width: 100%;
            padding: 12px;
            border: 2px solid var(--black);
            font-weight: 700;
            font-size: 1rem;
            background: white;
            box-sizing: border-box;
        }

        input[readonly] {
            background: #e5e7eb;
            cursor: not-allowed;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 14px;
            font-weight: 900;
            text-transform: uppercase;
            border: 2px solid var(--black);
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn-save {
            background: var(--black);
            color: var(--white);
        }

        .btn-save:hover {
            background: #22c55e;
            color: white;
            border-color: #22c55e;
        }

        .btn-cancel {
            background: white;
            color: var(--black);
        }

        .btn-cancel:hover {
            background: #f3f4f6;
        }
    </style>
</head>
<body>

    <div class="edit-card">
        <h2 class="card-title">Modify Member</h2>
        <hr style="border: 0; border-top: 3px solid var(--black); margin-bottom: 25px;">

        <form action="" method="POST">
            <div class="form-group">
                <label>User ID</label>
                <input type="text" value="<?php echo htmlspecialchars($user['user_id']); ?>" readonly>
            </div>

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label>System Access Role</label>
                <select name="role">
                    <option value="admin" <?php if (strtolower($user['role']) == 'admin') echo 'selected'; ?>>ADMIN</option>
                    <option value="student" <?php if (strtolower($user['role']) == 'student') echo 'selected'; ?>>STUDENT</option>
                    <option value="committee" <?php if (strtolower($user['role']) == 'committee') echo 'selected'; ?>>COMMITTEE</option>
                </select>
            </div>

            <div class="btn-group">
                <button type="submit" name="update_member" class="btn btn-save">
                    <i class="fa-solid fa-floppy-disk"></i> Save Changes
                </button>
                <a href="user_registration.php" class="btn btn-cancel">Cancel</a>
            </div>
        </form>
    </div>

</body>
</html>