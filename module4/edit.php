<?php
include '../config.php';

$id = $_GET['id'];

$sql = "SELECT attendance.*,
               users.name

        FROM attendance

        INNER JOIN users

        ON attendance.user_id = users.user_id

        WHERE attendance.attendance_id='$id'";

$result = mysqli_query($conn, $sql);

$row = mysqli_fetch_assoc($result);

if(isset($_POST['update'])){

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

    $update = "UPDATE attendance

               SET

               attendance_status='$attendance_status',
               remarks='$remarks',
               points_earned='$points'

               WHERE attendance_id='$id'";

    mysqli_query($conn, $update);

    header("Location:take_attendance.php?event_id=".$row['event_id']);

}
?>

<!DOCTYPE html>
<html>
<head>

    <title>Edit Attendance</title>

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
            width:600px;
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

        input,
        select{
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

<h2>Edit Attendance</h2>

<form method="POST">

<label>Student Name</label>

<input type="text"

value="<?php echo $row['name']; ?>"

readonly>

<label>Attendance Status</label>

<select name="attendance_status">

    <option
    <?php
    if($row['attendance_status']=="PRESENT"){
        echo "selected";
    }
    ?>>
    PRESENT
    </option>

    <option
    <?php
    if($row['attendance_status']=="LATE"){
        echo "selected";
    }
    ?>>
    LATE
    </option>

    <option
    <?php
    if($row['attendance_status']=="ABSENT"){
        echo "selected";
    }
    ?>>
    ABSENT
    </option>

</select>

<label>Remarks</label>

<input type="text"
name="remarks"

value="<?php echo $row['remarks']; ?>">

<button type="submit"
name="update">

    UPDATE ATTENDANCE

</button>

</form>

</div>

</body>
</html>