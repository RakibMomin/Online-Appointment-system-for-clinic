<div class="d-flex vh-100">
        <div class="bg-primary text-white p-4" style="width: 16rem;">
            <div class="mb-4">
                <h1 class="h4 fw-bold">MediBook Admin</h1>
                <p class="text-primary-emphasis small">Welcome, <?php echo $_SESSION['first_name']; ?></p>
            </div>
            <nav class="nav flex-column">
                <a href="index.php" class="nav-link text-white bg-primary rounded mb-2 d-flex align-items-center gap-2">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a href="appointments.php" class="nav-link text-white rounded mb-2 d-flex align-items-center gap-2">
                    <i class="fas fa-calendar-alt"></i> Appointments
                </a>
                <a href="users.php" class="nav-link text-white rounded mb-2 d-flex align-items-center gap-2">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="doctors.php" class="nav-link text-white rounded mb-2 d-flex align-items-center gap-2">
                    <i class="fas fa-user-md"></i> Doctors
                </a>
                <a href="logout.php" class="nav-link text-white rounded mt-4 d-flex align-items-center gap-2">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </div>