<?php
include '../config.php';

$id = $_GET['id'];

$sql = "SELECT * FROM users
        WHERE user_id='$id'";

$result = mysqli_query($conn, $sql);

$row = mysqli_fetch_assoc($result);

if(isset($_POST['update'])){

    $points = $_POST['points'];

    $update = "UPDATE attendance

               SET points_earned = points_earned + '$points'

               WHERE user_id='$id'";

    mysqli_query($conn, $update);

    header("Location:participation_points.php");

}
?>

<!DOCTYPE html>
<html>
<head>

<title>Edit Points</title>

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
    width:500px;
    background:rgba(255,255,255,0.9);
    padding:40px;
    border:1px solid #ddd;
}

h2{
    margin-bottom:30px;
    font-size:35px;
}

label{
    display:block;
    margin-bottom:10px;
    font-weight:bold;
}

input{
    width:100%;
    padding:14px;
    margin-bottom:25px;
    border:1px solid #ccc;
    font-size:15px;
}

button{
    background:black;
    color:white;
    padding:14px 25px;
    border:none;
    cursor:pointer;
    font-weight:bold;
}

</style>

</head>

<body>

<div class="box">

<h2>Update Participation Points</h2>

<form method="POST">

<label>Student Name</label>

<input type="text"

value="<?php echo $row['name']; ?>"

readonly>

<label>Add Additional Points</label>

<input type="number"
name="points"
placeholder="Enter additional points"
required>

<button type="submit"
name="update">

UPDATE POINTS

</button>

</form>

</div>

</body>
</html>