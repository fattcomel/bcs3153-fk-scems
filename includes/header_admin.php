<header class="admin-header">

    <div class="header-left">
        <img src="../assets/UMPSA.png" class="header-logo">
        <span class="dots-separator">•••</span>
        <span class="system-name">FK SCEMS</span>
    </div>


    <div class="header-right">

        <i class="fa-regular fa-bell icon-btn"></i>


        <div class="profile-container">

            <div class="profile-trigger" onclick="toggleDropdown()">

                <div class="avatar-circle">
                    <i class="fa-solid fa-user"></i>
                </div>

                <span>
                    ADMIN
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
    /* PROFILE DROPDOWN */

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
    }

    .dropdown-menu {
        display: none;
        position: absolute;
        top: 55px;
        right: 0;

        background: white;
        width: 220px;

        border-radius: 12px;
        border: 1px solid #ddd;

        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);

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

        font-size: 0.9rem;
        font-weight: 700;
    }

    .dropdown-menu a:hover {
        background: #f3f4f6;
    }

    .dropdown-menu a:last-child {
        color: #dc2626;
    }
</style>