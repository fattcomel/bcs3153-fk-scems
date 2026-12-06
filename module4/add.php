<?php
include '../config.php';

$event_id = 1;

if(isset($_GET['event_id'])){

    $event_id = $_GET['event_id'];

}

if(isset($_POST['submit'])){

    $user_id = $_POST['user_id'];

    $attendance_status = $_POST['attendance_status'];

    $remarks = $_POST['remarks'];

    if($attendance_status == "PRESENT"){

        $points = 10;

    }

    elseif($attendance_status == "LATE"){

        $points = 5;

    }

    else{

        $points = -10;

    }

    $checkin_time = date('H:i:s');

    $sql = "INSERT INTO attendance(

                user_id,
                event_id,
                attendance_status,
                remarks,
                checkin_time,
                points_earned

            )

            VALUES(

                '$user_id',
                '$event_id',
                '$attendance_status',
                '$remarks',
                '$checkin_time',
                '$points'

            )";

    mysqli_query($conn, $sql);

    header("Location:take_attendance.php?event_id=$event_id");

}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Add Attendance</title>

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
            padding:40px;
        }

        .box{
            width:650px;
            background:rgba(255,255,255,0.9);
            padding:40px;
            border:1px solid #ddd;
        }

        h2{
            font-size:40px;
            margin-bottom:30px;
        }

        label{
            display:block;
            margin-bottom:10px;
            font-size:17px;
            font-weight:bold;
        }

        select,
        input{
            width:100%;
            padding:14px;
            margin-bottom:30px;
            border:1px solid #ccc;
            font-size:15px;
        }

        button{
            background:black;
            color:white;
            border:none;
            padding:14px 25px;
            cursor:pointer;
            font-weight:bold;
        }

    </style>

</head>

<body>

<div class="box">

<h2>Add Attendance</h2>

<form method="POST">

<label>Student Name</label>

<select name="user_id" required>

<?php

$user_sql = "SELECT * FROM users";

$user_result = mysqli_query($conn, $user_sql);

while($user = mysqli_fetch_assoc($user_result)){

?>

<option value="<?php echo $user['user_id']; ?>">

    <?php echo $user['name']; ?>

</option>

<?php

}

?>

</select>

<label>Attendance Status</label>

<select name="attendance_status">

    <option>PRESENT</option>

    <option>LATE</option>

    <option>ABSENT</option>

</select>

<label>Remarks</label>

<input type="text"
name="remarks"
placeholder="Enter remarks">

<button type="submit"
name="submit">

    SAVE ATTENDANCE

</button>

</form>

</div>

</body>
</html>