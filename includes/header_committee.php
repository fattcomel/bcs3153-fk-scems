<header class="committee-header">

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
                    COMMITTEE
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



<style>

/* COMMITTEE HEADER STYLE */

.committee-header {

    height:75px;

    background:rgba(255,255,255,0.95);

    display:flex;

    align-items:center;

    justify-content:space-between;

    padding:0 40px;

    border-bottom:1px solid #ddd;

}


.header-left {

    display:flex;

    align-items:center;

    gap:20px;

}


.header-logo {

    height:50px;

    width:auto;

    object-fit:contain;

}


.dots-separator {

    color:#000;

    font-size:1.8rem;

    letter-spacing:5px;

}


.system-name {

    font-weight:900;

    font-size:1.4rem;

}


.header-right {

    display:flex;

    align-items:center;

    gap:25px;

}


.icon-btn {

    font-size:1.2rem;

}



.profile-container {

    position:relative;

}



.profile-trigger {

    display:flex;

    align-items:center;

    gap:12px;

    cursor:pointer;

    padding:5px 15px;

    background:white;

    border-radius:50px;

}



.avatar-circle {

    width:38px;

    height:38px;

    background:#000;

    color:white;

    border-radius:50%;

    display:flex;

    align-items:center;

    justify-content:center;

}



.dropdown-menu {

    display:none;

    position:absolute;

    top:55px;

    right:0;

    background:white;

    width:220px;

    border-radius:12px;

    border:1px solid #ddd;

    box-shadow:0 10px 25px rgba(0,0,0,.15);

    z-index:9999;

}



.dropdown-menu.show {

    display:block;

}



.dropdown-menu a {

    display:flex;

    gap:12px;

    padding:12px 18px;

    text-decoration:none;

    color:black;

    font-weight:700;

}



.dropdown-menu a:last-child {

    color:#dc2626;

}


</style>



<script>

function toggleDropdown(){

    document
    .getElementById("profileDropdown")
    .classList
    .toggle("show");

}

</script>

<style>

.committee-header {
    height:75px;
    background:rgba(255,255,255,0.95);

    display:flex;
    align-items:center;
    justify-content:space-between;

    padding:0 40px;

    border-bottom:1px solid #ddd;
}


.header-left {

    display:flex;

    align-items:center;

    gap:20px;

}


.header-logo {

    height:50px;

    width:auto;

    object-fit:contain;

}


.dots-separator {

    font-size:1.8rem;

    letter-spacing:5px;

}


.system-name {

    font-size:1.4rem;

    font-weight:900;

}


.header-right {

    display:flex;

    align-items:center;

    gap:25px;

}


.profile-trigger {

    display:flex;

    align-items:center;

    gap:12px;

    background:white;

    padding:5px 15px;

    border-radius:50px;

    cursor:pointer;

}


.avatar-circle {

    width:38px;

    height:38px;

    border-radius:50%;

    background:black;

    color:white;

    display:flex;

    align-items:center;

    justify-content:center;

}

</style>