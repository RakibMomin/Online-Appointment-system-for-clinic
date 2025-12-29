<?php
require_once '../includes/config.php';
requireAdmin();

$message = '';

// Handle doctor actions
if (isset($_POST['add_doctor'])) {
    $user_id = $_POST['user_id'];
    $specialty_id = $_POST['specialty_id'];
    $qualification = $_POST['qualification'];
    $experience_years = $_POST['experience_years'];
    $consultation_fee = $_POST['consultation_fee'];
    $bio = $_POST['bio'];
    $available_days = $_POST['available_days'];
    $available_time_start = $_POST['available_time_start'];
    $available_time_end = $_POST['available_time_end'];

    $stmt = $pdo->prepare("INSERT INTO doctors (user_id, specialty_id, qualification, experience_years, consultation_fee, bio, available_days, available_time_start, available_time_end) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $specialty_id, $qualification, $experience_years, $consultation_fee, $bio, $available_days, $available_time_start, $available_time_end])) {
        $message = "Doctor added successfully!";
    } else {
        $message = "Error adding doctor.";
    }
}

if (isset($_POST['update_doctor'])) {
    $id = $_POST['id'];
    $specialty_id = $_POST['specialty_id'];
    $qualification = $_POST['qualification'];
    $experience_years = $_POST['experience_years'];
    $consultation_fee = $_POST['consultation_fee'];
    $bio = $_POST['bio'];
    $available_days = $_POST['available_days'];
    $available_time_start = $_POST['available_time_start'];
    $available_time_end = $_POST['available_time_end'];
    $status = $_POST['status'];

    $stmt = $pdo->prepare("UPDATE doctors SET specialty_id = ?, qualification = ?, experience_years = ?, consultation_fee = ?, bio = ?, available_days = ?, available_time_start = ?, available_time_end = ?, status = ? WHERE id = ?");
    if ($stmt->execute([$specialty_id, $qualification, $experience_years, $consultation_fee, $bio, $available_days, $available_time_start, $available_time_end, $status, $id])) {
        $message = "Doctor updated successfully!";
    } else {
        $message = "Error updating doctor.";
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("UPDATE doctors SET deleted = 1, status = 'inactive' WHERE id = ?");
    if ($stmt->execute([$id])) {
        $message = "Doctor removed successfully!";
    } else {
        $message = "Unable to remove doctor.";
    }
}


// Fetch data
$doctors = $pdo->query("
    SELECT d.*, u.first_name, u.last_name, u.email, s.name as specialty_name
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specialties s ON d.specialty_id = s.id
    WHERE d.deleted = 0
    ORDER BY d.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$users = $pdo->query("SELECT id, first_name, last_name, email FROM users")->fetchAll(PDO::FETCH_ASSOC);
$specialties = $pdo->query("SELECT * FROM specialties ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>Doctors - MediBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet"/>
    <link href="includes/style.css" rel="stylesheet"/>
</head>

<body class="bg-light">
<div class="d-flex vh-100">
    <?php include 'sidebar.php'; ?>

    <div class="flex-fill p-4 overflow-auto">
        <h1 class="h3 fw-bold text-dark mb-4">Manage Doctors</h1>

        <?php if ($message): ?>
        <div class="alert alert-success rounded-3 mt-0 mb-4"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <!-- Add Doctor Form -->
        <form method="POST" class="bg-white rounded shadow-sm p-4 mb-4">
            <h2 class="h5 mb-4">Add New Doctor</h2>

            <div class="row gy-3">
                <div class="col-md-6">
                    <label class="form-label">Select User</label>
                    <select name="user_id" required class="form-select">
                        <option value="">Select User</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id']; ?>">
                            <?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name'] . ' (' . $u['email'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Specialty</label>
                    <select name="specialty_id" required class="form-select">
                        <option value="">Select Specialty</option>
                        <?php foreach ($specialties as $sp): ?>
                        <option value="<?= $sp['id']; ?>"><?= htmlspecialchars($sp['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Qualification</label>
                    <input type="text" name="qualification" required class="form-control"/>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Experience (Years)</label>
                    <input type="number" name="experience_years" required class="form-control"/>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Consultation Fee</label>
                    <input type="number" step="0.01" name="consultation_fee" required class="form-control"/>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Available Days</label>
                    <input type="text" name="available_days" placeholder="Mon,Wed,Fri" class="form-control"/>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="available_time_start" class="form-control"/>
                </div>

                <div class="col-md-6">
                    <label class="form-label">End Time</label>
                    <input type="time" name="available_time_end" class="form-control"/>
                </div>

                <div class="col-12">
                    <label class="form-label">Bio</label>
                    <textarea name="bio" rows="3" class="form-control"></textarea>
                </div>

                <div class="col-15 d-flex justify-content-end">
                    <button type="submit" name="add_doctor" class="btn btn-primary">Add Doctor</button>
                </div>
                 <label class="form-label">Select User</label>
                    <select name="user_id" required class="form-select">
                        <option value="">Select home</option>
                        <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id']; ?>">
                            <?= htmlspecialchars($u['first_name'] . ' ' . $u['last_name'] . ' (' . $u['email'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>

        <!-- Doctors Table -->
        <div class="bg-white rounded shadow-sm p-4">
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light text-uppercase text-muted small">
                        <tr>
                            <th>Doctor</th>
                            <th>Specialty</th>
                            <th>Experience</th>
                            <th>Fee</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($doctors as $doctor): ?>
                        <tr>
                            <td>
                                <strong>Dr. <?= htmlspecialchars($doctor['first_name'] . ' ' . $doctor['last_name']); ?></strong><br/>
                                <small class="text-muted"><?= htmlspecialchars($doctor['email']); ?></small>
                            </td>

                            <td><?= htmlspecialchars($doctor['specialty_name']); ?></td>
                            <td><?= htmlspecialchars($doctor['experience_years']); ?> years</td>
                            <td>$<?= htmlspecialchars($doctor['consultation_fee']); ?></td>

                            <td>
                                <?php $badge = $doctor['status'] === 'active' ? 'bg-success' : 'bg-danger'; ?>
                                <span class="badge <?= $badge ?> text-uppercase text-white"><?= ucfirst($doctor['status']); ?></span>
                            </td>

                            <td>
                                <a href="edit_docter.php?id=<?= $doctor['id']; ?>" class="btn btn-warning btn-sm text-white">Edit</a>
                                <a href="?delete=<?= $doctor['id']; ?>" class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this doctor?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
</body>
</html>
