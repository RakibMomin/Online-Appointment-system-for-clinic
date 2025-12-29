<?php
require_once '../includes/config.php';
requireDoctor();

// Get doctor ID
$stmt = $pdo->prepare("SELECT id FROM doctors WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);
$doctor_id = $doctor['id'];

// Handle status updates
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $status = $_POST['status'];
    $cancelled_by = ($status === 'cancelled') ? 'doctor' : null;
    $cancel_behavior = $_POST['cancel_behavior'] ?? 'blocked';
    // fetch appointment date/time for this appointment
    $ap_stmt = $pdo->prepare("SELECT appointment_date, appointment_time, status, cancelled_by FROM appointments WHERE id = ? AND doctor_id = ?");
    $ap_stmt->execute([$appointment_id, $doctor_id]);
    $ap = $ap_stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("UPDATE appointments SET status = ?, cancelled_by = ? WHERE id = ? AND doctor_id = ?");
    $stmt->execute([$status, $cancelled_by, $appointment_id, $doctor_id]);
    if ($status === 'cancelled' && $ap) {
        $date = $ap['appointment_date'];
        $time = $ap['appointment_time'];
        if ($cancel_behavior === 'blocked') {
            addDoctorSlotException($pdo, $doctor_id, $date, $time, 'block', 'Blocked due to doctor cancellation');
        } else {
            removeDoctorSlotException($pdo, $doctor_id, $date, $time, 'block');
        }
    } elseif ($ap && $ap['appointment_date'] && $ap['appointment_time']) {
        // if updating to non-cancelled, ensure any previous block by doctor for this slot is removed
        if ($ap['status'] === 'cancelled' && $ap['cancelled_by'] === 'doctor') {
            removeDoctorSlotException($pdo, $doctor_id, $ap['appointment_date'], $ap['appointment_time'], 'block');
        }
    }
    
    header("Location: appointments.php?updated=1");
    exit();
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all';
$date_filter = $_GET['date'] ?? '';

// Build query
$query = "
    SELECT a.*, u.first_name, u.last_name, u.email, u.phone, u.date_of_birth
    FROM appointments a
    JOIN users u ON a.patient_id = u.id
    WHERE a.doctor_id = ?
";

$params = [$doctor_id];

if ($filter !== 'all') {
    $query .= " AND a.status = ?";
    $params[] = $filter;
}

if (!empty($date_filter)) {
    $query .= " AND a.appointment_date = ?";
    $params[] = $date_filter;
}

$query .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
    <link href="includes/style.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <!-- Navigation -->
   <?php include 'dnav.php'; ?>

    <div class="container-xl px-4 py-5">
        <h1 class="h3 fw-bold text-dark mb-4">My Appointments</h1>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success rounded-3 mb-4" role="alert">
                Appointment status updated successfully!
            </div>
        <?php endif; ?>

        <!-- Filters -->
        <div class="bg-white rounded shadow-sm p-4 mb-4">
            <h2 class="h6 fw-semibold mb-3">Filters</h2>
            <form method="GET" class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">Status</label>
                    <select name="filter" class="form-select">
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Appointments</option>
                        <option value="scheduled" <?php echo $filter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                        <option value="confirmed" <?php echo $filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" value="<?php echo $date_filter; ?>" class="form-control" />
                </div>
                <div class="col-12 col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Apply Filters</button>
                </div>
            </form>
        </div>

        <!-- Appointments Table -->
        <div class="bg-white rounded shadow-sm">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead class="table-light text-uppercase text-muted small">
                        <tr>
                            <th>Patient</th>
                            <th>Contact</th>
                            <th>Date & Time</th>
                            <th>Symptoms</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                        <tr>
                            <td>
                                <strong><?php echo $appointment['first_name'] . ' ' . $appointment['last_name']; ?></strong>
                                <br />
                                <small class="text-muted">
                                <?php 
                                if ($appointment['date_of_birth']) {
                                    $birthDate = new DateTime($appointment['date_of_birth']);
                                    $today = new DateTime();
                                    $age = $today->diff($birthDate)->y;
                                    echo $age . ' years';
                                }
                                ?>
                                </small>
                            </td>
                            <td>
                                <div class="text-truncate"><?php echo $appointment['email']; ?></div>
                                <small class="text-muted"><?php echo $appointment['phone'] ?: 'No phone'; ?></small>
                            </td>
                            <td>
                                <strong><?php echo date('M j, Y', strtotime($appointment['appointment_date'])); ?></strong>
                                <br />
                                <small class="text-muted"><?php echo date('g:i A', strtotime($appointment['appointment_time'])); ?></small>
                            </td>
                            <td class="text-wrap" style="max-width: 300px;"><?php echo nl2br(htmlspecialchars($appointment['symptoms'])); ?></td>
                            <td>
                                <form method="POST" class="d-flex gap-2 align-items-center mb-0 flex-wrap">
                                    <input type="hidden" name="appointment_id" value="<?php echo $appointment['id']; ?>" />
                                    <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                                        <option value="scheduled" <?php echo $appointment['status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                        <option value="confirmed" <?php echo $appointment['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                        <option value="completed" <?php echo $appointment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                        <option value="cancelled" <?php echo $appointment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <?php $is_blocked = isSlotBlocked($pdo, $doctor_id, $appointment['appointment_date'], $appointment['appointment_time']); ?>
                                    <select name="cancel_behavior" class="form-select form-select-sm w-auto ms-2" style="display:none;">
                                        <option value="blocked" <?php echo $is_blocked ? 'selected' : ''; ?>>Keep blocked</option>
                                        <option value="free" <?php echo !$is_blocked ? 'selected' : ''; ?>>Make available</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-primary btn-sm">
                                        Update
                                    </button>
                                </form>
                                <script>
                                    // per-row toggler: visible when status === 'cancelled'
                                    (function(){
                                        var form = document.currentScript.previousElementSibling;
                                        if (form) {
                                            var statusSelect = form.querySelector('select[name="status"]');
                                            var cancelSelect = form.querySelector('select[name="cancel_behavior"]');
                                            function toggle() {
                                                if (statusSelect && cancelSelect) {
                                                    cancelSelect.style.display = (statusSelect.value === 'cancelled') ? 'inline-block' : 'none';
                                                }
                                            }
                                            if (statusSelect) {
                                                statusSelect.addEventListener('change', toggle);
                                                toggle();
                                            }
                                        }
                                    })();
                                </script>
                            </td>
                            <td>
                                <a href="appointment_details.php?id=<?php echo $appointment['id']; ?>" class="btn btn-primary btn-sm">
                                    View Details
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($appointments)): ?>
            <div class="text-center py-5">
                <i class="fas fa-calendar-times text-muted display-1 mb-4"></i>
                <h3 class="h5 text-muted mb-2">No Appointments Found</h3>
                <p class="text-muted">Try adjusting your filters</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
