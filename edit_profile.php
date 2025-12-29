<?php
require_once 'includes/config.php';

// Check login
if (!isLoggedIn() || isAdmin()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

// If form submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name     = trim($_POST['first_name']);
    $last_name      = trim($_POST['last_name']);
    $email          = trim($_POST['email']);
    $phone          = trim($_POST['phone']);
    $date_of_birth  = $_POST['date_of_birth'];
    $address        = trim($_POST['address']);

    // Password fields
    $new_password = $_POST['new_password'] ?? '';
    $confirm_new_password = $_POST['confirm_new_password'] ?? '';

    // Validate password
    if (!empty($new_password)) {
        if ($new_password !== $confirm_new_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 8) {
            $error = "Password must be at least 8 characters.";
        }
    }

    if (!$error) {

        // Update profile
        $update = $pdo->prepare("UPDATE users SET first_name=?, last_name=?, email=?, phone=?, date_of_birth=?, address=? WHERE id=?");
        $update->execute([$first_name, $last_name, $email, $phone, $date_of_birth, $address, $user_id]);

        // Update password if entered
        if (!empty($new_password)) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $updatePass = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
            $updatePass->execute([$hashed, $user_id]);
        }

        $success = "Profile updated successfully.";

        // Reload updated data
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile - MediBook</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <style>
        body { background: #f5f5f5; }
        .profile-card { max-width: 700px; margin: auto; }
        .input-group-text { cursor: pointer; }
    </style>
</head>

<body>
<?php include 'menu.php'; ?>
<div class="container py-5">

    <div class="card profile-card shadow p-4">

        <h2 class="text-center mb-4">Edit Profile</h2>

        <!-- Alerts -->
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- FORM -->
        <form method="POST">

            <div class="row mb-3">
                <div class="col-md-6">
                    <label>First Name</label>
                    <input type="text" name="first_name" class="form-control" required
                           value="<?php echo htmlspecialchars($user['first_name']); ?>">
                </div>
                <div class="col-md-6">
                    <label>Last Name</label>
                    <input type="text" name="last_name" class="form-control" required
                           value="<?php echo htmlspecialchars($user['last_name']); ?>">
                </div>
            </div>

            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" class="form-control" required
                       value="<?php echo htmlspecialchars($user['email']); ?>">
            </div>

            <div class="mb-3">
                <label>Phone</label>
                <input type="tel" name="phone" class="form-control"
                       pattern="[6-9]{1}[0-9]{9}" minlength="10" maxlength="10" required
                       value="<?php echo htmlspecialchars($user['phone']); ?>">
            </div>

            <div class="mb-3">
                <label>Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-control"
                       value="<?php echo htmlspecialchars($user['date_of_birth']); ?>">
            </div>

            <div class="mb-3">
                <label>Address</label>
                <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>

            <hr>

            <h5>Change Password (Optional)</h5>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label>New Password</label>
                    <div class="input-group">
                        <input id="new_password" name="new_password" type="password" class="form-control" minlength="8">
                        <span class="input-group-text" onclick="togglePassword('new_password', this)">
                            <i class="fa fa-eye"></i>
                        </span>
                    </div>
                </div>

                <div class="col-md-6">
                    <label>Confirm Password</label>
                    <div class="input-group">
                        <input id="confirm_new_password" name="confirm_new_password" type="password" class="form-control" minlength="8">
                        <span class="input-group-text" onclick="togglePassword('confirm_new_password', this)">
                            <i class="fa fa-eye"></i>
                        </span>
                    </div>
                </div>
            </div>

            <button class="btn btn-primary w-100 mt-3">Save Changes</button>

        </form>

        <div class="text-center mt-3">
            <a href="profile.php" class="text-primary">← Back to Profile</a>
        </div>

    </div>

</div>

<script>
function togglePassword(id, icon) {
    let input = document.getElementById(id);
    let eye = icon.querySelector("i");

    if (input.type === "password") {
        input.type = "text";
        eye.classList.remove("fa-eye");
        eye.classList.add("fa-eye-slash");
    } else {
        input.type = "password";
        eye.classList.remove("fa-eye-slash");
        eye.classList.add("fa-eye");
    }
}
</script>

</body>
</html>
