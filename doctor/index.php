<?php
require_once '../includes/config.php';
requireDoctor();

// Get doctor ID from users table
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $doctor['id'];

// Get appointment stats
$total_appointments = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
$total_appointments->execute([$doctor_id]);
$total_count = $total_appointments->fetchColumn();

$today_appointments = $pdo->prepare("
    SELECT COUNT(*) FROM appointments 
    WHERE doctor_id = ? AND appointment_date = CURDATE() AND status IN ('scheduled', 'confirmed')
");
$today_appointments->execute([$doctor_id]);
$today_count = $today_appointments->fetchColumn();

$upcoming_appointments = $pdo->prepare("
    SELECT COUNT(*) FROM appointments 
    WHERE doctor_id = ? AND appointment_date >= CURDATE() AND status IN ('scheduled', 'confirmed')
");
$upcoming_appointments->execute([$doctor_id]);
$upcoming_count = $upcoming_appointments->fetchColumn();

// Get recent appointments
$recent_stmt = $pdo->prepare("
    SELECT a.*, u.first_name, u.last_name, u.email, u.phone
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 5
");
$recent_stmt->execute([$doctor_id]);
$recent_appointments = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <!-- Navigation -->
    <?php include 'dnav.php'; ?>

    <div class="container py-5">
        <h1 class="text-3xl fw-bold text-gray-800 mb-4">Doctor Dashboard</h1>

        <!-- Stats Cards -->
        <div class="row row-cols-1 row-cols-md-3 g-4 mb-4">
            <div class="col">
                <div class="card shadow rounded h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-calendar-alt text-primary fs-4"></i>
                        </div>
                        <div>
                            <p class="text-secondary mb-1">Total Appointments</p>
                            <p class="h4 fw-bold mb-0"><?php echo $total_count; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card shadow rounded h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-clock text-success fs-4"></i>
                        </div>
                        <div>
                            <p class="text-secondary mb-1">Today's Appointments</p>
                            <p class="h4 fw-bold mb-0"><?php echo $today_count; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col">
                <div class="card shadow rounded h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="bg-purple bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-calendar-check text-purple fs-4"></i>
                        </div>
                        <div>
                            <p class="text-secondary mb-1">Upcoming Appointments</p>
                            <p class="h4 fw-bold mb-0"><?php echo $upcoming_count; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Appointments -->
        <div class="bg-white rounded shadow mb-4">
            <div class="px-4 py-3 border-bottom">
                <h2 class="h5 fw-semibold">Recent Appointments</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Date & Time</th>
                            <th>Symptoms</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_appointments as $appointment): ?>
                        <tr>
                            <td>
                                <strong><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></strong>
                                <br />
                                <small class="text-muted"><?php echo $appointment['email']; ?></small><br />
                                <small class="text-muted"><?php echo $appointment['phone'] ?: 'No phone'; ?></small>
                            </td>
                            <td>
                                <strong><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></strong>
                                <br />
                                <small class="text-muted"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></small>
                            </td>
                            <td class="text-truncate" style="max-width: 200px;">
                                <?php echo htmlspecialchars($appointment['symptoms']); ?>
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
                            <td>
                                <a href="appointment_details.php?id=<?php echo $appointment['id']; ?>" class="btn btn-primary btn-sm">
                                    View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (empty($recent_appointments)): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times text-muted fs-1 mb-3"></i>
                <p class="text-muted fs-5">No appointments yet</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="mt-5 row g-4">
            <div class="col-12 col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="h6 fw-semibold mb-3">Quick Actions</h3>
                        <div class="d-grid gap-3">
                            <a href="appointments.php" class="btn btn-primary btn-lg">
                                View All Appointments
                            </a>
                            <a href="schedule.php" class="btn btn-success btn-lg">
                                Manage Schedule
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="h6 fw-semibold mb-3">Today's Schedule</h3>
                        <?php
                        $today_stmt = $pdo->prepare("
                            SELECT a.*, u.first_name, u.last_name
                            FROM appointments a
                            JOIN users u ON a.patient_id = u.id
                            WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status IN ('scheduled', 'confirmed')
                            ORDER BY a.appointment_time
                        ");
                        $today_stmt->execute([$doctor_id]);
                        $today_schedule = $today_stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>

                        <?php if (!empty($today_schedule)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($today_schedule as $appointment): ?>
                            <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                                <div>
                                    <div class="fw-semibold"><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></div>
                                    <div class="text-muted small"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></div>
                                </div>
                                <span class="badge bg-success text-uppercase small">
                                    <?php echo ucfirst($appointment['status']); ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <p class="text-muted text-center mb-0">No appointments today</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
