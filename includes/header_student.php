<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$name = $_SESSION['name'] ?? "STUDENT";

?>


<header class="student-header">

    <div class="header-left">

        <img src="../assets/UMPSA.png" class="header-logo">

        <span class="dots-separator">•••</span>

        <span class="system-name">
            FK SCEMS
        </span>

    </div>



    <div class="header-right">


        <i class="fa-regular fa-bell icon-btn"></i>



        <div class="profile-container">


            <div class="profile-trigger" onclick="toggleDropdown()">


                <div class="avatar-circle">

                    <i class="fa-solid fa-user"></i>

                </div>


                <span>

                    <?php echo strtoupper($name); ?>

                    <i class="fa-solid fa-chevron-down"></i>

                </span>


            </div>




            <div id="profileDropdown" class="dropdown-menu">


                <a href="../module1/profile.php">

                    <i class="fa-solid fa-circle-user"></i>

                    My Profile

                </a>



                <a href="../module1/logout.php">

                    <i class="fa-solid fa-power-off"></i>

                    Logout

                </a>


            </div>


        </div>


    </div>


</header>



<script>

    function toggleDropdown() {

        document
            .getElementById("profileDropdown")
            .classList.toggle("show");

    }

</script>



<style>
    /* =========================
   STUDENT HEADER
========================= */


    .student-header {

        width: 100%;

        height: 80px;


        background: white;


        border-bottom: 3px solid #000;


        display: flex;


        align-items: center;


        justify-content: space-between;


        padding: 0 35px;


        box-sizing: border-box;


    }



    /* LEFT SIDE */


    .header-left {

        display: flex;

        align-items: center;

        gap: 15px;

    }



    .header-logo {

        width: 55px;

        height: auto;

    }



    .dots-separator {

        font-size: 25px;

        font-weight: 900;

        letter-spacing: 3px;

    }



    .system-name {

        font-size: 1.4rem;

        font-weight: 900;

    }




    /* RIGHT SIDE */


    .header-right {

        display: flex;

        align-items: center;

        gap: 25px;

    }



    .icon-btn {

        font-size: 22px;

    }





    /* PROFILE */


    .profile-container {

        position: relative;

    }



    .profile-trigger {


        display: flex;

        align-items: center;


        gap: 12px;


        cursor: pointer;


        padding: 5px 15px;


        background: white;


        border-radius: 50px;


        border: 1px solid #eee;


        font-weight: 800;


    }



    .avatar-circle {


        width: 38px;

        height: 38px;


        border-radius: 50%;


        background: #e5e7eb;


        display: flex;


        align-items: center;


        justify-content: center;


    }





    /* DROPDOWN */


    .dropdown-menu {


        display: none;


        position: absolute;


        top: 55px;


        right: 0;


        background: white;


        width: 220px;


        border-radius: 12px;


        border: 1px solid #ddd;


        box-shadow:
            0 10px 25px rgba(0, 0, 0, .15);


        padding: 8px 0;


        z-index: 9999;


    }



    .dropdown-menu.show {

        display: block;

    }



    .dropdown-menu a {


        display: flex;


        align-items: center;


        gap: 12px;


        padding: 12px 18px;


        color: black;


        text-decoration: none;


        font-size: .9rem;


        font-weight: 700;


    }



    .dropdown-menu a:hover {


        background: #f3f4f6;


    }



    .dropdown-menu a:last-child {


        color: #dc2626;


    }
</style>