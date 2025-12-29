<?php
require_once 'includes/config.php';
// Only patients can book appointments
if (!isLoggedIn() || !isPatient()) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_GET['doctor_id'] ?? '';
$error = '';
$success = '';
// Selected date for showing slots
$selected_date = $_GET['date'] ?? ($_POST['appointment_date'] ?? date('Y-m-d'));

// Get doctor details
if (empty($doctor_id)) {
    header("Location: doctors.php");
    exit();
}

$stmt = $pdo->prepare("
    SELECT d.*, u.first_name, u.last_name, u.email, s.name as specialty_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    WHERE d.id = ? AND d.status = 'active'
");
$stmt->execute([$doctor_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    header("Location: doctors.php");
    exit();
}

// Handle appointment booking
if ($_POST) {
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $symptoms = $_POST['symptoms'];
    $notes = $_POST['notes'];
    // Verify the session user exists and is a patient
    $userId = $_SESSION['user_id'] ?? null;
    $userCheck = $pdo->prepare("SELECT id, role FROM users WHERE id = ?");
    $userCheck->execute([$userId]);
    $userRow = $userCheck->fetch(PDO::FETCH_ASSOC);
    if (!$userRow || $userRow['role'] !== 'patient') {
        $error = 'Booking is only available for patients. Please login as a patient account.';
    }
    
    // Verify that selected time is a configured doctor slot
    if (empty($error) && !isDoctorSlot($pdo, $doctor_id, $appointment_date, $appointment_time)) {
        $error = "Selected time is not included in doctor's configured schedule.";
    }
    if (empty($error)) {
        // Check if the time slot is available
        if (empty($error) && isSlotTaken($pdo, $doctor_id, $appointment_date, $appointment_time)) {
            $error = "This time slot is already booked. Please choose another time.";
        } else {
            // Create appointment
            $stmt = $pdo->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, symptoms, notes) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            try {
                if (empty($error) && $stmt->execute([$_SESSION['user_id'], $doctor_id, $appointment_date, $appointment_time, $symptoms, $notes])) {
                    $success = "Appointment booked successfully!";
                    header("Location: my_appointments.php?success=1");
                    exit();
                } else {
                    $error = "Failed to book appointment. Please try again.";
                }
            } catch (PDOException $e) {
                $error = 'Booking failed due to a database error. Please try again later.';
            }
        }
    }
}

// Generate available time slots based on doctor's weekly configured slots for the selected date
$available_times = [];
if (!empty($selected_date)) {
    $raw_slots = getDoctorSlotsForDate($pdo, $doctor_id, $selected_date);
    foreach ($raw_slots as $t) {
        if (!isSlotTaken($pdo, $doctor_id, $selected_date, $t)) {
            $available_times[] = $t;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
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
                <a href="doctors.php" class="text-secondary text-decoration-none">Back to Doctors</a>
                <a href="my_appointments.php" class="btn btn-primary btn-sm">My Appointments</a>
                <a href="logout.php" class="text-secondary text-decoration-none">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <div class="bg-white rounded shadow p-4">
            <h1 class="h3 mb-3 text-dark">Book Appointment</h1>
            <p class="text-muted mb-4">Schedule your consultation with the doctor</p>

            <!-- Doctor Info -->
            <div class="bg-primary bg-opacity-10 rounded p-3 mb-4">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary rounded-circle d-flex justify-content-center align-items-center" style="width: 64px; height: 64px;">
                        <i class="fas fa-user-md text-white fs-3"></i>
                    </div>
                    <div>
                        <h3 class="h5 text-primary mb-1">
                            Dr. <?php echo htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?>
                        </h3>
                        <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($doctor['specialty_name']); ?></p>
                        <p class="mb-1 text-muted">Consultation Fee: $<?php echo $doctor['consultation_fee']; ?></p>
                        <p class="mb-0 text-muted small">Available: <?php echo $doctor['available_days']; ?> from
                            <?php echo date('g:i A', strtotime($doctor['available_time_start'])); ?> to
                            <?php echo date('g:i A', strtotime($doctor['available_time_end'])); ?>
                        </p>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" class="needs-validation" novalidate>
                <div class="row g-3 mb-3">
                        <div class="col-md-6">
                        <label for="appointment_date" class="form-label">Appointment Date</label>
                        <input type="date" id="appointment_date" name="appointment_date" required min="<?php echo date('Y-m-d'); ?>" value="<?php echo htmlspecialchars($selected_date); ?>" class="form-control" />
                    </div>

                    <div class="col-md-6">
                        <label for="appointment_time" class="form-label">Appointment Time</label>
                        <select id="appointment_time" name="appointment_time" required class="form-select">
                            <option value="">Select Time</option>
                            <?php foreach ($available_times as $time): ?>
                                <option value="<?php echo $time; ?>">
                                    <?php echo date('g:i A', strtotime($time)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="symptoms" class="form-label">Symptoms / Reason for Visit</label>
                    <textarea id="symptoms" name="symptoms" rows="4" placeholder="Please describe your symptoms or reason for the appointment..." required class="form-control"></textarea>
                </div>

                <div class="mb-3">
                    <label for="notes" class="form-label">Additional Notes (Optional)</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="Any additional information you'd like to share..." class="form-control"></textarea>
                </div>

                <div class="alert alert-warning">
                    <h5 class="alert-heading">Important Information</h5>
                    <p class="mb-0">
                        • Please arrive 15 minutes before your scheduled appointment time<br />
                        • Bring your ID and insurance card if applicable<br />
                        • Cancellations must be made at least 24 hours in advance<br />
                        • Consultation fee: $<?php echo $doctor['consultation_fee']; ?>
                    </p>
                </div>

                <div class="d-flex gap-3 pt-3">
                    <a href="doctors.php" class="btn btn-secondary flex-grow-1">Cancel</a>
                    <button type="submit" class="btn btn-primary flex-grow-1">Confirm Booking</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
<script>
    // When the date changes, reload page to show available slots for date
    document.addEventListener('DOMContentLoaded', function(){
        var dateInput = document.getElementById('appointment_date');
        if (dateInput) {
            dateInput.addEventListener('change', function(e){
                var val = e.target.value;
                var params = new URLSearchParams(window.location.search);
                params.set('doctor_id', '<?php echo $doctor_id; ?>');
                params.set('date', val);
                window.location.search = params.toString();
            });
        }
    });
</script>
