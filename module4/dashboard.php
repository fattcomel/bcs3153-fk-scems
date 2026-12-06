<?php

include("../config.php");


// =======================
// TOTAL EVENTS
// =======================

$totalEventsQuery = mysqli_query($conn,
"SELECT COUNT(*) AS total FROM events");

$totalEvents = mysqli_fetch_assoc($totalEventsQuery);


// =======================
// TOTAL PARTICIPATION
// =======================

$totalParticipationQuery = mysqli_query($conn,
"SELECT COUNT(*) AS total FROM attendance");

$totalParticipation = mysqli_fetch_assoc($totalParticipationQuery);


// =======================
// ATTENDANCE RATE
// =======================

$attendanceRateQuery = mysqli_query($conn,
"SELECT 
IFNULL(
ROUND(
SUM(attendance_status='Present') / COUNT(*) * 100,1
),0) AS rate
FROM attendance");

$attendanceRate = mysqli_fetch_assoc($attendanceRateQuery);


// =======================
// ACTIVE STUDENTS
// =======================

$activeStudentsQuery = mysqli_query($conn,
"SELECT COUNT(DISTINCT user_id) AS total
FROM attendance");

$activeStudents = mysqli_fetch_assoc($activeStudentsQuery);


// =======================
// TOTAL POINTS
// =======================

$totalPointsQuery = mysqli_query($conn,
"SELECT IFNULL(SUM(points_earned),0) AS total
FROM attendance");

$totalPoints = mysqli_fetch_assoc($totalPointsQuery);



// =======================
// ATTENDANCE BY CLUB
// =======================

$clubQuery=mysqli_query($conn,

"SELECT 
clubs.club_name,
COUNT(attendance.attendance_id) AS total

FROM attendance

JOIN events
ON attendance.event_id=events.event_id

JOIN clubs
ON events.club_id=clubs.club_id

GROUP BY clubs.club_id"

);


$clubName=[];
$clubTotal=[];


while($row=mysqli_fetch_assoc($clubQuery)){

$clubName[]=$row['club_name'];
$clubTotal[]=$row['total'];

}



// =======================
// ATTENDANCE RATE EVENT
// =======================

$eventQuery=mysqli_query($conn,

"SELECT
events.title,

ROUND(
SUM(attendance_status='Present')
/
COUNT(attendance_id)*100,1
) AS rate

FROM attendance

JOIN events
ON attendance.event_id=events.event_id

GROUP BY events.event_id"

);


$eventName=[];
$eventRate=[];


while($row=mysqli_fetch_assoc($eventQuery)){

$eventName[]=$row['title'];
$eventRate[]=$row['rate'];

}



// =======================
// PARTICIPATION TREND
// =======================

$trendQuery=mysqli_query($conn,

"SELECT

MONTHNAME(checkin_time) AS month,

COUNT(attendance_id) AS total

FROM attendance

GROUP BY MONTH(checkin_time)

ORDER BY MONTH(checkin_time)"

);


$trendMonth=[];
$trendTotal=[];


while($row=mysqli_fetch_assoc($trendQuery)){

$trendMonth[]=$row['month'];

$trendTotal[]=$row['total'];

}



// =======================
// POINT DISTRIBUTION
// =======================

$pointQuery=mysqli_query($conn,

"SELECT

SUM(points_earned < 20) AS warning,

SUM(points_earned BETWEEN 20 AND 49) AS certificate,

SUM(points_earned BETWEEN 50 AND 79) AS active,

SUM(points_earned >=80) AS outstanding

FROM attendance"

);


$point=mysqli_fetch_assoc($pointQuery);




// =======================
// ACTIVE STUDENTS TABLE
// =======================

$studentQuery=mysqli_query($conn,

"SELECT

users.name,

SUM(points_earned) AS total

FROM attendance

JOIN users

ON attendance.user_id=users.user_id

GROUP BY users.user_id

ORDER BY total DESC

LIMIT 5"

);




// =======================
// ACTIVE CLUB TABLE
// =======================


$activeClubQuery=mysqli_query($conn,

"SELECT

clubs.club_name,

SUM(points_earned) AS total


FROM attendance


JOIN events

ON attendance.event_id=events.event_id


JOIN clubs

ON events.club_id=clubs.club_id


GROUP BY clubs.club_id


ORDER BY total DESC


LIMIT 5"

);



?>


<!DOCTYPE html>


<html>


<head>


<title>Dashboard</title>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<style>


body{

margin:0;
font-family:Arial;

background-image: url("images/background.jpeg");
background-size: cover;
background-position: center;
background-repeat: no-repeat;
background-attachment: fixed;

}


.container{

display:flex;

}


/* SIDEBAR */


.sidebar{

width:220px;
height:100vh;

background:rgba(255,255,255,0.85);

border-right:1px solid #ddd;

backdrop-filter: blur(8px);

}


.logo{

padding:20px;
font-size:20px;
font-weight:bold;

}


.sidebar a{

display:block;
padding:15px;
text-decoration:none;
color:black;

}



/* MAIN */


.main{

padding:20px;
width:100%;

}



/* CARDS */


.cards{

display:grid;
grid-template-columns:repeat(5,1fr);
gap:12px;

}


.card, .box{

background:rgba(255,255,255,0.85);
padding:15px;
border-radius:10px;

}


.card h2{

margin:5px 0;

}




/* CHARTS */


.charts{

display:grid;
grid-template-columns:repeat(2,1fr);
gap:15px;
margin-top:20px;

}




.chart-box{

height:280px;

}


canvas{

max-height:210px !important;

}



/* TABLE */


.tables{

display:grid;
grid-template-columns:repeat(2,1fr);
gap:15px;
margin-top:20px;

}


table{

width:100%;
border-collapse:collapse;

}


th,td{

padding:10px;
border-bottom:1px solid #ddd;

}


</style>


</head>




<body>


<div class="container">


<div class="sidebar">


<div class="logo">

FK SCEMS

</div>


<a>Dashboard</a>

<a>Attendance</a>

<a>Participation</a>

<a>Reports</a>


</div>




<div class="main">


<h2>Participation & Attendance Dashboard</h2>




<div class="cards">


<div class="card">

Total Events

<h2><?= $totalEvents['total']; ?></h2>

</div>


<div class="card">

Total Participation

<h2><?= $totalParticipation['total']; ?></h2>

</div>


<div class="card">

Attendance Rate

<h2><?= $attendanceRate['rate']; ?>%</h2>

</div>


<div class="card">

Active Students

<h2><?= $activeStudents['total']; ?></h2>

</div>


<div class="card">

Total Points

<h2><?= $totalPoints['total']; ?></h2>

</div>


</div>




<div class="charts">


<div class="box chart-box">

<h3>Attendance By Club</h3>

<canvas id="clubChart"></canvas>

</div>



<div class="box chart-box">

<h3>Attendance Rate Per Event</h3>

<canvas id="eventChart"></canvas>

</div>



<div class="box chart-box">

<h3>Participation Trend</h3>

<canvas id="trendChart"></canvas>

</div>




<div class="box chart-box">

<h3>Point Distribution</h3>

<canvas id="pointChart"></canvas>

</div>


</div>





<div class="tables">


<div class="box">


<h3>Most Active Students</h3>


<table>


<tr>

<th>Rank</th>

<th>Name</th>

<th>Points</th>

</tr>


<?php

$r=1;

while($s=mysqli_fetch_assoc($studentQuery)){


echo "

<tr>

<td>$r</td>

<td>{$s['name']}</td>

<td>{$s['total']}</td>

</tr>

";


$r++;

}


?>


</table>


</div>




<div class="box">


<h3>Most Active Club By Total Points</h3>


<table>


<tr>

<th>Rank</th>

<th>Club</th>

<th>Points</th>

</tr>



<?php

$r=1;


while($c=mysqli_fetch_assoc($activeClubQuery)){


echo "

<tr>

<td>$r</td>

<td>{$c['club_name']}</td>

<td>{$c['total']}</td>

</tr>

";


$r++;

}


?>


</table>


</div>



</div>


</div>


</div>




<script>


const options={

responsive:true,

maintainAspectRatio:false

};




new Chart(clubChart,{

type:'bar',

data:{

labels:<?= json_encode($clubName); ?>,

datasets:[{

label:'Attendance',

data:<?= json_encode($clubTotal); ?>

}]

},

options:options

});




new Chart(eventChart,{

type:'bar',

data:{

labels:<?= json_encode($eventName); ?>,

datasets:[{

label:'Attendance %',

data:<?= json_encode($eventRate); ?>

}]

},

options:options

});





new Chart(trendChart,{

type:'line',

data:{

labels:<?= json_encode($trendMonth); ?>,

datasets:[{

label:'Participation',

data:<?= json_encode($trendTotal); ?>,

tension:0.4

}]

},

options:options

});




new Chart(pointChart,{

type:'doughnut',

data:{

labels:['Warning','Certificate','Active','Outstanding'],

datasets:[{

data:[

<?= $point['warning'] ?? 0 ?>,

<?= $point['certificate'] ?? 0 ?>,

<?= $point['active'] ?? 0 ?>,

<?= $point['outstanding'] ?? 0 ?>

]

}]

},

options:options

});



</script>



</body>


</html>