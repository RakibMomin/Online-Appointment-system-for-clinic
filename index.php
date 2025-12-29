<?php
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediBook - Doctor Appointment System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-lg">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
                <i class="fas fa-stethoscope text-primary fs-3"></i>
                <span class="fs-4 fw-bold text-dark">MediBook</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent"
                aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-between" id="navbarContent">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link active fw-semibold text-primary" aria-current="page">Home</a>
                    </li>
                    <li class="nav-item">
                        <a href="doctors.php" class="nav-link text-secondary">Doctors</a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 d-flex align-items-center gap-3">
                    <?php if(isLoggedIn()): ?>
                        <?php if(isAdmin()): ?>
                            <li class="nav-item">
                                <a href="admin/index.php" class="btn btn-primary rounded">Admin Panel</a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item">
                                <a href="profile.php" class="btn btn-primary rounded">Profile</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="logout.php" class="nav-link text-secondary">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a href="login.php" class="nav-link text-secondary">Login</a>
                        </li>
                        <li class="nav-item">
                            <a href="register.php" class="btn btn-primary rounded">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="bg-primary text-white">
        <div class="container py-5">
            <div class="text-center">
                <h1 class="display-4 fw-bold mb-4">Book Doctor Appointments Online</h1>
                <p class="lead mb-4 mx-auto" style="max-width: 600px;">
                    Easy, fast, and secure platform to book medical appointments with qualified doctors.
                    Get the healthcare you need, when you need it.
                </p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="doctors.php" class="btn btn-light btn-lg text-primary fw-semibold">
                        Find Doctors
                    </a>
                    <?php if(!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-outline-light btn-lg fw-semibold">
                            Sign Up Free
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="py-5 bg-white">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                        <i class="fas fa-clock text-primary fs-3"></i>
                    </div>
                    <h3 class="h5 fw-semibold mb-2">24/7 Booking</h3>
                    <p class="text-secondary">Book appointments anytime from anywhere</p>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="bg-success bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                        <i class="fas fa-user-md text-success fs-3"></i>
                    </div>
                    <h3 class="h5 fw-semibold mb-2">Qualified Doctors</h3>
                    <p class="text-secondary">Experienced and certified healthcare professionals</p>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="bg-purple bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 64px; height: 64px;">
                        <i class="fas fa-shield-alt text-purple fs-3"></i>
                    </div>
                    <h3 class="h5 fw-semibold mb-2">Secure & Private</h3>
                    <p class="text-secondary">Your health information is protected</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-auto">
        <div class="container text-center">
            <p class="mb-0">&copy; 2025 MediBook. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

