<?php
include '../config.php';
?>

<!DOCTYPE html>
<html>
<head>

    <title>My Participation</title>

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
        }

        .main-container{
            display:flex;
            min-height:100vh;
        }

        .sidebar{
            width:220px;
            background:rgba(255,255,255,0.92);
            border-right:1px solid #ddd;
            backdrop-filter:blur(3px);
        }

        .logo{
            height:80px;
            display:flex;
            align-items:center;
            padding-left:20px;
            border-bottom:1px solid #ddd;
            font-size:24px;
            font-weight:bold;
        }

        .menu a{
            display:block;
            padding:18px 25px;
            text-decoration:none;
            color:black;
            border-bottom:1px solid #eee;
            font-size:13px;
            font-weight:bold;
            letter-spacing:1px;
        }

        .menu a.active{
            background:#dcdcdc;
        }

        .menu a:hover{
            background:#efefef;
        }

        .content{
            flex:1;
            padding:30px;

        }

        .topbar{
            height:60px;
            background:rgba(255,255,255,0.92);
            border:1px solid #ddd;
            display:flex;
            justify-content:flex-end;
            align-items:center;
            padding:0 20px;
            margin-bottom:20px;
            backdrop-filter:blur(3px);
        }

        .user{
            font-weight:bold;
            font-size:14px;
        }

        .page-title{
            font-size:35px;
            font-weight:bold;
            margin-bottom:5px;
        }

        .breadcrumb{
            font-size:12px;
            color:gray;
            letter-spacing:1px;
            margin-bottom:20px;
        }

        .line{
            border-bottom:2px solid black;
            margin-bottom:20px;
        }

        .cards{
            display:flex;
            gap:15px;
            margin-bottom:20px;
        }

        .card{
            flex:1;
            background:white;
            border:1px solid #ddd;
            padding:20px;
        }

        .card-title{
            font-size:11px;
            color:gray;
            font-weight:bold;
            margin-bottom:10px;
            letter-spacing:1px;
        }

        .card-value{
            font-size:22px;
            font-weight:bold;
        }

        table{
            width:100%;
            border-collapse:collapse;
            background:white;
        }

        th{
            background:#dcdcdc;
            padding:15px;
            font-size:13px;
        }

        td{
            padding:15px;
            text-align:center;
            border-bottom:1px solid #eee;
            font-size:13px;
            font-weight:bold;
        }

        .status{
            border:1px solid #aaa;
            padding:5px 10px;
            display:inline-block;
            font-size:10px;
        }

    </style>

</head>

<body>

<div class="main-container">

    <!-- SIDEBAR -->

    <div class="sidebar">

        <div class="logo">
            FK SCEMS
        </div>

        <div class="menu">

            <a href="#">
                DASHBOARD
            </a>

            <a href="#">
                EVENTS
            </a>

            <a href="my_participation.php" class="active">
                MY PARTICIPATION
            </a>

            <a href="#">
                LOGOUT
            </a>

        </div>

    </div>

    <!-- CONTENT -->

    <div class="content">

        <div class="topbar">

            <div class="user">
                STUDENT
            </div>

        </div>

        <div class="page-title">
            My Participation
        </div>

        <div class="breadcrumb">
            DASHBOARD / MY PARTICIPATION
        </div>

        <div class="line"></div>

        <!-- CARDS -->

        <div class="cards">

            <div class="card">

                <div class="card-title">
                    TOTAL POINTS
                </div>

                <div class="card-value">
                    85
                </div>

            </div>

            <div class="card">

                <div class="card-title">
                    RANKING
                </div>

                <div class="card-value">
                    #7
                </div>

            </div>

            <div class="card">

                <div class="card-title">
                    LEVEL
                </div>

                <div class="card-value">
                    HIGHLY ACTIVE
                </div>

            </div>

            <div class="card">

                <div class="card-title">
                    EVENTS JOINED
                </div>

                <div class="card-value">
                    12 EVENTS
                </div>

            </div>

        </div>

        <!-- TABLE -->

        <table>

            <tr>

                <th>NO.</th>

                <th>EVENT NAME</th>

                <th>DATE</th>

                <th>POSITION</th>

                <th>ATTENDANCE STATUS</th>

                <th>POINT EARNED</th>

            </tr>

            <tr>

                <td>1</td>

                <td>AI WORKSHOP</td>

                <td>25/05/2025</td>

                <td>Participant</td>

                <td>

                    <div class="status">
                        PRESENT
                    </div>

                </td>

                <td>
                    +10
                </td>

            </tr>

            <tr>

                <td>2</td>

                <td>LEADERSHIP CAMP</td>

                <td>18/05/2025</td>

                <td>Volunteer</td>

                <td>

                    <div class="status">
                        LATE
                    </div>

                </td>

                <td>
                    +5
                </td>

            </tr>

            <tr>

                <td>3</td>

                <td>SPORTS DAY</td>

                <td>10/05/2025</td>

                <td>Participant</td>

                <td>

                    <div class="status">
                        ABSENT
                    </div>

                </td>

                <td>
                    -10
                </td>

            </tr>

        </table>

    </div>

</div>

</body>
</html>