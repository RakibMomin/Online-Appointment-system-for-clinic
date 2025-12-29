<?php
require_once '../includes/config.php';
requireAdmin();

// Validate doctor ID
if (!isset($_GET['id'])) {
    die("Invalid doctor ID");
}
$doctor_id = $_GET['id'];
$message = "";


// Fetch doctor + user details
$stmt = $pdo->prepare("
    SELECT d.*, 
           u.first_name, u.last_name, u.email, u.phone,
           u.id AS user_id
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    WHERE d.id = ?
");
$stmt->execute([$doctor_id]);
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    die("Doctor not found.");
}


// Fetch specialties
$specialties = $pdo->query("SELECT * FROM specialties ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);


// Handle update request
if (isset($_POST['update_doctor'])) {

    // USER TABLE fields
    $first_name = $_POST['first_name'];
    $last_name  = $_POST['last_name'];
    $email      = $_POST['email'];
    $phone      = $_POST['phone'];

    // DOCTOR TABLE fields
    $specialty_id = $_POST['specialty_id'];
    $qualification = $_POST['qualification'];
    $experience_years = $_POST['experience_years'];
    $consultation_fee = $_POST['consultation_fee'];
    $bio = $_POST['bio'];
    $available_days = $_POST['available_days'];
    $available_time_start = $_POST['available_time_start'];
    $available_time_end = $_POST['available_time_end'];
    $status = $_POST['status'];
    $deleted = $_POST['deleted'];


    // Update USERS table
    $updateUser = $pdo->prepare("
        UPDATE users 
        SET first_name = ?, last_name = ?, email = ?, phone = ?
        WHERE id = ?
    ");
    $updateUser->execute([
        $first_name, $last_name, $email, $phone, $doctor['user_id']
    ]);


    // Update DOCTORS table
    $updateDoctor = $pdo->prepare("
        UPDATE doctors 
        SET specialty_id = ?, qualification = ?, experience_years = ?, consultation_fee = ?, 
            bio = ?, available_days = ?, available_time_start = ?, available_time_end = ?, 
            status = ?, deleted = ?
        WHERE id = ?
    ");

    if ($updateDoctor->execute([
        $specialty_id, $qualification, $experience_years, $consultation_fee,
        $bio, $available_days, $available_time_start, $available_time_end,
        $status, $deleted, $doctor_id
    ])) {
        $message = "Doctor updated successfully!";
    } else {
        $message = "Error updating doctor.";
    }

    // Refresh updated data
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Doctor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container py-4">
    <a href="doctors.php" class="btn btn-secondary mb-3">Back</a>

    <div class="card shadow-sm">
        <div class="card-header">
            <h4>Edit Doctor – <?= htmlspecialchars("Dr. " . $doctor['first_name'] . " " . $doctor['last_name']); ?></h4>
        </div>

        <div class="card-body">

            <?php if ($message): ?>
                <div class="alert alert-info"><?= $message ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="row g-3">

                    <!-- First Name -->
                    <div class="col-md-4">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" class="form-control"
                               value="<?= htmlspecialchars($doctor['first_name']) ?>" required>
                    </div>

                    <!-- Last Name -->
                    <div class="col-md-4">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" class="form-control"
                               value="<?= htmlspecialchars($doctor['last_name']) ?>" required>
                    </div>

                    <!-- Email -->
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= htmlspecialchars($doctor['email']) ?>" required>
                    </div>

                    <!-- Phone -->
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($doctor['phone']) ?>" required>
                    </div>



                    <!-- Specialty -->
                    <div class="col-md-6">
                        <label class="form-label">Specialty</label>
                        <select name="specialty_id" class="form-select" required>
                            <?php foreach ($specialties as $sp): ?>
                                <option value="<?= $sp['id'] ?>"
                                    <?= $sp['id'] == $doctor['specialty_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($sp['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Qualification -->
                    <div class="col-md-6">
                        <label class="form-label">Qualification</label>
                        <input type="text" name="qualification" class="form-control"
                               value="<?= htmlspecialchars($doctor['qualification']) ?>" required>
                    </div>

                    <!-- Experience -->
                    <div class="col-md-6">
                        <label class="form-label">Experience (years)</label>
                        <input type="number" name="experience_years" class="form-control"
                               value="<?= htmlspecialchars($doctor['experience_years']) ?>" required>
                    </div>

                    <!-- Fee -->
                    <div class="col-md-6">
                        <label class="form-label">Consultation Fee</label>
                        <input type="number" step="0.01" name="consultation_fee" class="form-control"
                               value="<?= htmlspecialchars($doctor['consultation_fee']) ?>" required>
                    </div>

                    <!-- Days -->
                    <div class="col-md-6">
                        <label class="form-label">Available Days</label>
                        <input type="text" name="available_days" class="form-control"
                               value="<?= htmlspecialchars($doctor['available_days']) ?>">
                    </div>

                    <!-- Time Start -->
                    <div class="col-md-3">
                        <label class="form-label">Start Time</label>
                        <input type="time" name="available_time_start" class="form-control"
                               value="<?= htmlspecialchars($doctor['available_time_start']) ?>">
                    </div>

                    <!-- Time End -->
                    <div class="col-md-3">
                        <label class="form-label">End Time</label>
                        <input type="time" name="available_time_end" class="form-control"
                               value="<?= htmlspecialchars($doctor['available_time_end']) ?>">
                    </div>

                    <!-- Bio -->
                    <div class="col-12">
                        <label class="form-label">Bio</label>
                        <textarea name="bio" rows="3" class="form-control"><?= htmlspecialchars($doctor['bio']) ?></textarea>
                    </div>

                    <!-- Status -->
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= $doctor['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $doctor['status'] == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <!-- Deleted -->
                    <div class="col-md-6">
                        <label class="form-label">Deleted</label>
                        <select name="deleted" class="form-select">
                            <option value="0" <?= $doctor['deleted'] == 0 ? 'selected' : '' ?>>No (Visible)</option>
                            <option value="1" <?= $doctor['deleted'] == 1 ? 'selected' : '' ?>>Yes (Hidden)</option>
                        </select>
                    </div>

                </div>

                <div class="mt-4">
                    <button type="submit" name="update_doctor" class="btn btn-primary">Update Doctor</button>
                </div>
            </form>

        </div>
    </div>
</div>

</body>
</html>
