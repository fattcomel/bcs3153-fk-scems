<?php
include '../config.php';

$id = $_GET['id'];

$sql = "DELETE FROM attendance
        WHERE attendance_id='$id'";

mysqli_query($conn, $sql);

header("Location:index.php");
?>