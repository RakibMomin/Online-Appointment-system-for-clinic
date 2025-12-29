<?php
require_once '../includes/config.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <?php include 'sidebar.php'; ?>
        <div class="flex-fill p-4 overflow-auto">
            <h1 class="h3 fw-bold text-dark mb-4">Admin Dashboard</h1>

            <!-- Stats Cards -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 mb-4">
                <?php
                // Get stats
                $users_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
                $doctors_count = $pdo->query("SELECT COUNT(*) FROM doctors WHERE status = 'active'")->fetchColumn();
                $appointments_count = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
                $today_appointments = $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn();
                ?>

                <div class="col">
                    <div class="card shadow h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                                <i class="fas fa-users text-primary fs-4"></i>
                            </div>
                            <div>
                                <p class="text-secondary mb-1">Total Users</p>
                                <p class="h4 fw-bold mb-0"><?php echo $users_count; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card shadow h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                                <i class="fas fa-user-md text-success fs-4"></i>
                            </div>
                            <div>
                                <p class="text-secondary mb-1">Active Doctors</p>
                                <p class="h4 fw-bold mb-0"><?php echo $doctors_count; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card shadow h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="bg-purple bg-opacity-10 p-3 rounded-circle">
                                <i class="fas fa-calendar-alt text-purple fs-4"></i>
                            </div>
                            <div>
                                <p class="text-secondary mb-1">Total Appointments</p>
                                <p class="h4 fw-bold mb-0"><?php echo $appointments_count; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col">
                    <div class="card shadow h-100">
                        <div class="card-body d-flex align-items-center gap-3">
                            <div class="bg-warning bg-opacity-10 p-3 rounded-circle">
                                <i class="fas fa-clock text-warning fs-4"></i>
                            </div>
                            <div>
                                <p class="text-secondary mb-1">Today's Appointments</p>
                                <p class="h4 fw-bold mb-0"><?php echo $today_appointments; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Appointments -->
            <div class="bg-white rounded shadow-sm">
                <div class="px-4 py-3 border-bottom">
                    <h2 class="h5 fw-semibold">Recent Appointments</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $stmt = $pdo->query("
                                SELECT a.*, 
                                       up.first_name as patient_first, up.last_name as patient_last,
                                       ud.first_name as doctor_first, ud.last_name as doctor_last
                                FROM appointments a
                                JOIN users up ON a.patient_id = up.id
                                JOIN doctors d ON a.doctor_id = d.id
                                JOIN users ud ON d.user_id = ud.id
                                ORDER BY a.created_at DESC LIMIT 5
                            ");
                            while ($appointment = $stmt->fetch(PDO::FETCH_ASSOC)):
                            ?>
                            <tr>
                                <td><?php echo $appointment['patient_first'] . ' ' . $appointment['patient_last']; ?></td>
                                <td>Dr. <?php echo $appointment['doctor_first'] . ' ' . $appointment['doctor_last']; ?></td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?><br>
                                    <span class="text-muted small"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></span>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'bg-secondary text-white';
                                    if ($appointment['status'] == 'confirmed') {
                                        $status_class = 'bg-success text-white';
                                    } elseif ($appointment['status'] == 'scheduled') {
                                        $status_class = 'bg-warning text-dark';
                                    } elseif ($appointment['status'] == 'cancelled') {
                                        $status_class = 'bg-danger text-white';
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?> text-uppercase">
                                        <?php echo ucfirst($appointment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
