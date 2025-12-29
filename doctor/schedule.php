<?php
require_once '../includes/config.php';
requireDoctor();

// Get doctor ID from doctors table by user_id
$stmt = $pdo->prepare("SELECT * FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

$doctor_id = $doctor['id'] ?? null;
$available_days = $doctor['available_days'] ?? '';
$available_time_start = $doctor['available_time_start'] ?? '';
$available_time_end = $doctor['available_time_end'] ?? '';
$message = '';
$message_type = '';
// Initialize slots array
$slots = [];

// Update availability
if ($doctor_id === null) {
    $message = 'Doctor profile not found. Please contact admin to create your profile.';
    $message_type = 'danger';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    $days = isset($_POST['available_days']) && is_array($_POST['available_days']) ? implode(',', $_POST['available_days']) : '';
    $time_start = $_POST['available_time_start'] ?? '';
    $time_end = $_POST['available_time_end'] ?? '';

    // Validate time range if both provided
    if (!empty($time_start) && !empty($time_end)) {
        try {
            $dt1 = new DateTime($time_start);
            $dt2 = new DateTime($time_end);
            if ($dt1 >= $dt2) {
                $message = 'Start time must be before End time.';
                $message_type = 'danger';
            }
        } catch (Exception $e) {
            $message = 'Invalid time format.';
            $message_type = 'danger';
        }
    }

    $stmt = $pdo->prepare("UPDATE doctors SET available_days = ?, available_time_start = ?, available_time_end = ? WHERE id = ?");
    if (empty($message) && $stmt->execute([$days, $time_start, $time_end, $doctor_id])) {
        $message = 'Availability updated successfully.';
        $message_type = 'success';
        // refresh values
        $available_days = $days;
        $available_time_start = $time_start;
        $available_time_end = $time_end;
    } else {
        $message = 'Error updating availability.';
        $message_type = 'danger';
    }
}

// Handle add/delete slot actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_slot'])) {
        $day = $_POST['day'] ?? '';
        $time = $_POST['time'] ?? '';
        if ($day && $time) {
            $chk = $pdo->prepare("SELECT id FROM doctor_slots WHERE doctor_id = ? AND day = ? AND slot_time = ?");
            $chk->execute([$doctor_id, $day, $time]);
            if ($chk->rowCount() > 0) {
                $message = 'Slot already exists.';
                $message_type = 'danger';
            } else {
                $ins = $pdo->prepare("INSERT INTO doctor_slots (doctor_id, day, slot_time) VALUES (?, ?, ?)");
                if ($ins->execute([$doctor_id, $day, $time])) {
                    $message = 'Slot added.';
                    $message_type = 'success';
                } else {
                    $message = 'Failed to add slot.';
                    $message_type = 'danger';
                }
            }
        } else {
            $message = 'Day and time are required.';
            $message_type = 'danger';
        }
    }
    if (isset($_POST['delete_slot'])) {
        $slot_id = $_POST['slot_id'] ?? 0;
        $del = $pdo->prepare("DELETE FROM doctor_slots WHERE id = ? AND doctor_id = ?");
        if ($del->execute([$slot_id, $doctor_id])) {
            $message = 'Slot removed.';
            $message_type = 'success';
        } else {
            $message = 'Failed to remove slot.';
            $message_type = 'danger';
        }
    }
    if (isset($_POST['add_availability'])) {
        $day = $_POST['avail_day'] ?? '';
        $start_time = $_POST['avail_start'] ?? '';
        $end_time = $_POST['avail_end'] ?? '';
        $interval = (int)($_POST['avail_interval'] ?? 30);
        if ($day && $start_time && $end_time && $interval > 0) {
            // Validate range
            if (strtotime($start_time) >= strtotime($end_time)) {
                $message = 'Start time must be before end time.';
                $message_type = 'danger';
            } else {
                // Check overlapping ranges for this doctor/day
                $check = $pdo->prepare("SELECT id FROM doctor_availabilities WHERE doctor_id = ? AND day = ? AND status = 'active' AND NOT (end_time <= ? OR start_time >= ?)");
                $check->execute([$doctor_id, $day, $start_time, $end_time]);
                if ($check->rowCount() > 0) {
                    $message = 'Availability overlaps with an existing range.';
                    $message_type = 'danger';
                } else {
                    $ins = $pdo->prepare("INSERT INTO doctor_availabilities (doctor_id, day, start_time, end_time, interval_minutes) VALUES (?, ?, ?, ?, ?)");
                    if ($ins->execute([$doctor_id, $day, $start_time, $end_time, $interval])) {
                        $message = 'Availability added.';
                        $message_type = 'success';
                    } else {
                        $message = 'Failed to add availability.';
                        $message_type = 'danger';
                    }
                }
            }
        } else {
            $message = 'All availability fields are required.';
            $message_type = 'danger';
        }
    }
    if (isset($_POST['delete_availability'])) {
        $avail_id = $_POST['avail_id'] ?? 0;
        $del = $pdo->prepare("DELETE FROM doctor_availabilities WHERE id = ? AND doctor_id = ?");
        if ($del->execute([$avail_id, $doctor_id])) {
            $message = 'Availability removed.';
            $message_type = 'success';
        } else {
            $message = 'Failed to remove availability.';
            $message_type = 'danger';
        }
    }
}

// Manage weekly slots
$slots_stmt = $pdo->prepare("SELECT * FROM doctor_slots WHERE doctor_id = ? ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat','Sun'), slot_time");
$slots_stmt->execute([$doctor_id]);
$slots = $slots_stmt->fetchAll(PDO::FETCH_ASSOC);
// Prepare days array for UI
$days_arr = [];
foreach ($slots as $slot) {
    $days_arr[$slot['day']][] = $slot['slot_time'];
}

// Manage weekly availabilities
$avail_stmt = $pdo->prepare("SELECT * FROM doctor_availabilities WHERE doctor_id = ? AND status = 'active' ORDER BY FIELD(day,'Mon','Tue','Wed','Thu','Fri','Sat','Sun'), start_time");
$avail_stmt->execute([$doctor_id]);
$availabilities = $avail_stmt->fetchAll(PDO::FETCH_ASSOC);

// Today's schedule
$today_stmt = $pdo->prepare("SELECT a.*, u.first_name, u.last_name FROM appointments a JOIN users u ON a.patient_id = u.id WHERE a.doctor_id = ? AND a.appointment_date = CURDATE() AND a.status IN ('scheduled','confirmed') ORDER BY a.appointment_time");
$today_stmt->execute([$doctor_id]);
$today_schedule = $today_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Schedule - Doctor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
<?php include 'dnav.php'; ?>

<div class="container-xl px-4 py-5">

    <h1 class="h3 fw-bold text-dark mb-4"><i class="fa-solid fa-calendar-check me-2"></i>Manage Schedule</h1>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo htmlspecialchars($message_type); ?> shadow-sm rounded-3 mb-4 fw-semibold">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- TAB NAV -->
    <ul class="nav nav-tabs mb-4" id="scheduleTabs">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab1"><i class="fa-solid fa-user-clock me-1"></i>Availability</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab3"><i class="fa-solid fa-calendar-day me-1"></i>Time Ranges</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab4"><i class="fa-solid fa-calendar-day me-1"></i>Today's Schedule</button></li>
    </ul>

    <div class="tab-content">

        <!-- Availability Tab --------------------------------------------------->
        <div class="tab-pane fade show active" id="tab1">
            <div class="card shadow-sm border-0 rounded-4 p-4 mb-4">
                <h5 class="fw-semibold mb-3">Set Availability</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Available Days</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="available_days[]" value="<?php echo $d; ?>" id="day_<?php echo $d; ?>"
                                    <?php echo str_contains($available_days, $d) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="day_<?php echo $d; ?>"><?php echo $d; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Start Time</label>
                            <input type="time" name="available_time_start" class="form-control" value="<?php echo $available_time_start; ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">End Time</label>
                            <input type="time" name="available_time_end" class="form-control" value="<?php echo $available_time_end; ?>">
                        </div>
                    </div>
                    <div class="text-end">
                        <button type="submit" name="update_availability" class="btn btn-primary px-4"><i class="fa-solid fa-save me-1"></i>Save</button>
                    </div>
                </form>

                <hr class="my-4">
                <h6 class="fw-semibold">Current Availability</h6>

                <?php if (!empty($available_days)): ?>
                    <p><strong>Days:</strong> 
                        <span class="badge bg-primary px-3 py-2">
                            <?php echo htmlspecialchars(str_replace(",", ", ", $available_days)); ?>
                        </span>
                    </p>
                    <p class="mb-0"><strong>Hours: </strong>
                        <span class="badge bg-dark"><?php echo date('g:i A', strtotime($available_time_start)); ?> - <?php echo date('g:i A', strtotime($available_time_end)); ?></span>
                    </p>
                <?php else: ?>
                    <p class="text-muted fst-italic">Not set</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Weekly Slots Tab --------------------------------------------------->
        

        <!-- Time Ranges Tab ----------------------------------------------------->
        <div class="tab-pane fade" id="tab3">
            <div class="card shadow-sm border-0 rounded-4 p-4">
                <h5 class="fw-semibold mb-3">Time Ranges</h5>

                <form method="POST" class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Day</label>
                        <select name="avail_day" class="form-select">
                            <?php foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d): ?><option><?php echo $d; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Start</label>
                        <input type="time" name="avail_start" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">End</label>
                        <input type="time" name="avail_end" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold">Interval</label>
                        <select name="avail_interval" class="form-select">
                            <option value="15">15 Min</option>
                            <option value="30" selected>30 Min</option>
                            <option value="60">60 Min</option>
                        </select>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button name="add_availability" class="btn btn-primary w-100"><i class="fa-solid fa-plus"></i></button>
                    </div>
                </form>

                <h6 class="fw-semibold">Existing Ranges</h6>
                <?php if ($availabilities): foreach ($availabilities as $av): ?>
                    <div class="list-group-item bg-light p-3 rounded mb-2 d-flex justify-content-between">
                        <div>
                            <span class="badge bg-info text-dark fw-semibold px-2"><?php echo $av['day']; ?></span>
                            <?php echo date('g:i A', strtotime($av['start_time'])); ?> → <?php echo date('g:i A', strtotime($av['end_time'])); ?>
                            <span class="text-muted small">(<?php echo $av['interval_minutes']; ?> min)</span>
                        </div>
                        <form method="POST" class="mb-0">
                            <input type="hidden" name="avail_id" value="<?php echo $av['id']; ?>">
                            <button name="delete_availability" class="btn btn-sm btn-danger"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                <?php endforeach; else: ?>
                    <p class="text-muted fst-italic">No ranges added</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Today's Schedule ----------------------------------------------------->
        <div class="tab-pane fade" id="tab4">
            <div class="card shadow-sm border-0 rounded-4 p-4">
                <h5 class="fw-semibold mb-3">Today's Appointments</h5>

                <?php if ($today_schedule): foreach ($today_schedule as $appt): ?>
                    <div class="border-bottom py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="d-block"><?php echo $appt['first_name'] . " " . $appt['last_name']; ?></strong>
                            <span class="text-muted small"><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></span>
                        </div>
                        <a href="appointment_details.php?id=<?php echo $appt['id']; ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fa-solid fa-eye"></i>
                        </a>
                    </div>
                <?php endforeach; else: ?>
                    <p class="text-muted fst-italic">No appointments today</p>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
