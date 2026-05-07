<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ../index.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

$admin_name = $_SESSION['admin_name'];
$message = '';
$error = '';

// Get current admin info
$admin_query = $conn->query("SELECT * FROM users WHERE full_name = '$admin_name' LIMIT 1");
$admin = $admin_query->fetch_assoc();

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Verify current password
    if ($current_password !== 'admin123') { // In production, use password_verify()
        $error = 'Current password is incorrect';
    } elseif (strlen($new_password) < 6) {
        $error = 'New password must be at least 6 characters';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New password and confirm password do not match';
    } else {
        // Update password (in production, use password_hash())
        $update = $conn->query("UPDATE users SET password = '$new_password' WHERE username = '{$admin['username']}'");
        if ($update) {
            $message = 'Password changed successfully!';
        } else {
            $error = 'Error updating password: ' . $conn->error;
        }
    }
}

// Handle username change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_username'])) {
    $new_username = mysqli_real_escape_string($conn, $_POST['new_username']);
    $password_confirm = $_POST['password_confirm'];
    
    // Verify password
    if ($password_confirm !== 'admin123') { // In production, use password_verify()
        $error = 'Password is incorrect';
    } elseif (strlen($new_username) < 4) {
        $error = 'Username must be at least 4 characters';
    } else {
        // Check if username already exists
        $check = $conn->query("SELECT * FROM users WHERE username = '$new_username' AND username != '{$admin['username']}'");
        if ($check->num_rows > 0) {
            $error = 'Username already exists';
        } else {
            $update = $conn->query("UPDATE users SET username = '$new_username' WHERE id = {$admin['id']}");
            if ($update) {
                $message = 'Username changed successfully! Please login again.';
                session_destroy();
                header('refresh:3; url=../index.php');
            } else {
                $error = 'Error updating username: ' . $conn->error;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings - ROTC Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #2c3e50;
            color: white;
        }
        .sidebar a {
            color: #ecf0f1;
            text-decoration: none;
            padding: 15px 20px;
            display: block;
            transition: 0.3s;
        }
        .sidebar a:hover {
            background: #34495e;
            padding-left: 30px;
        }
        .sidebar a.active {
            background: #3498db;
        }
        .content {
            padding: 20px;
        }
        .profile-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 600px;
            margin: 0 auto;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .form-control {
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 1rem;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.2rem rgba(52,152,219,0.25);
        }
        .btn-save {
            background: #3498db;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-save:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .current-info {
            background: #e9ecef;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        hr {
            margin: 30px 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-3">
                    <h4 class="text-center">ROTC System</h4>
                </div>
                <nav>
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="manage_members.php"><i class="fas fa-users me-2"></i>Manage Members</a>
                    <a href="attendance_records.php"><i class="fas fa-clock me-2"></i>Attendance Records</a>
                    <a href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php" class="active"><i class="fas fa-user-circle me-2"></i>Profile</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Profile Settings</h2>
                    <div class="current-time">
                        <i class="fas fa-clock me-2"></i>
                        <?php echo date('F d, Y - h:i A'); ?>
                    </div>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="profile-card">
                    <div class="info-box">
                        <i class="fas fa-info-circle fa-2x float-start me-3"></i>
                        <div>
                            <h5 class="mb-1">Account Settings</h5>
                            <p class="mb-0 text-muted">Manage your username and password. Keep your credentials secure.</p>
                        </div>
                    </div>
                    
                    <!-- Current Info -->
                    <div class="current-info">
                        <h6><i class="fas fa-user-shield me-2"></i>Current Account Information</h6>
                        <table class="table table-borderless mb-0">
                            <tr>
                                <td width="120"><strong>Username:</strong></td>
                                <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Full Name:</strong></td>
                                <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Change Username Form -->
                    <form method="POST">
                        <h5 class="mb-3"><i class="fas fa-user-edit me-2"></i>Change Username</h5>
                        <div class="form-group">
                            <label class="form-label">New Username</label>
                            <input type="text" class="form-control" name="new_username" placeholder="Enter new username" required minlength="4">
                            <small class="text-muted">Username must be at least 4 characters</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" name="password_confirm" placeholder="Enter your current password to confirm" required>
                            <small class="text-muted">Enter your current password to change username</small>
                        </div>
                        <button type="submit" name="change_username" class="btn-save">
                            <i class="fas fa-save me-2"></i>Change Username
                        </button>
                    </form>
                    
                    <hr>
                    
                    <!-- Change Password Form -->
                    <form method="POST">
                        <h5 class="mb-3"><i class="fas fa-key me-2"></i>Change Password</h5>
                        <div class="form-group">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password" placeholder="Enter current password" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" placeholder="Enter new password" required minlength="6">
                            <small class="text-muted">Password must be at least 6 characters</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" placeholder="Confirm new password" required>
                        </div>
                        <button type="submit" name="change_password" class="btn-save">
                            <i class="fas fa-save me-2"></i>Change Password
                        </button>
                    </form>
                    
                    <hr>
                    
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Security Notice:</strong> Never share your password with anyone. ROTC staff will never ask for your password.
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>