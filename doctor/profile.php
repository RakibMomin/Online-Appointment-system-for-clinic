<?php
require_once '../includes/config.php';

if (!isLoggedIn() || !isDoctor()) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success = "";
$error = "";

// Fetch doctor + user details
$stmt = $pdo->prepare("
    SELECT 
        u.first_name, u.last_name, u.email, u.phone, u.gender,
        d.specialty_id, d.qualification, d.experience_years, 
        d.consultation_fee, d.bio, d.available_days,
        d.available_time_start, d.available_time_end
    FROM users u
    JOIN doctors d ON u.id = d.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Doctor not found.");
}

// Fetch specialties
$specialties = $pdo->query("SELECT * FROM specialties ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);


// -------------------------
// UPDATE PROFILE INFO
// -------------------------
if (isset($_POST['update_profile'])) {

    $first_name  = $_POST['first_name'];
    $last_name   = $_POST['last_name'];
    $email       = $_POST['email'];
    $phone       = $_POST['phone'];
    $gender      = $_POST['gender'];

    $specialty_id      = $_POST['specialty_id'];
    $qualification     = $_POST['qualification'];
    $experience_years  = $_POST['experience_years'];
    $consultation_fee  = $_POST['consultation_fee'];
    $bio               = $_POST['bio'];
    $available_days    = $_POST['available_days'];
    $time_start        = $_POST['available_time_start'];
    $time_end          = $_POST['available_time_end'];

    try {
        // Update user table
        $u = $pdo->prepare("
            UPDATE users SET 
                first_name=?, last_name=?, email=?, phone=?, gender=?
            WHERE id=?
        ");
        $u->execute([$first_name, $last_name, $email, $phone, $gender, $user_id]);

        // Update doctor table
        $d = $pdo->prepare("
            UPDATE doctors SET 
                specialty_id=?, qualification=?, experience_years=?, 
                consultation_fee=?, bio=?, available_days=?, 
                available_time_start=?, available_time_end=?
            WHERE user_id=?
        ");
        $d->execute([
            $specialty_id, $qualification, $experience_years,
            $consultation_fee, $bio, $available_days,
            $time_start, $time_end,
            $user_id
        ]);

        $_SESSION['first_name'] = $first_name;

        $success = "Profile updated successfully!";
    } catch (Exception $e) {
        $error = "Error updating profile: " . $e->getMessage();
    }
}


// -------------------------
// PASSWORD UPDATE
// -------------------------
if (isset($_POST['update_password'])) {

    $current = $_POST['current_password'];
    $newpass = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if ($newpass !== $confirm) {
        $error = "Passwords do not match!";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!password_verify($current, $row['password'])) {
            $error = "Current password incorrect!";
        } else {
            $hash = password_hash($newpass, PASSWORD_DEFAULT);

            $update = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
            $update->execute([$hash, $user_id]);

            $success = "Password updated successfully!";
        }
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard - MediBook</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
</head>

<?php include 'dnav.php'; ?>

<div class="container mt-4 mb-5">

    <h3 class="mb-4">My Profile</h3>

    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>


   

        <!-- LEFT SECTION -->
        <div class="col-md-7 mb-4 mx-auto">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white text-center">
            Update Profile
        </div>

        <div class="card-body">

                    <form method="POST">

                        <div class="row mb-3">
                            <div class="col">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-control"
                                       value="<?= $user['first_name'] ?>" required>
                            </div>
                            <div class="col">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-control"
                                       value="<?= $user['last_name'] ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= $user['email'] ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?= $user['phone'] ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="male"   <?= $user['gender']=='male' ? 'selected':'' ?>>Male</option>
                                <option value="female" <?= $user['gender']=='female' ? 'selected':'' ?>>Female</option>
                                <option value="other"  <?= $user['gender']=='other' ? 'selected':'' ?>>Other</option>
                            </select>
                        </div>

                        <hr>
                        <h5 class="mb-3">Doctor Details</h5>

                        <div class="mb-3">
                            <label class="form-label">Specialty</label>
                            <select name="specialty_id" class="form-select">
                                <?php foreach ($specialties as $sp): ?>
                                    <option value="<?= $sp['id'] ?>"
                                        <?= $sp['id'] == $user['specialty_id'] ? 'selected' : '' ?>>
                                        <?= $sp['name'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Qualification</label>
                            <input type="text" name="qualification" class="form-control"
                                   value="<?= $user['qualification'] ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Experience (Years)</label>
                            <input type="number" name="experience_years" class="form-control"
                                   value="<?= $user['experience_years'] ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Consultation Fee</label>
                            <input type="number" name="consultation_fee" class="form-control"
                                   value="<?= $user['consultation_fee'] ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Available Days</label>
                            <input type="text" name="available_days" class="form-control"
                                   value="<?= $user['available_days'] ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Available Time Start</label>
                            <input type="time" name="available_time_start" class="form-control"
                                   value="<?= $user['available_time_start'] ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Available Time End</label>
                            <input type="time" name="available_time_end" class="form-control"
                                   value="<?= $user['available_time_end'] ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="4"><?= $user['bio'] ?></textarea>
                        </div>

                        <button type="submit" name="update_profile" class="btn btn-primary px-4">Save Changes</button>

                    </form>

                </div>
            </div>
        </div>


        

    

</div>
                                </html>