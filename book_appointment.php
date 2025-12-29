<?php
require_once 'includes/config.php';
if (!isLoggedIn() || !isPatient()) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_GET['doctor_id'] ?? '';
$selected_date = $_GET['date'] ?? ($_POST['appointment_date'] ?? date('Y-m-d'));
$error = '';
$success = '';

if (empty($doctor_id)) {
    header("Location: doctors.php");
    exit();
}

// Calculate appointment date limit (next 1 month)
$today = date('Y-m-d');
$max_date = date('Y-m-d', strtotime('+1 month'));

// Fetch doctor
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

// Convert available days text into array
$doctor_days = array_map('trim', explode(',', $doctor['available_days']));
$current_day_name = date('D', strtotime($selected_date)); // e.g., Mon Tue Wed

// Appointment submission
if ($_POST) {
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $symptoms = $_POST['symptoms'];
    $notes = $_POST['notes'];

    // 1 month limit validation
    if ($appointment_date < $today || $appointment_date > $max_date) {
        $error = "Appointment date must be within the next one month.";
    }

    // Day Availability Check
    $day = date('D', strtotime($appointment_date));
    if (empty($error) && !in_array($day, $doctor_days)) {
        $error = "Doctor is not available on the selected day.";
    }

    if (empty($error) && !isDoctorSlot($pdo, $doctor_id, $appointment_date, $appointment_time)) {
        $error = "Selected time is not included in doctor schedule.";
    }

    if (empty($error) && isSlotTaken($pdo, $doctor_id, $appointment_date, $appointment_time)) {
        $error = "This time slot is already booked.";
    }

    if (empty($error)) {
        $stmt = $pdo->prepare("
            INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, symptoms, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        if ($stmt->execute([$_SESSION['user_id'], $doctor_id, $appointment_date, $appointment_time, $symptoms, $notes])) {
            header("Location: book_appointment.php?doctor_id=$doctor_id&scheduled=1");
            exit();
        } else {
            $error = "Failed to book appointment.";
        }
    }
}

// Time Slot Generation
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
<title>Book Appointment - MediBook</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand bg-white shadow-sm">
    <div class="container">
        <a class="navbar-brand text-primary fw-bold"><i class="fas fa-stethoscope"></i> MediBook</a>
        <div class="ms-auto d-flex gap-3">
            <a href="doctors.php" class="btn btn-outline-secondary btn-sm">Back to Doctors</a>
            <a href="my_appointments.php" class="btn btn-primary btn-sm">My Appointments</a>
        </div>
    </div>
</nav>

<div class="container py-4">
<div class="bg-white rounded shadow p-4">
<h3 class="mb-3 text-primary fw-semibold">Book Appointment</h3>

<div class="alert alert-info">
<strong>Doctor:</strong> Dr. <?= htmlspecialchars($doctor['first_name'].' '.$doctor['last_name']); ?> <br>
<strong>Specialty:</strong> <?= $doctor['specialty_name']; ?> <br>
<strong>Available Days:</strong> <?= $doctor['available_days']; ?> <br>
<strong>Time:</strong> <?= date('g:i A', strtotime($doctor['available_time_start'])); ?> - <?= date('g:i A', strtotime($doctor['available_time_end'])); ?>
</div>

<?php if ($error): ?>
<script>Swal.fire({icon:'error',title:'Booking Failed',text:'<?= $error ?>'});</script>
<?php endif; ?>

<form id="appointmentForm" method="POST">
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Appointment Date</label>
        <input type="date" class="form-control" id="appointment_date"
        name="appointment_date"
        min="<?= $today ?>"
        max="<?= $max_date ?>"
        value="<?= $selected_date ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Appointment Time</label>
        <select name="appointment_time" class="form-select" required>
            <option value="">Select Time</option>
            <?php foreach ($available_times as $time): ?>
                <option value="<?= $time ?>"><?= date('g:i A', strtotime($time)); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<label class="mt-3">Symptoms / Reason</label>
<textarea class="form-control" name="symptoms" required></textarea>

<label class="mt-3">Additional Notes</label>
<textarea class="form-control" name="notes"></textarea>

<button type="button" onclick="confirmBooking()" class="btn btn-primary w-100 mt-4 py-2 fs-5">Confirm Booking</button>
</form>
</div>
</div>

<?php if (isset($_GET['scheduled'])): ?>
<script>
Swal.fire({
    icon: 'success',
    title: 'Appointment Scheduled!',
    text: 'Your appointment has been successfully booked.',
    confirmButtonText: 'OK'
});
</script>
<?php endif; ?>

<script>
// Refresh time slots when date changes
document.getElementById('appointment_date').addEventListener('change', function(){
    const params = new URLSearchParams(window.location.search);
    params.set('doctor_id','<?= $doctor_id ?>');
    params.set('date', this.value);
    window.location.search = params.toString();
});

// Confirmation Popup
function confirmBooking(){
    Swal.fire({
        title: "Confirm Booking?",
        text: "Do you want to schedule this appointment?",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#aaa",
        confirmButtonText: "Yes, Book Now"
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById("appointmentForm").submit();
        }
    });
}
</script>

</body>
</html>
