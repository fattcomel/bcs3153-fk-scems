<?php
// includes/sidebar_committee.php

$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
/* ===========================
   COMMITTEE SIDEBAR STYLE
=========================== */

.sidebar {
    width: 240px;
    min-width: 240px;

    background: rgba(255, 255, 255, 0.85);

    border-right: 2px solid #000;

    display: flex;
    flex-direction: column;
}


.sidebar-brand {

    padding: 25px 22px;

    font-weight: 900;

    font-size: 1.3rem;

    text-transform: uppercase;

}


/* MENU */

.nav-menu {

    list-style: none;

    padding: 0;

    margin: 0;

}


.nav-item {

    border-bottom: none;

}


.nav-link {

    display: flex;

    align-items: center;

    gap: 15px;


    padding: 18px 22px;


    color: #000;

    text-decoration: none;


    font-weight: 900;

    font-size: 0.9rem;


    text-transform: uppercase;


    border-top: 2px solid #000;


    transition: 0.2s;

}


.nav-link i {

    width: 22px;

    text-align: center;

    font-size: 1rem;

}


.nav-link:hover {

    background: #f0f0f0;

}


.nav-link.active {

    background: #e5e7eb;

}


/* black line after last menu */

.last-item {

    border-bottom: 2px solid #000;

}



/* ===========================
   RESPONSIVE
=========================== */


@media (max-width:768px){


    .sidebar {

        width:200px;

        min-width:200px;

    }


    .sidebar-brand {

        font-size:1.1rem;

        padding:22px 18px;

    }


    .nav-link {

        font-size:0.8rem;

        padding:16px 18px;

        gap:12px;

    }


    .nav-link i {

        font-size:0.9rem;

    }

}



@media (max-width:480px){


    .sidebar {

        width:170px;

        min-width:170px;

    }


    .sidebar-brand {

        font-size:0.9rem;

        padding:18px 15px;

    }


    .nav-link {

        font-size:0.7rem;

        padding:14px 15px;

        gap:10px;

    }


    .nav-link i {

        width:18px;

        font-size:0.8rem;

    }

}


</style>


<aside class="sidebar">


    <div class="sidebar-brand">

        FK SCEMS

    </div>



    <nav class="nav-menu">


        <div class="nav-item">

            <a href="../module1/committee_dashboard.php"
               class="nav-link <?php echo $current_page == 'committee_dashboard.php' ? 'active' : ''; ?>">

                <i class="fa-solid fa-chart-line"></i>

                DASHBOARD

            </a>

        </div>




        <div class="nav-item">

            <a href="../module3/manage_events_committee.php"
               class="nav-link <?php echo $current_page == 'manage_events_committee.php' ? 'active' : ''; ?>">

                <i class="fa-solid fa-calendar-check"></i>

                EVENTS

            </a>

        </div>





        <div class="nav-item">

            <a href="../module4/participation_points_committee.php"
               class="nav-link <?php echo $current_page == 'participation_points_committee.php' ? 'active' : ''; ?>">

                <i class="fa-solid fa-star"></i>

                PARTICIPATION

            </a>

        </div>





        <div class="nav-item last-item">

            <a href="../module4/event_reports_committee.php"
               class="nav-link <?php echo $current_page == 'event_reports_committee.php' ? 'active' : ''; ?>">

                <i class="fa-solid fa-file-invoice"></i>

                REPORTS

            </a>

        </div>


    </nav>


</aside>