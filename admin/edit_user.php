<?php
require_once '../includes/config.php';
requireAdmin();
require_once '../includes/auth.php';

$auth = new Auth($pdo);

// Validate ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: users.php");
    exit();
}

$id = $_GET['id'];

// Fetch user data
$user = $auth->getUserById($id);
if (!$user) {
    header("Location: users.php?error=UserNotFound");
    exit();
}

$message = "";

// Handle update form
if (isset($_POST['update_user'])) {
    $first_name    = $_POST['first_name'];
    $last_name     = $_POST['last_name'];
    $email         = $_POST['email'];
    $phone         = $_POST['phone'];
    $date_of_birth = $_POST['date_of_birth'];
    $address       = $_POST['address'];
    $role          = $_POST['role'];

    if ($auth->updateUser($id, $first_name, $last_name, $email, $phone, $date_of_birth, $address, $role)) {
        $message = "User updated successfully!";
        // Refresh details
        $user = $auth->getUserById($id);
    } else {
        $message = "Error updating user.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Edit User - MediBook Admin</title>
       <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet"/>
    <link href="includes/style.css" rel="stylesheet"/>
</head>
<body class="bg-light">

<?php include 'sidebar.php'; ?>

<div class="flex-fill p-4">
    <h1 class="h3 mb-4 fw-bold">Edit User</h1>

    <?php if ($message): ?>
        <div class="alert alert-info"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST" class="bg-white p-4 rounded shadow-sm">
        <div class="row gy-3">
            <div class="col-md-6">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="form-control" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" class="form-control">
            </div>

            <div class="col-md-6">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="patient" <?php echo ($user['role'] == 'patient' ? 'selected' : ''); ?>>Patient</option>
                    <option value="admin" <?php echo ($user['role'] == 'admin' ? 'selected' : ''); ?>>Admin</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Date of Birth</label>
                <input type="date" name="date_of_birth" value="<?php echo $user['date_of_birth']; ?>" class="form-control">
            </div>

            <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control"><?php echo htmlspecialchars($user['address']); ?></textarea>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
            </div>
        </div>
    </form>

</div>

</body>
</html>
