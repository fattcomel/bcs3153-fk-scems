<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
/* ===========================
   ADMIN SIDEBAR STYLE
=========================== */
.sidebar {
    width: 240px;
    background: rgba(255, 255, 255, 0.85);
    border-right: 2px solid #000;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}

.sidebar-brand {
    padding: 25px 22px;
    font-weight: 900;
    font-size: 1.3rem;
    text-transform: uppercase;
}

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

.last-item {
    border-bottom: 2px solid #000;
}

.logout-link .nav-link {
    color: #dc2626;
}

.logout-link .nav-link:hover {
    background: #fee2e2;
}
</style>

<aside class="sidebar">
    <div class="sidebar-brand">
        FK SCEMS
    </div>

    <nav class="nav-menu">
        <div class="nav-item">
            <a href="../module1/admin_dashboard.php"
                class="nav-link <?php echo $current_page == 'admin_dashboard.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-line"></i>
                DASHBOARD
            </a>
        </div>

        <div class="nav-item">
            <a href="../module1/user_registration.php"
                class="nav-link <?php echo $current_page == 'user_registration.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-users"></i>
                USERS
            </a>
        </div>

        <div class="nav-item">
            <a href="../module2/club.php"
                class="nav-link <?php echo $current_page == 'club.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-handshake"></i>
                CLUBS MANAGEMENT
            </a>
        </div>

        <div class="nav-item">
            <a href="../module3/manage_events.php"
                class="nav-link <?php echo $current_page == 'manage_events.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-check"></i>
                EVENTS MANAGEMENT
            </a>
        </div>

        <div class="nav-item">
            <a href="../module4/index.php"
                class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-clipboard-user"></i>
                ATTENDANCE
            </a>
        </div>

        <div class="nav-item">
            <a href="../module4/participation_points.php"
                class="nav-link <?php echo $current_page == 'participation_points.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-star"></i>
                PARTICIPATION POINTS
            </a>
        </div>

        <div class="nav-item">
            <a href="../module4/event_reports.php"
                class="nav-link <?php echo $current_page == 'event_reports.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-invoice"></i>
                REPORTS
            </a>
        </div>

        <div class="nav-item last-item logout-link">
            <a href="../module1/admin_dashboard.php?logout=1" class="nav-link">
                <i class="fa-solid fa-right-from-bracket"></i>
                LOGOUT
            </a>
        </div>
    </nav>
</aside>