<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);
$error = '';

// 🔹 Variables to retain form data
$first_name = $last_name = $email = $phone = $date_of_birth = $address = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Store submitted values
    $first_name        = trim($_POST['first_name']);
    $last_name         = trim($_POST['last_name']);
    $email             = trim($_POST['email']);
    $phone             = trim($_POST['phone']);
    $date_of_birth     = $_POST['date_of_birth'];
    $address           = trim($_POST['address']);

    $password          = $_POST['password'];
    $confirm_password  = $_POST['confirm_password'];

    /* =====================
       SERVER-SIDE VALIDATION
    ===================== */

    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    }
    elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    }
    else {
        // Register patient (OTP auto-generated in auth.php)
        $registered = $auth->register(
            $first_name,
            $last_name,
            $email,
            $password,
            $phone,
            $date_of_birth,
            $address
        );

        if ($registered) {
            // ✅ Redirect to OTP verification
            header("Location: verify_otp.php?email=" . urlencode($email));
            exit();
        } else {
            $error = "Email already exists. Please use a different email.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - MediBook</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-light min-vh-100 d-flex align-items-center justify-content-center py-5">

<div class="card shadow-sm p-4 rounded" style="max-width:650px;width:100%;">

    <div class="text-center mb-4">
        <i class="fas fa-stethoscope text-primary fs-4"></i>
        <h3 class="fw-bold mt-2">Create Patient Account</h3>
        <p class="text-muted">OTP verification required</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="needs-validation" novalidate>

        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="form-label">First Name</label>
                <input name="first_name" class="form-control"
                       value="<?= htmlspecialchars($first_name) ?>" required>
            </div>
            <div class="col-6">
                <label class="form-label">Last Name</label>
                <input name="last_name" class="form-control"
                       value="<?= htmlspecialchars($last_name) ?>" required>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input name="email" type="email" class="form-control"
                   value="<?= htmlspecialchars($email) ?>" required>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <input id="password" name="password" type="password"
                           class="form-control"
                           minlength="8"
                           pattern="(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&]).{8,}"
                           required>
                    <button type="button" class="btn btn-outline-secondary"
                            onclick="togglePassword('password')">Show</button>
                </div>
            </div>

            <div class="col-6">
                <label class="form-label">Confirm Password</label>
                <div class="input-group">
                    <input id="confirm_password" name="confirm_password"
                           type="password" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary"
                            onclick="togglePassword('confirm_password')">Show</button>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Phone Number</label>
            <input name="phone" class="form-control"
                   value="<?= htmlspecialchars($phone) ?>"
                   pattern="[6-9]{1}[0-9]{9}"
                   maxlength="10"
                   required>
        </div>

        <div class="mb-3">
            <label class="form-label">Date of Birth</label>
            <input name="date_of_birth" type="date" class="form-control"
                   value="<?= htmlspecialchars($date_of_birth) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" rows="3"
                      class="form-control"><?= htmlspecialchars($address) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            Register & Verify OTP
        </button>
    </form>

    <div class="text-center mt-4">
        <p class="mb-0 text-muted">
            Already have an account?
            <a href="login.php" class="fw-semibold">Sign in</a>
        </p>
    </div>

</div>

<script>
function togglePassword(id) {
    const input = document.getElementById(id);
    input.type = input.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
