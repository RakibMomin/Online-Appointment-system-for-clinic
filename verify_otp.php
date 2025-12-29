<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth($pdo);

$error = '';
$success = '';

$email = $_GET['email'] ?? $_POST['email'] ?? '';

if (!$email) {
    die("Invalid access.");
}

/* =========================
   VERIFY OTP
========================= */
if (isset($_POST['verify_otp'])) {
    $otp = trim($_POST['otp']);

    if (empty($otp)) {
        $error = "Please enter the OTP.";
    } else {
        if ($auth->verifyOtp($email, $otp)) {
            $success = "OTP verified successfully! You can now login.";
        } else {
            $error = "Invalid OTP or OTP expired.";
        }
    }
}

/* =========================
   RESEND OTP
========================= */
if (isset($_POST['resend_otp'])) {
    $auth->resendOtp($email);
    $success = "A new OTP has been sent. Please check.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify OTP - MediBook</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light min-vh-100 d-flex align-items-center justify-content-center">

<div class="card shadow-sm p-4 rounded" style="max-width:400px;width:100%;">

    <h4 class="text-center mb-3">OTP Verification</h4>
    <p class="text-center text-muted">
        Enter the 6-digit OTP sent to<br>
        <strong><?= htmlspecialchars($email) ?></strong>
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= $success ?><br>
            <a href="login.php" class="fw-bold">Go to Login</a>
        </div>
    <?php endif; ?>

    <?php if (!$success): ?>
    <form method="POST">

        <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">

        <div class="mb-3">
            <label class="form-label">OTP</label>
            <input type="text"
                   name="otp"
                   class="form-control text-center"
                   maxlength="6"
                   pattern="[0-9]{6}"
                   placeholder="Enter OTP"
                   required>
        </div>

        <button type="submit" name="verify_otp" class="btn btn-primary w-100">
            Verify OTP
        </button>
    </form>

    <form method="POST" class="mt-3">
        <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
        <button type="submit" name="resend_otp" class="btn btn-link w-100">
            Resend OTP
        </button>
    </form>
    <?php endif; ?>

    <!-- DEBUG OTP (REMOVE IN PRODUCTION) -->
    <?php if (isset($_SESSION['otp_debug'])): ?>
        <div class="alert alert-warning mt-3">
            <small><b>DEBUG OTP:</b> <?= $_SESSION['otp_debug'] ?></small>
        </div>
    <?php endif; ?>

</div>

</body>
</html>
