<?php
require_once 'includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) die("User not found.");

// Fetch appointments
$stmt = $pdo->prepare("
    SELECT a.*, d.available_days, d.available_time_start, d.available_time_end,
           docu.first_name AS doctor_first, docu.last_name AS doctor_last
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users docu ON d.user_id = docu.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute([$user_id]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success = '';
$error = '';

// Handle rescheduling
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reschedule'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_date = $_POST['new_date'];
    $new_time = $_POST['new_time'];

    $a_stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ? AND patient_id = ?");
    $a_stmt->execute([$appointment_id, $user_id]);
    $appointment = $a_stmt->fetch(PDO::FETCH_ASSOC);

    if ($appointment) {
        $doc_stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
        $doc_stmt->execute([$appointment['doctor_id']]);
        $doc = $doc_stmt->fetch(PDO::FETCH_ASSOC);

        if (doctorAvailableOnDate($doc['available_days'], $new_date)) {

            // Check slot conflict
            $conf_stmt = $pdo->prepare("
                SELECT * FROM appointments
                WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
                AND status IN ('scheduled','confirmed')
                AND id != ?
            ");
            $conf_stmt->execute([$appointment['doctor_id'], $new_date, $new_time, $appointment_id]);
            $conflict = $conf_stmt->fetch();

            if (!$conflict) {
                $u = $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, status='scheduled', cancelled_by=NULL WHERE id = ?");
                if ($u->execute([$new_date, $new_time, $appointment_id])) {
                    $success = "✔ Appointment rescheduled successfully for " . date("g:i A", strtotime($new_time)) . ".";
                    $stmt->execute([$user_id]); // refresh appointments list
                }
            } else {
                $error = "❌ Slot already booked. Please select another.";
            }
        } else {
            $error = "❌ Doctor is unavailable on the selected day.";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Profile - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        details > summary { cursor: pointer; }
        .appointment-card { transition: 0.3s; }
        .appointment-card:hover { transform: scale(1.01); }
    </style>
</head>
<body>
<?php include 'menu.php'; ?>

<div class="container py-5">

<div class="card shadow p-4 mx-auto" style="max-width:700px;">
    <h2 class="text-center mb-4">My Profile</h2>
    <table class="table table-bordered">
        <tr><th>First Name</th><td><?= htmlspecialchars($user['first_name']) ?></td></tr>
        <tr><th>Last Name</th><td><?= htmlspecialchars($user['last_name']) ?></td></tr>
        <tr><th>Email</th><td><?= htmlspecialchars($user['email']) ?></td></tr>
        <tr><th>Phone</th><td><?= htmlspecialchars($user['phone']) ?></td></tr>
        <tr><th>Date of Birth</th><td><?= htmlspecialchars($user['date_of_birth']) ?></td></tr>
        <tr><th>Address</th><td><?= htmlspecialchars($user['address']) ?></td></tr>
    </table>
    <a href="edit_profile.php" class="btn btn-primary w-100 mt-3">Edit Profile</a>
    <div class="text-center mt-3"><a href="index.php" class="text-secondary">← Back to Dashboard</a></div>
</div>

<br>
<h3 class="h4">My Appointments</h3>

<?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

<?php if (empty($appointments)): ?>
    <div class="alert alert-warning">You have no appointments.</div>
<?php endif; ?>

<?php foreach ($appointments as $appt): ?>
<div class="card appointment-card shadow-sm mb-3">
    <div class="card-body d-flex justify-content-between align-items-center">
        <div>
            <div><b>Dr. <?= htmlspecialchars($appt['doctor_first'].' '.$appt['doctor_last']) ?></b></div>
            <small><?= $appt['appointment_date'] ?> at <?= date('g:i A', strtotime($appt['appointment_time'])) ?></small><br>
            <span class="badge bg-secondary"><?= ucfirst($appt['status']) ?></span>
        </div>

        <div>
        <?php if (in_array($appt['status'], ['scheduled','confirmed','cancelled'])): ?>
            <details>
                <summary class="btn btn-outline-primary btn-sm">Reschedule</summary>
                <form method="POST" class="mt-2">
                    <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">

                    <label class="form-label small">New Date</label>
                    <input type="date" name="new_date" class="form-control form-control-sm mb-2 new-date-input"
                           min="<?= date('Y-m-d') ?>" required>

                    <label class="form-label small">New Time</label>
                    <select name="new_time" class="form-select form-select-sm mb-2 slot-select" required disabled>
                        <option value="">Select date first</option>
                    </select>

                    <button type="submit" name="reschedule" class="btn btn-primary btn-sm res-confirm-btn">
                        Reschedule
                    </button>
                </form>
            </details>
        <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>

</div>

<script>
// Confirmation popup
document.querySelectorAll('.res-confirm-btn').forEach(btn => {
    btn.addEventListener('click', (e)=>{
        if(!confirm("Are you sure you want to reschedule this appointment?")) {
            e.preventDefault();
        }
    });
});

// Check day availability
document.querySelectorAll('.new-date-input').forEach(input => {
    input.addEventListener('change', function(){
        let selectedDate = this.value;
        let apptId = this.closest("form").querySelector("input[name='appointment_id']").value;

        fetch(`check_day_available.php?date=${selectedDate}&appointment_id=${apptId}`)
        .then(r => r.json()).then(data => {
            if (data.status === "not_available") {
                alert("⚠ Doctor is not available on this day.\nPlease select another date.");
                this.value = "";
            }
        });
    });
});

// Load time slots + convert to 12-hour display
document.querySelectorAll('.new-date-input').forEach(input => {
    input.addEventListener('change', function(){
        let selectedDate = this.value;
        let form = this.closest("form");
        let apptId = form.querySelector("input[name='appointment_id']").value;
        let timeDropdown = form.querySelector(".slot-select");

        timeDropdown.innerHTML = '<option>Loading...</option>';
        timeDropdown.disabled = true;

        fetch(`load_slots.php?date=${selectedDate}&appointment_id=${apptId}`)
        .then(r => r.json())
        .then(data => {

            timeDropdown.innerHTML = "";
            if (data.status === "not_available") {
                alert("⚠ Doctor is not available on this day.\nPlease select another day.");
                timeDropdown.innerHTML = '<option>Select date first</option>';
                return;
            }

            data.slots.forEach(slot => {
                let t = new Date("2000-01-01 " + slot);
                let hours = t.getHours();
                let minutes = t.getMinutes();
                let ampm = hours >= 12 ? "PM" : "AM";
                hours = hours % 12;
                hours = hours ? hours : 12;
                let formatted = hours + ":" + (minutes < 10 ? "0" + minutes : minutes) + " " + ampm;

                timeDropdown.innerHTML += `<option value="${slot}">${formatted}</option>`;
            });
            timeDropdown.disabled = false;
        });
    });
});
</script>

</body>
</html>
