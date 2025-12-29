<?php
require_once '../includes/config.php';
requireAdmin();
require_once '../includes/auth.php';

$auth = new Auth($pdo);
$message = '';

// Handle user actions
if (isset($_POST['add_user'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $phone = $_POST['phone'];
    $date_of_birth = $_POST['date_of_birth'];
    $address = $_POST['address'];
    $role = $_POST['role'];

    if ($auth->register($first_name, $last_name, $email, $password, $phone, $date_of_birth, $address)) {
        // Update role if needed
        if ($role !== 'patient') {
            $user_id = $pdo->lastInsertId();
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$role, $user_id]);
        }
        $message = "User added successfully!";
    } else {
        $message = "Error adding user. Email may already exist.";
    }
}

if (isset($_POST['update_user'])) {
    $id = $_POST['id'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $date_of_birth = $_POST['date_of_birth'];
    $address = $_POST['address'];
    $role = $_POST['role'];

    if ($auth->updateUser($id, $first_name, $last_name, $email, $phone, $date_of_birth, $address, $role)) {
        $message = "User updated successfully!";
    } else {
        $message = "Error updating user.";
    }
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    if ($auth->deleteUser($id)) {
        $message = "User deleted successfully!";
    } else {
        $message = "Error deleting user.";
    }
}

$users = $auth->getAllUsers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Users - MediBook Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <?php include 'sidebar.php'; ?>
    
        

        <div class="flex-fill p-4 overflow-auto">
            <h1 class="h3 fw-bold mb-4">Manage Users</h1>

            <?php if ($message): ?>
                <div class="alert alert-success" role="alert">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="bg-white rounded p-4 shadow mb-4">
                <h2 class="h5 mb-4">Add New User</h2>
                <div class="row gy-3">
                    <div class="col-md-6">
                        <label for="first_name" class="form-label">First Name</label>
                        <input id="first_name" type="text" name="first_name" required class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input id="last_name" type="text" name="last_name" required class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" required class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" required class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone</label>
                        <input id="phone" type="text" name="phone" class="form-control" />
                    </div>
                    <div class="col-md-6">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-select">
                            <option value="patient">Patient</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label">Address</label>
                        <textarea id="address" name="address" class="form-control"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label for="date_of_birth" class="form-label">Date of Birth</label>
                        <input id="date_of_birth" type="date" name="date_of_birth" class="form-control" />
                    </div>
                    <div class="col-12 d-flex justify-content-end">
                        <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                    </div>
                </div>
            </form>

            <div class="bg-white rounded shadow p-3 overflow-auto">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase text-muted small">
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                            <td><?php echo ucfirst($user['role']); ?></td>
                            <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-warning btn-sm text-white">Edit</a>
                                <a href="?delete=<?php echo $user['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
    

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
