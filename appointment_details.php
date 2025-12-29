<?php
require_once 'includes/config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$appointment_id = $_GET['id'] ?? '';

if (empty($appointment_id)) {
    header("Location: my_appointments.php");
    exit();
}

// Get appointment details
$stmt = $pdo->prepare("
    SELECT a.*, 
           u.first_name as doctor_first, u.last_name as doctor_last, u.email as doctor_email,
           s.name as specialty_name, d.qualification, d.experience_years, d.consultation_fee,
           d.available_days, d.available_time_start, d.available_time_end
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    WHERE a.id = ? AND a.patient_id = ?
");
$stmt->execute([$appointment_id, $_SESSION['user_id']]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    header("Location: my_appointments.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Details - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <link href="includes/style.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <!-- Navigation -->
    <nav class="navbar navbar-expand bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="#">
                <i class="fas fa-stethoscope text-primary fs-3"></i>
                <span class="fs-4 fw-bold ms-2 text-dark">MediBook</span>
            </a>
            <div class="d-flex align-items-center ms-auto gap-3">
                <a href="my_appointments.php" class="text-secondary text-decoration-none">My Appointments</a>
                <a href="doctors.php" class="btn btn-primary btn-sm">Book New</a>
                <a href="logout.php" class="text-secondary text-decoration-none">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <div class="bg-white rounded shadow p-4">
            <!-- Header -->
            <div class="bg-primary text-white px-4 py-3 rounded-top d-flex justify-content-between align-items-center text-start">
                <h1 class="h4 mb-0">Appointment Details</h1>
                <?php
                $statusColors = [
                    'scheduled' => 'bg-warning',
                    'confirmed' => 'bg-info',
                    'completed' => 'bg-success',
                    'cancelled' => 'bg-danger'
                ];
                ?>
                <span class="badge <?php echo $statusColors[$appointment['status']] ?? 'bg-secondary'; ?> text-uppercase px-3 py-2 fs-6 fw-semibold rounded">
                    <?php echo ucfirst($appointment['status']); ?>
                </span>
            </div>

            <div class="bg-white rounded shadow p-4 my-4">
                <?php if ($appointment['status'] === 'cancelled' && isset($appointment['cancelled_by']) && $appointment['cancelled_by'] === 'doctor'): ?>
                    <div class="alert alert-info">This appointment was canceled by the doctor — you may reschedule or contact the doctor for details.</div>
                <?php endif; ?>
                <!-- Appointment Information -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <h2 class="h5 mb-3">Appointment Information</h2>
                        <dl class="row text-start">
                            <dt class="col-5 text-muted text-start">Date:</dt>
                            <dd class="col-7 text-start"><?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?></dd>

                            <dt class="col-5 text-muted text-start">Time:</dt>
                            <dd class="col-7 text-start"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></dd>

                            <dt class="col-5 text-muted text-start">Status:</dt>
                            <dd class="col-7 text-start"><?php echo ucfirst($appointment['status']); ?></dd>

                            <dt class="col-5 text-muted text-start">Consultation Fee:</dt>
                            <dd class="col-7 text-start">$<?php echo $appointment['consultation_fee']; ?></dd>

                            <dt class="col-5 text-muted text-start">Booked On:</dt>
                            <dd class="col-7 text-start"><?php echo date('F j, Y g:i A', strtotime($appointment['created_at'])); ?></dd>
                        </dl>
                    </div>

                    <div class="col-md-6">
                        <h2 class="h5 mb-3">Doctor Information</h2>
                        <div class="d-flex align-items-center mb-4 gap-3 text-start">
                            <div class="bg-primary rounded-circle d-flex justify-content-center align-items-center" style="width: 64px; height: 64px;">
                                <i class="fas fa-user-md text-white fs-3"></i>
                            </div>
                            <div>
                                <h3 class="h6 m-0">
                                    Dr. <?php echo htmlspecialchars($appointment['doctor_first'] . ' ' . $appointment['doctor_last']); ?>
                                </h3>
                                <p class="text-primary mb-1"><?php echo htmlspecialchars($appointment['specialty_name']); ?></p>
                                <p class="text-muted small m-0"><?php echo htmlspecialchars($appointment['doctor_email']); ?></p>
                            </div>
                        </div>
                        <ul class="list-unstyled small text-muted">
                            <li><i class="fas fa-graduation-cap me-2"></i><?php echo htmlspecialchars($appointment['qualification']); ?></li>
                            <li><i class="fas fa-briefcase me-2"></i><?php echo $appointment['experience_years']; ?> years experience</li>
                            <li><i class="fas fa-calendar me-2"></i>Available: <?php echo $appointment['available_days']; ?></li>
                            <li><i class="fas fa-clock me-2"></i>
                                <?php echo date('g:i A', strtotime($appointment['available_time_start'])); ?> -
                                <?php echo date('g:i A', strtotime($appointment['available_time_end'])); ?>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Symptoms and Notes -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <h2 class="h5 mb-3">Symptoms</h2>
                        <div class="bg-light rounded p-3 text-start">
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($appointment['symptoms'])); ?></p>
                        </div>
                    </div>

                    <?php if (!empty($appointment['notes'])): ?>
                    <div class="col-md-6">
                        <h2 class="h5 mb-3">Additional Notes</h2>
                        <div class="bg-light rounded p-3 text-start">
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($appointment['notes'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Actions -->
                <div>
                    <a href="my_appointments.php" class="btn btn-secondary me-3 mb-3 mb-md-0">Back to Appointments</a>
                    <?php if ($appointment['status'] == 'scheduled' || $appointment['status'] == 'confirmed'): ?>
                        <a href="cancel_appointment.php?id=<?php echo $appointment['id']; ?>"
                           class="btn btn-danger mb-3 mb-md-0"
                           onclick="return confirm('Are you sure you want to cancel this appointment?')">
                            Cancel Appointment
                        </a>
                    <?php endif; ?>
                        <?php if ($appointment['status'] == 'cancelled' && isset($appointment['cancelled_by']) && $appointment['cancelled_by'] === 'doctor'): ?>
                            <a href="profile.php" class="btn btn-primary mb-3 mb-md-0">Reschedule Appointment</a>
                        <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
