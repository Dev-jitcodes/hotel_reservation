<?php
// admin/sidebar.php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!-- Sidebar -->
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="dashboard.php">
        <div class="sidebar-brand-text mx-3">HOMELY ADMIN</div>
    </a>

    <!-- Divider -->
    <hr class="sidebar-divider my-0">

    <!-- Nav Item - Dashboard -->
    <li class="nav-item <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="dashboard.php">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <div class="sidebar-heading">Management</div>

    <?php if ($_SESSION['staff_role'] === 'Admin'): ?>
    <!-- Nav Item - Hotels -->
    <li class="nav-item <?php echo ($current_page === 'manage_hotels.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_hotels.php">
            <i class="fas fa-fw fa-building"></i>
            <span>Hotels</span>
        </a>
    </li>

    <!-- Nav Item - Branch -->
    <li class="nav-item <?php echo ($current_page === 'manage_branches.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_branches.php">
            <i class="fas fa-fw fa-home"></i>
            <span>Branches</span>
        </a>
    </li>

    <!-- Nav Item - Manage Homepage -->
    <li class="nav-item <?php echo ($current_page === 'manage_homepage.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_homepage.php">
            <i class="fas fa-fw fa-desktop"></i>
            <span>Manage Homepage</span>
        </a>
    </li>
    <?php endif; ?>

    <!-- Nav Item - Rooms -->
    <li class="nav-item <?php echo ($current_page === 'manage_rooms.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_rooms.php">
            <i class="fas fa-fw fa-bed"></i>
            <span>Rooms</span>
        </a>
    </li>

    <?php if ($_SESSION['staff_role'] === 'Admin' || $_SESSION['staff_role'] === 'Branch Admin'): ?>
    <!-- Nav Item - Payment Settings -->
    <li class="nav-item <?php echo ($current_page === 'branch_payment.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="branch_payment.php">
            <i class="fas fa-fw fa-credit-card"></i>
            <span>Payment Settings</span>
        </a>
    </li>

    <!-- Nav Item - Staff -->
    <li class="nav-item <?php echo ($current_page === 'manage_staff.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_staff.php">
            <i class="fas fa-fw fa-user-tie"></i>
            <span>Staff / Reception</span>
        </a>
    </li>
    <?php endif; ?>

    <?php if ($_SESSION['staff_role'] === 'Branch Admin'): ?>
    <!-- Nav Item - Users -->
    <li class="nav-item <?php echo ($current_page === 'manage_users.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_users.php">
            <i class="fas fa-fw fa-user"></i>
            <span>Customers / Users</span>
        </a>
    </li>
    <?php endif; ?>

    <!-- Nav Item - Bookings -->
    <li class="nav-item <?php echo ($current_page === 'manage_bookings.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_bookings.php">
            <i class="fas fa-fw fa-calendar-check"></i>
            <span><?php echo ($_SESSION['staff_role'] === 'Admin') ? 'Bookings Analytics' : 'Bookings & Reservations'; ?></span>
        </a>
    </li>

    <!-- Nav Item - Inquiries -->
    <li class="nav-item <?php echo ($current_page === 'manage_inquiries.php') ? 'active' : ''; ?>">
        <a class="nav-link" href="manage_inquiries.php">
            <i class="fas fa-fw fa-envelope"></i>
            <span>Customer Inquiries</span>
        </a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>

</ul>
<!-- End of Sidebar -->
