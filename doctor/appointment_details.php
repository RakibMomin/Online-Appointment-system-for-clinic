<?php
require_once '../includes/config.php';
requireDoctor();

$appointment_id = $_GET['id'] ?? '';

if (empty($appointment_id)) {
    header("Location: appointments.php");
    exit();
}

// Get doctor ID
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $doctor['id'];

// Get appointment details
$stmt = $pdo->prepare("
    SELECT a.*, 
           u.first_name, u.last_name, u.email, u.phone, u.date_of_birth, u.address
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.id = ? AND a.doctor_id = ?
");
$stmt->execute([$appointment_id, $doctor_id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);
$slots_date = $_GET['slot_date'] ?? $appointment['appointment_date'];
$available_doctor_slots = getDoctorSlotsForDate($pdo, $doctor_id, $slots_date);
$errorMsg = '';

if (!$appointment) {
    header("Location: appointments.php");
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $status = $_POST['status'];
    $notes = $_POST['doctor_notes'];
    $cancelled_by = ($status === 'cancelled') ? 'doctor' : null;

    // Update appointment status and notes
    $update_stmt = $pdo->prepare("UPDATE appointments SET status = ?, notes = ?, cancelled_by = ? WHERE id = ?");
    $update_stmt->execute([$status, $notes, $cancelled_by, $appointment_id]);

    // If appointment was cancelled by doctor, respect cancel behavior (free / block)
    if ($status === 'cancelled') {
        $cancel_behavior = $_POST['cancel_behavior'] ?? 'blocked'; // 'blocked' or 'free'
        $date = $appointment['appointment_date'];
        $time = $appointment['appointment_time'];
        if ($cancel_behavior === 'blocked') {
            // Add a block exception for this slot
            addDoctorSlotException($pdo, $doctor_id, $date, $time, 'block', 'Blocked due to doctor cancellation');
        } else {
            // Remove any block exceptions for this slot (unblock)
            removeDoctorSlotException($pdo, $doctor_id, $date, $time, 'block');
        }
    } else {
        // If appointment is not cancelled and previous block existed for this slot, remove it
        if ($appointment['status'] === 'cancelled' && $appointment['cancelled_by'] === 'doctor') {
            removeDoctorSlotException($pdo, $doctor_id, $appointment['appointment_date'], $appointment['appointment_time'], 'block');
        }
    }

    header("Location: appointment_details.php?id=" . $appointment_id . "&updated=1");
    exit();
}

// Handle doctor reschedule
if (isset($_POST['doctor_reschedule'])) {
    $new_date = $_POST['new_date'] ?? null;
    $new_time = $_POST['new_time'] ?? null;
    if (!$new_date || !$new_time) {
        $errorMsg = 'Invalid new date/time provided.';
    } else {
        // Validate that new date is not in the past
        if (strtotime($new_date) < strtotime(date('Y-m-d'))) {
            $errorMsg = 'Cannot reschedule to a past date.';
        } else {
            // Check doctor availability for the new date/time
            $doc_stmt = $pdo->prepare("SELECT available_days, available_time_start, available_time_end FROM doctors WHERE id = ?");
            $doc_stmt->execute([$doctor_id]);
            $doc = $doc_stmt->fetch(PDO::FETCH_ASSOC);
            $isAvailable = true;
                if ($doc) {
                if (!doctorAvailableOnDate($doc['available_days'], $new_date)) {
                    $isAvailable = false;
                    $errorMsg = 'Doctor is not available on this date.';
                }
                // time range check
                if ($isAvailable && !empty($doc['available_time_start']) && !empty($doc['available_time_end'])) {
                    if (strtotime($new_time) < strtotime($doc['available_time_start']) || strtotime($new_time) >= strtotime($doc['available_time_end'])) {
                        $errorMsg = 'Selected time falls outside the doctor\'s available range.';
                        $isAvailable = false;
                    }
                }
                // ensure the time is one of configured slots
                if ($isAvailable && !isDoctorSlot($pdo, $doctor_id, $new_date, $new_time)) {
                    $isAvailable = false;
                    $errorMsg = 'Selected time is not a configured slot for the doctor on that date.';
                }
            }

            if ($isAvailable) {
                // Check for conflicts (excluding this appointment id)
                // Check conflicts: scheduled/confirmed or cancelled-by-doctor but with a specific block exception
                $conf_stmt = $pdo->prepare("SELECT id, status, cancelled_by FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND id != ?");
                $conf_stmt->execute([$doctor_id, $new_date, $new_time, $appointment_id]);
                $conflict = false;
                while ($row = $conf_stmt->fetch(PDO::FETCH_ASSOC)) {
                    if (in_array($row['status'], ['scheduled', 'confirmed'])) {
                        $conflict = true;
                        break;
                    }
                    if ($row['status'] === 'cancelled' && $row['cancelled_by'] === 'doctor') {
                        if (isSlotBlocked($pdo, $doctor_id, $new_date, $new_time)) {
                            $conflict = true;
                            break;
                        }
                    }
                }
                if ($conflict) {
                    $errorMsg = 'This slot is already taken.';
                } else {
                    // Update appointment and clear cancelled_by if it was previously cancelled
                    $u_stmt = $pdo->prepare("UPDATE appointments SET appointment_date = ?, appointment_time = ?, status = 'scheduled', cancelled_by = NULL WHERE id = ?");
                    if ($u_stmt->execute([$new_date, $new_time, $appointment_id])) {
                        // If the doctor had previously blocked the new slot (or old slot), remove block exceptions so appointment can be scheduled
                        removeDoctorSlotException($pdo, $doctor_id, $new_date, $new_time, 'block');
                        if ($appointment['cancelled_by'] === 'doctor') {
                            removeDoctorSlotException($pdo, $doctor_id, $appointment['appointment_date'], $appointment['appointment_time'], 'block');
                        }
                        header("Location: appointment_details.php?id=" . $appointment_id . "&updated=1");
                        exit();
                    } else {
                        $errorMsg = 'Failed to reschedule the appointment.';
                    }
                }
            }
        }
    }
}

// Calculate patient age
$age = '';
if ($appointment['date_of_birth']) {
    $birthDate = new DateTime($appointment['date_of_birth']);
    $today = new DateTime();
    $age = $today->diff($birthDate)->y;
}

// Determine if this appointment's slot is currently blocked by doctor exception
$slot_blocked = isSlotBlocked($pdo, $doctor_id, $appointment['appointment_date'], $appointment['appointment_time']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Details - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        .info-box { background:#f8f9ff; border-left:5px solid #0d6efd; }
        .section-title { font-size: 18px; font-weight: 600; border-bottom:2px solid #eee; padding-bottom:5px; }
        textarea { resize: none; }
        .badge-status { font-size: 0.9rem; padding:8px 14px; }
        .btn-round { border-radius: 30px; }
    </style>
</head>
<body class="bg-light">

<?php include 'dnav.php'; ?>

<div class="container my-4">
    <div class="bg-white rounded shadow">

        <!-- Header -->
        <div class="bg-primary text-white px-4 py-3 d-flex justify-content-between align-items-center rounded-top">
            <h1 class="h4 mb-0"><i class="fa-solid fa-calendar-check me-2"></i> Appointment Details</h1>
            <?php
            $statusColors = [
                'scheduled' => 'bg-warning text-dark',
                'confirmed' => 'bg-info text-dark',
                'completed' => 'bg-success',
                'cancelled' => 'bg-danger'
            ];
            ?>
            <span class="badge badge-status <?php echo $statusColors[$appointment['status']] ?? 'bg-secondary'; ?> rounded-pill">
                <?php echo ucfirst($appointment['status']); ?>
            </span>
        </div>

        <div class="p-4">

            <!-- Alerts -->
            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-danger"><i class="fa-solid fa-circle-xmark me-2"></i><?php echo $errorMsg; ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success"><i class="fa-solid fa-circle-check me-2"></i>Appointment updated successfully!</div>
            <?php endif; ?>

            <!-- Info Row -->
            <div class="row g-4 mb-4">
                <!-- Patient -->
                <div class="col-md-6">
                    <div class="info-box p-3 rounded">
                        <div class="section-title mb-2"><i class="fa-solid fa-user me-2"></i>Patient Information</div>
                        <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($appointment['first_name'].' '.$appointment['last_name']); ?></p>
                        <?php if ($age): ?><p class="mb-1"><strong>Age:</strong> <?php echo $age; ?> years</p><?php endif; ?>
                        <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($appointment['email']); ?></p>
                        <p class="mb-1"><strong>Phone:</strong> <?php echo $appointment['phone'] ?: 'Not provided'; ?></p>
                        <?php if ($appointment['address']): ?>
                            <p class="mb-0"><strong>Address:</strong><br><?php echo nl2br(htmlspecialchars($appointment['address'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Appointment -->
                <div class="col-md-6">
                    <div class="info-box p-3 rounded">
                        <div class="section-title mb-2"><i class="fa-solid fa-clock me-2"></i>Appointment Information</div>
                        <p class="mb-1"><strong>Date:</strong> <?php echo date('F j, Y', strtotime($appointment['appointment_date'])); ?></p>
                        <p class="mb-1"><strong>Time:</strong> <?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></p>
                        <p class="mb-1"><strong>Status:</strong> <?php echo ucfirst($appointment['status']); ?></p>
                        <p class="mb-0"><strong>Booked On:</strong> <?php echo date('F j, Y g:i A', strtotime($appointment['created_at'])); ?></p>
                    </div>
                </div>
            </div>

            <!-- Symptoms & Notes -->
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="section-title mb-2"><i class="fa-solid fa-notes-medical me-2"></i>Symptoms</div>
                    <div class="p-3 bg-light rounded" style="min-height: 130px;">
                        <?php echo nl2br(htmlspecialchars($appointment['symptoms'])); ?>
                    </div>
                </div>

                <!-- Notes + Status Update -->
                <div class="col-md-6">
                    <div class="section-title mb-2"><i class="fa-solid fa-clipboard-list me-2"></i>Doctor Actions</div>

                    <!-- Notes + Status -->
                    <form method="POST" class="mb-3">
                        <textarea name="doctor_notes" rows="5" class="form-control mb-2" placeholder="Enter your notes..."><?php echo htmlspecialchars($appointment['notes'] ?? ''); ?></textarea>

                        <div class="d-flex gap-2">
                            <select name="status" class="form-select w-50">
                                <option value="scheduled" <?php echo $appointment['status']=='scheduled'?'selected':''; ?>>Scheduled</option>
                                <option value="confirmed" <?php echo $appointment['status']=='confirmed'?'selected':''; ?>>Confirmed</option>
                                <option value="completed" <?php echo $appointment['status']=='completed'?'selected':''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $appointment['status']=='cancelled'?'selected':''; ?>>Cancelled</option>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-primary btn-round">
                                <i class="fa-solid fa-save me-1"></i> Save
                            </button>
                        </div>

                        <div id="cancel_behavior_row" class="mt-2" style="display:none;">
                            <label class="small">Cancellation Preference</label>
                            <select name="cancel_behavior" class="form-select form-select-sm w-auto d-inline-block">
                                <option value="blocked" <?php echo $slot_blocked?'selected':''; ?>>Keep Time Blocked</option>
                                <option value="free" <?php echo !$slot_blocked?'selected':''; ?>>Make Slot Available</option>
                            </select>
                        </div>
                    </form>

                    <!-- Reschedule -->
                    
                </div>
            </div>

            <!-- Footer Buttons -->
            <div class="d-flex justify-content-end">
                <a href="appointments.php" class="btn btn-secondary btn-round">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    // toggle cancellation options
    let statusSelect = document.querySelector('select[name="status"]');
    let cancelRow = document.getElementById('cancel_behavior_row');
    function toggleCancelRow(){ cancelRow.style.display = (statusSelect.value === 'cancelled') ? 'block':'none'; }
    if(statusSelect){ statusSelect.addEventListener('change', toggleCancelRow); toggleCancelRow(); }
</script>

</body>
</html>

