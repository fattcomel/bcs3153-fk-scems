<?php
include '../config.php';

$id = $_GET['id'];

$delete = "DELETE FROM attendance

           WHERE user_id='$id'";

mysqli_query($conn, $delete);

header("Location:participation_points.php");
?>