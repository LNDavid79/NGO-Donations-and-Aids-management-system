<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
checkAdminAccess();

// Export functionality
if (isset($_GET['export'])) {
    require '../includes/export.php';
    
    // Get all users data without limits for export
    $exportData = $pdo->query("
        SELECT id, role, name, email, gender, age, phone, country, created_at 
        FROM users 
        ORDER BY created_at DESC
    ")->fetchAll();
    
    exportToCSV($exportData, 'users_export_' . date('Y-m-d') . '.csv');
    exit();
}

$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'donor';
        $gender = $_POST['gender'] ?? 'male';
        $age = intval($_POST['age'] ?? 18);
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $country = trim($_POST['country'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if ($action === 'create') {
            // Validate password if creating new user
            if (empty($password)) {
                $errors[] = 'Password is required for new users';
            } elseif (strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters long';
            }
        }
        
        if (empty($name) || empty($email)) { 
            $errors[] = 'Name and email are required.'; 
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        
        if (!in_array($role, ['admin','donor','volunteer','beneficiary','field_officer'])) { 
            $errors[] = 'Invalid role.'; 
        }
        
        if (!$errors) {
            try {
                if ($action === 'create') {
                    // Check if email already exists
                    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $stmt->execute([$email]);
                    
                    if ($stmt->fetch()) {
                        $errors[] = 'Email already exists.';
                    } else {
                        $stmt = $pdo->prepare("
                            INSERT INTO users (role, name, email, password, gender, age, phone, address, country, is_verified) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
                        ");
                        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                        $stmt->execute([$role, $name, $email, $hashedPassword, $gender, $age, $phone, $address, $country]);
                        $success = 'User created successfully';
                    }
                } else {
                    $id = intval($_POST['id'] ?? 0);
                    if ($id > 0) {
                        if (!empty($password)) {
                            $stmt = $pdo->prepare("
                                UPDATE users 
                                SET role=?, name=?, email=?, password=?, gender=?, age=?, phone=?, address=?, country=? 
                                WHERE id=?
                            ");
                            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                            $stmt->execute([$role, $name, $email, $hashedPassword, $gender, $age, $phone, $address, $country, $id]);
                        } else {
                            $stmt = $pdo->prepare("
                                UPDATE users 
                                SET role=?, name=?, email=?, gender=?, age=?, phone=?, address=?, country=? 
                                WHERE id=?
                            ");
                            $stmt->execute([$role, $name, $email, $gender, $age, $phone, $address, $country, $id]);
                        }
                        $success = 'User updated successfully';
                    }
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
    
    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            // Prevent deleting your own account
            if ($id === $_SESSION['user_id']) {
                $errors[] = 'You cannot delete your own account.';
            } else {
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
                $success = 'User deleted successfully';
            }
        }
    }
}

// Get all users
$users = $pdo->query("
    SELECT id, role, name, email, gender, age, phone, country, created_at 
    FROM users 
    ORDER BY created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | Toumai NGO Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
	<link rel="stylesheet" href="style.css">
</head>
 <style>
    main{
        margin-left: 130px;
    }
 </style>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid ">
        <div class="row">
            <main class="col-md-10 ml-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="bi bi-people me-2"></i>User Management</h1>
                    <div>
                        <a href="?export=1" class="btn btn-success me-2">
                            <i class="bi bi-download me-1"></i> Export CSV
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                </div>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <h5><i class="bi bi-exclamation-triangle me-2"></i>Error</h5>
                        <?php foreach ($errors as $error): ?>
                            <div><?= htmlspecialchars($error) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                    </div>
                <?php endif; ?>

                <!-- Create User Card -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>Create New User</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <input type="hidden" name="action" value="create">
                            
                            <div class="col-md-6">
                                <label class="form-label">Full Name</label>
                                <input type="text" name="name" class="form-control" placeholder="Full Name" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" placeholder="Email" required>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Role</label>
                                <select name="role" class="form-select" required>
                                    <option value="donor">Donor</option>
                                    <option value="volunteer">Volunteer</option>
                                    <option value="beneficiary">Beneficiary</option>
                                    <option value="field_officer">Field Officer</option>
                                    <option value="admin">Admin</option>
                                    <option value="cashier">Cashier</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="Password" required>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label class="form-label">Age</label>
                                <input type="number" name="age" class="form-control" placeholder="Age" min="1">
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" placeholder="Phone">
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Address</label>
                                <input type="text" name="address" class="form-control" placeholder="Address">
                            </div>
                            
                            <div class="col-md-4">
                                <label class="form-label">Country</label>
                                <input type="text" name="country" class="form-control" placeholder="Country">
                            </div>
                            
                            <div class="col-12">
                                <button type="submit" class="btn btn-success">
                                    <i class="bi bi-person-plus me-2"></i>Create User
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Users List Card -->
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-people me-2"></i>All Users</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Age</th>
                                        <th>Phone</th>
                                        <th>Country</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($users)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4">
                                                <i class="bi bi-people display-4 text-muted"></i>
                                                <p class="text-muted mt-2">No users found</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($users as $u): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($u['id']) ?></td>
                                            <td><?= htmlspecialchars($u['name']) ?></td>
                                            <td><?= htmlspecialchars($u['email']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $u['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                                    <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $u['role']))) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($u['age'] ?: 'N/A') ?></td>
                                            <td><?= htmlspecialchars($u['phone'] ?: 'N/A') ?></td>
                                            <td><?= htmlspecialchars($u['country'] ?: 'N/A') ?></td>
                                            <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#edit<?= (int)$u['id'] ?>">
                                                    <i class="bi bi-pencil me-1"></i>Edit
                                                </button>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                    <button class="btn btn-sm btn-outline-danger" <?= $u['id'] === $_SESSION['user_id'] ? 'disabled title="Cannot delete your own account"' : '' ?>>
                                                        <i class="bi bi-trash me-1"></i>Delete
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        <tr class="collapse" id="edit<?= (int)$u['id'] ?>">
                                            <td colspan="9" class="bg-light">
                                                <form method="POST" class="row g-3 p-3">
                                                    <input type="hidden" name="action" value="update">
                                                    <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                                    
                                                    <div class="col-md-4">
                                                        <label class="form-label">Name</label>
                                                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($u['name']) ?>" required>
                                                    </div>
                                                    
                                                    <div class="col-md-4">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($u['email']) ?>" required>
                                                    </div>
                                                    
                                                    <div class="col-md-4">
                                                        <label class="form-label">Role</label>
                                                        <select name="role" class="form-select" required>
                                                            <?php foreach (['donor','volunteer','beneficiary','field_officer','admin'] as $r): ?>
                                                            <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>>
                                                                <?= ucfirst(str_replace('_', ' ', $r)) ?>
                                                            </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="col-md-4">
                                                        <label class="form-label">New Password (optional)</label>
                                                        <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
                                                    </div>
                                                    
                                                    <div class="col-md-4">
                                                        <label class="form-label">Phone</label>
                                                        <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($u['phone']) ?>">
                                                    </div>
                                                    
                                                    <div class="col-md-4">
                                                        <label class="form-label">Country</label>
                                                        <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($u['country']) ?>">
                                                    </div>
                                                    
                                                    <div class="col-12">
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="bi bi-save me-2"></i>Save Changes
                                                        </button>
                                                        <button type="button" class="btn btn-secondary" data-bs-toggle="collapse" data-bs-target="#edit<?= (int)$u['id'] ?>">
                                                            Cancel
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
   
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>