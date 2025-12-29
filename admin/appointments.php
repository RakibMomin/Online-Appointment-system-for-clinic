<?php
require_once '../includes/config.php';
requireAdmin();

// Handle status updates
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $status = $_POST['status'];

    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $appointment_id]);

    header("Location: appointments.php?updated=1");
    exit();
}

// Get all appointments with patient, doctor, and specialty details
$stmt = $pdo->query("
    SELECT a.*,
           up.first_name AS patient_first, up.last_name AS patient_last, up.email AS patient_email,
           ud.first_name AS doctor_first, ud.last_name AS doctor_last, s.name AS specialty
    FROM appointments a
    JOIN users up ON a.patient_id = up.id
    JOIN doctors d ON a.doctor_id = d.id
    JOIN users ud ON d.user_id = ud.id
    JOIN specialties s ON d.specialty_id = s.id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Appointments - MediBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet"/>
    <link href="includes/style.css" rel="stylesheet"/>
</head>
<body class="bg-light">
    <div class="d-flex vh-100">
        <?php include 'sidebar.php'; ?>

        <div class="flex-fill p-4 overflow-auto">
            <h1 class="h3 fw-bold text-dark mb-4">Manage Appointments</h1>

            <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success rounded-3 mt-0 mb-4" role="alert">
                Appointment status updated successfully!
            </div>
            <?php endif; ?>

            <div class="bg-white rounded shadow-sm p-4">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead class="table-light text-uppercase text-muted small">
                            <tr>
                                <th>Patient</th>
                                <th>Doctor & Specialty</th>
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
                                    <strong><?= htmlspecialchars($appointment['patient_first'] . ' ' . $appointment['patient_last']) ?></strong><br/>
                                    <small class="text-muted"><?= htmlspecialchars($appointment['patient_email']) ?></small>
                                </td>
                                <td>
                                    <strong>Dr. <?= htmlspecialchars($appointment['doctor_first'] . ' ' . $appointment['doctor_last']) ?></strong>
                                    <br/>
                                    <small class="text-muted"><?= htmlspecialchars($appointment['specialty']) ?></small>
                                </td>
                                <td>
                                    <strong><?= date('M j, Y', strtotime($appointment['appointment_date'])) ?></strong><br/>
                                    <small class="text-muted"><?= date('g:i A', strtotime($appointment['appointment_time'])) ?></small>
                                </td>
                                <td class="text-truncate" style="max-width: 200px;">
                                    <?= htmlspecialchars($appointment['symptoms']) ?>
                                </td>
                                <td>
                                    <?php
                                    $status_class = 'bg-secondary text-white';
                                    if ($appointment['status'] === 'confirmed') {
                                        $status_class = 'bg-success text-white';
                                    } elseif ($appointment['status'] === 'scheduled') {
                                        $status_class = 'bg-warning text-dark';
                                    } elseif ($appointment['status'] === 'cancelled') {
                                        $status_class = 'bg-danger text-white';
                                    }
                                    ?>
                                    <span class="badge <?= $status_class ?> text-uppercase">
                                        <?= ucfirst($appointment['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form method="POST" class="d-flex gap-2">
                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>"/>
                                        <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
                                            <option value="scheduled" <?= $appointment['status'] === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                            <option value="confirmed" <?= $appointment['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                            <option value="completed" <?= $appointment['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                            <option value="cancelled" <?= $appointment['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-primary btn-sm">Update</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

