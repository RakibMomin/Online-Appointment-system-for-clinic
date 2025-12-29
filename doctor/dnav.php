<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container">

        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <i class="fas fa-stethoscope text-primary fs-3"></i>
            <span class="fs-4 fw-bold text-dark">MediBook</span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Nav Items -->
        <div class="collapse navbar-collapse" id="navbarContent">

            <ul class="navbar-nav ms-auto align-items-center">

                <!-- Welcome Text -->
                <li class="nav-item me-3">
                    <span class="text-dark fw-bold">
                        Welcome, Dr. <?php echo $_SESSION['first_name']; ?>!
                    </span>
                </li>

                <!-- Dashboard -->
                <li class="nav-item">
                    <a href="index.php" class="nav-link">Dashboard</a>
                </li>

                <!-- My Appointments -->
                <li class="nav-item">
                    <a href="appointments.php" class="nav-link">My Appointments</a>
                </li>

                <!-- Manage Schedule (NEW) -->
                <li class="nav-item">
                    <a href="schedule.php" class="nav-link">Manage Schedule</a>
                </li>

               

                <!-- Profile -->
                <li class="nav-item">
                    <a href="profile.php" class="nav-link">Profile</a>
                </li>

                <!-- Logout -->
                <li class="nav-item">
                    <a href="../logout.php" class="btn btn-outline-danger ms-3 px-4">Logout</a>
                </li>

            </ul>

        </div>
    </div>
</nav>
