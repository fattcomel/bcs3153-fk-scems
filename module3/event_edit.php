<?php
// event_edit.php
session_start();
include('db_conn.php');

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Committee') {
    echo "<script>alert('Access denied!'); window.location.href='login.php';</script>";
    exit();
}

if (isset($_GET['id'])) {
    $event_id = intval($_GET['id']);
    $current_user_id = $_SESSION['user_id'];

    // Tarik data acara sedia ada milik committee ni
    $query_event = "SELECT * FROM events WHERE event_id = '$event_id' AND created_by = '$current_user_id'";
    $res_event = mysqli_query($conn, $query_event);

    if (mysqli_num_rows($res_event) == 0) {
        echo "<script>alert('Event not found or unauthorized access.'); window.location.href='committee_dashboard.php';</script>";
        exit();
    }

    $event = mysqli_fetch_assoc($res_event);
} else {
    header('Location: committee_dashboard.php');
    exit();
}

// Proses pembaruan data apabila butang UPDATE diklik
if (isset($_POST['update_event'])) {
    $event_name        = mysqli_real_escape_string($conn, $_POST['event_name']);
    $event_date        = mysqli_real_escape_string($conn, $_POST['event_date']);
    $start_time        = mysqli_real_escape_string($conn, $_POST['start_time']);
    $end_time          = mysqli_real_escape_string($conn, $_POST['end_time']);
    $venue             = mysqli_real_escape_string($conn, $_POST['venue']);
    $event_description = mysqli_real_escape_string($conn, $_POST['event_description']);
    $max_participants  = intval($_POST['max_participants']);

    $query_update = "UPDATE events SET 
                        event_name = '$event_name', 
                        event_date = '$event_date', 
                        start_time = '$start_time', 
                        end_time = '$end_time', 
                        venue = '$venue', 
                        event_description = '$event_description', 
                        max_participants = '$max_participants' 
                     WHERE event_id = '$event_id' AND created_by = '$current_user_id'";

    if (mysqli_query($conn, $query_update)) {
        echo "<script>alert('Event successfully updated!'); window.location.href='../module1/committee_dashboard.php';</script>";
        exit();
    } else {
        echo "Error updating record: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FK SCEMS - Edit Event</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; }
        .form-container { max-width: 600px; background: white; margin: 30px auto; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #34495e; }
        input[type="text"], input[type="date"], input[type="time"], input[type="number"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .btn-submit { background-color: #2ecc71; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; font-weight: bold;}
        .btn-submit:hover { background-color: #27ae60; }
        .btn-cancel { background-color: #e74c3c; color: white; text-align: center; display: block; padding: 10px; margin-top: 10px; text-decoration: none; border-radius: 4px; font-weight: bold;}
    </style>
</head>
<body>

    <div class="form-container">
        <h2>Modify Event Details</h2>
        
        <form action="event_edit.php?id=<?php echo $event_id; ?>" method="POST">
            <div class="form-group">
                <label>Event Name:</label>
                <input type="text" name="event_name" required value="<?php echo htmlspecialchars($event['event_name']); ?>">
            </div>

            <div class="form-group">
                <label>Date:</label>
                <input type="date" name="event_date" required value="<?php echo $event['event_date']; ?>">
            </div>

            <div class="form-group">
                <label>Start Time:</label>
                <input type="time" name="start_time" required value="<?php echo $event['start_time']; ?>">
            </div>

            <div class="form-group">
                <label>End Time:</label>
                <input type="time" name="end_time" required value="<?php echo $event['end_time']; ?>">
            </div>

            <div class="form-group">
                <label>Location:</label>
                <input type="text" name="venue" required value="<?php echo htmlspecialchars($event['venue']); ?>">
            </div>

            <div class="form-group">
                <label>Description:</label>
                <textarea name="event_description" rows="4"><?php echo htmlspecialchars($event['event_description']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Max Participants:</label>
                <input type="number" name="max_participants" min="1" required value="<?php echo $event['max_participants']; ?>">
            </div>

            <button type="submit" name="update_event" class="btn-submit">SAVE CHANGES</button>
            <a href="committee_dashboard.php" class="btn-cancel">CANCEL</a>
        </form>
    </div>

</body>
</html>