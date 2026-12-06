<?php
session_start();
// check role, kalau bukan committee tendang keluar
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'Committee') {
    echo "<script>alert('Access denied! Only Committee members are allowed.'); window.location.href='login.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FK SCEMS - New Event Creation</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; }
        /* container box utk form */
        .form-container { max-width: 600px; background: white; margin: 30px auto; padding: 30px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h2 { color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #34495e; }
        input[type="text"], input[type="date"], input[type="time"], input[type="number"], textarea { 
            width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; 
        }
        /* style utk button submit ngan cancel */
        .btn-submit { background-color: #3498db; color: white; padding: 12px 20px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        .btn-submit:hover { background-color: #2980b9; }
        .btn-cancel { background-color: #e74c3c; color: white; text-align: center; display: block; padding: 10px; margin-top: 10px; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>

    <div class="form-container">
        <h2>New Event Creation</h2>
        
        <form action="process_event_creation.php" method="POST">
            
            <div class="form-group">
                <label for="event_name">Event Name:</label>
                <input type="text" id="event_name" name="event_name" required placeholder="e.g., ROBOTICS WORKSHOP">
            </div>

            <div class="form-group">
                <label for="event_date">Date:</label>
                <input type="date" id="event_date" name="event_date" required>
            </div>

            <div class="form-group">
                <label for="start_time">Start Time:</label>
                <input type="time" id="start_time" name="start_time" required>
            </div>

            <div class="form-group">
                <label for="end_time">End Time:</label>
                <input type="time" id="end_time" name="end_time" required>
            </div>

            <div class="form-group">
                <label for="venue">Location:</label>
                <input type="text" id="venue" name="venue" required placeholder="e.g., ROBOTICS LAB, CS3-06">
            </div>

            <div class="form-group">
                <label for="event_description">Description:</label>
                <textarea id="event_description" name="event_description" rows="4" placeholder="Enter specific details regarding the club event..."></textarea>
            </div>

            <div class="form-group">
                <label for="max_participants">Max Participants:</label>
                <input type="number" id="max_participants" name="max_participants" min="1" required placeholder="e.g., 100">
            </div>

            <button type="submit" name="submit_event" class="btn-submit">SUBMIT</button>
            <a href="committee_dashboard.php" class="btn-cancel">CANCEL</a>
        </form>
    </div>

</body>
</html>