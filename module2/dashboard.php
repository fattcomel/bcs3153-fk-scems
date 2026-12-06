<?php include 'db.php'; ?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="wrapper">

<?php include 'sidebar.php'; ?>

<div class="main">

    <div class="topbar">
        <div>
            <h1>Dashboard</h1>
            <div class="breadcrumb">HOME / DASHBOARD</div>
        </div>
    </div>

    <div class="stats-grid">

        <div class="stat-card">
            <h3>Total Clubs</h3>
            <h2>
                <?php
                $clubs = $conn->query("SELECT * FROM clubs");
                echo $clubs->num_rows;
                ?>
            </h2>
        </div>

        <div class="stat-card">
            <h3>Total Committee Members</h3>
            <h2>
                <?php
                $members = $conn->query("SELECT * FROM committee");
                echo $members->num_rows;
                ?>
            </h2>
        </div>

    </div>

    </div>

</div>

</body>
</html>