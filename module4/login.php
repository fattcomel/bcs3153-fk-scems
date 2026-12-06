<?php
include '../config.php';
?>

<!DOCTYPE html>
<html>
<head>

    <title>Login</title>

    <style>

        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, sans-serif;
        }

        body{
            background-image:url('../assets/bg.jpeg');
            background-size:cover;
            background-position:center;
            background-repeat:no-repeat;
            background-attachment:fixed;

            display:flex;
            justify-content:center;
            align-items:center;
            height:100vh;
        }

        .login-box{
            width:400px;
            background:rgba(255,255,255,0.92);
            padding:40px;
            border-radius:10px;
            backdrop-filter:blur(4px);
            border:1px solid #ddd;
        }

        .title{
            text-align:center;
            font-size:32px;
            font-weight:bold;
            margin-bottom:10px;
        }

        .subtitle{
            text-align:center;
            color:gray;
            margin-bottom:30px;
            font-size:13px;
        }

        .input-group{
            margin-bottom:20px;
        }

        .input-group label{
            display:block;
            margin-bottom:8px;
            font-size:13px;
            font-weight:bold;
        }

        .input-group input,
        .input-group select{
            width:100%;
            padding:12px;
            border:1px solid #ccc;
        }

        .login-btn{
            width:100%;
            background:black;
            color:white;
            padding:12px;
            border:none;
            cursor:pointer;
            font-weight:bold;
            margin-top:10px;
        }

    </style>

</head>

<body>

<div class="login-box">

    <div class="title">
        FK SCEMS
    </div>

    <div class="subtitle">
        Club Event Management System
    </div>

<form method="POST">

    <div class="input-group">

        <label>Username</label>

        <input type="text" name="username" required>

    </div>

    <div class="input-group">

        <label>Password</label>

        <input type="password" name="password" required>

    </div>

    <div class="input-group">

        <label>Login As</label>

        <select name="role">

            <option value="committee">
                Committee
            </option>

            <option value="student">
                Student
            </option>

        </select>

    </div>

    <button type="submit"
    name="login"
    class="login-btn">

        LOGIN

    </button>

</form>

<?php

if(isset($_POST['login'])){

    $role = $_POST['role'];

    if($role == "committee"){

        header("Location:index.php");

    }

    else{

        header("Location:my_participation.php");

    }

}

?>

</div>

</body>
</html>