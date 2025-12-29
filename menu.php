<!-- Navigation -->
    <nav class="navbar navbar-expand bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="fas fa-stethoscope text-primary fs-3"></i>
                <span class="fs-4 fw-bold ms-2 text-dark">MediBook</span>
            </a>
            <div class="d-none d-md-flex gap-4 ms-3">
                <a href="index.php" class="text-secondary text-decoration-none">Home</a>
                <a href="doctors.php" class="text-primary fw-semibold">Doctors</a>
            </div>
            <div class="d-flex align-items-center ms-auto gap-3">
                <?php if(isLoggedIn()): ?>
                    <?php if(isAdmin()): ?>
                        <a href="admin/index.php" class="btn btn-primary btn-sm">Admin Panel</a>
                        <?php else: ?>
                        <span class="text-secondary" onclick="window.location.href='profile.php'" style="cursor:pointer;">
                            Welcome, <?php echo $_SESSION['first_name']; ?>!
                        </span>
                    <?php endif; ?>
                    <a href="logout.php" class="text-secondary text-decoration-none">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="text-secondary text-decoration-none">Login</a>
                    <a href="register.php" class="btn btn-primary btn-sm">Sign Up</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>