<?php
// Set timezone to Philippine Time at the very beginning
date_default_timezone_set('Asia/Manila');

session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: ../index.php');
    exit();
}

$db = new Database();
$conn = $db->getConnection();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get time in settings
    $time_in_start = mysqli_real_escape_string($conn, $_POST['time_in_start']);
    $time_in_end = mysqli_real_escape_string($conn, $_POST['time_in_end']);
    $late_threshold = mysqli_real_escape_string($conn, $_POST['late_threshold']);
    
    // Get timeout settings
    $timeout_enabled = mysqli_real_escape_string($conn, $_POST['timeout_enabled']);
    $timeout_required = mysqli_real_escape_string($conn, $_POST['timeout_required']);
    $timeout_start = mysqli_real_escape_string($conn, $_POST['timeout_start']);
    $timeout_end = mysqli_real_escape_string($conn, $_POST['timeout_end']);
    $timeout_min_duration = mysqli_real_escape_string($conn, $_POST['timeout_min_duration']);
    
    // All settings keys and their values
    $settings_data = [
        'time_in_start' => $time_in_start,
        'time_in_end' => $time_in_end,
        'late_threshold' => $late_threshold,
        'timeout_enabled' => $timeout_enabled,
        'timeout_required' => $timeout_required,
        'timeout_start' => $timeout_start,
        'timeout_end' => $timeout_end,
        'timeout_min_duration' => $timeout_min_duration
    ];
    
    // Update or insert each setting
    foreach ($settings_data as $key => $value) {
        $check = $conn->query("SELECT * FROM settings WHERE setting_key = '$key'");
        
        if ($check && $check->num_rows > 0) {
            $conn->query("UPDATE settings SET setting_value = '$value' WHERE setting_key = '$key'");
        } else {
            $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('$key', '$value')");
        }
    }
    
    $_SESSION['message'] = "Settings updated successfully!";
    header('Location: settings.php');
    exit();
}

// Get current settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Default values for time in settings
$default_settings = [
    'time_in_start' => '07:00:00',
    'time_in_end' => '08:00:00',
    'late_threshold' => '08:00:00'
];

// Default values for timeout settings
$default_timeout_settings = [
    'timeout_enabled' => '1',
    'timeout_required' => '0',
    'timeout_start' => '17:00:00',
    'timeout_end' => '18:00:00',
    'timeout_min_duration' => '60'
];

// Merge defaults
foreach ($default_settings as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}

foreach ($default_timeout_settings as $key => $value) {
    if (!isset($settings[$key])) {
        $settings[$key] = $value;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - ROTC Attendance System</title>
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
        .settings-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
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
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-save:hover {
            background: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52,152,219,0.3);
        }
        .info-box {
            background: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .info-box i {
            color: #3498db;
            margin-right: 10px;
        }
        .current-time {
            background: #e9ecef;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 0.95rem;
            color: #666;
        }
        .ph-time {
            font-weight: bold;
            color: #2c3e50;
        }
        hr {
            margin: 30px 0;
        }
        .settings-section {
            margin-top: 30px;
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
                    <a href="settings.php" class="active"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>System Settings</h2>
                    <div class="current-time">
                        <i class="fas fa-clock me-2"></i>
                        <span class="ph-time">
                            <?php 
                            echo date('F d, Y - h:i A'); 
                            ?>
                        </span>
                        <span class="badge bg-primary ms-2">PHT</span>
                    </div>
                </div>
                
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php 
                        echo $_SESSION['message'];
                        unset($_SESSION['message']);
                        ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <div class="settings-card">
                    <form method="POST">
                        <!-- TIME IN SETTINGS SECTION -->
                        <div class="info-box">
                            <i class="fas fa-info-circle fa-2x float-start me-3"></i>
                            <div>
                                <h5 class="mb-1">Attendance Time Settings</h5>
                                <p class="mb-0 text-muted">Configure the time parameters for attendance taking. These settings affect when cadets can time in and when they are considered late.</p>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-clock text-primary me-2"></i>Time In Start
                                    </label>
                                    <input type="time" class="form-control" name="time_in_start" 
                                           value="<?php echo htmlspecialchars($settings['time_in_start']); ?>" required>
                                    <small class="text-muted">When attendance taking begins (Philippine Time)</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-clock text-danger me-2"></i>Time In End
                                    </label>
                                    <input type="time" class="form-control" name="time_in_end" 
                                           value="<?php echo htmlspecialchars($settings['time_in_end']); ?>" required>
                                    <small class="text-muted">Last chance to time in (Philippine Time)</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-exclamation-triangle text-warning me-2"></i>Late Threshold
                                    </label>
                                    <input type="time" class="form-control" name="late_threshold" 
                                           value="<?php echo htmlspecialchars($settings['late_threshold']); ?>" required>
                                    <small class="text-muted">Time when attendance becomes "late" (Philippine Time)</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-info-circle text-info me-2"></i>Current Philippine Time
                                    </label>
                                    <div class="form-control bg-light" readonly>
                                        <strong><?php echo date('h:i A'); ?></strong> 
                                        <span class="badge bg-primary ms-2">PHT</span>
                                        <small class="text-muted d-block mt-1">UTC+8 (Philippine Standard Time)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- TIME OUT SETTINGS SECTION -->
                        <div class="settings-section">
                            <hr>
                            <h5 class="mb-3">Time Out Settings</h5>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-toggle-on me-2"></i>Enable Time Out
                                        </label>
                                        <select class="form-control" name="timeout_enabled">
                                            <option value="1" <?php echo (isset($settings['timeout_enabled']) && $settings['timeout_enabled'] == '1') ? 'selected' : ''; ?>>Enabled</option>
                                            <option value="0" <?php echo (isset($settings['timeout_enabled']) && $settings['timeout_enabled'] == '0') ? 'selected' : ''; ?>>Disabled</option>
                                        </select>
                                        <small class="text-muted">Enable/disable time out feature</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-exclamation-circle me-2"></i>Time Out Requirement
                                        </label>
                                        <select class="form-control" name="timeout_required">
                                            <option value="0" <?php echo (isset($settings['timeout_required']) && $settings['timeout_required'] == '0') ? 'selected' : ''; ?>>Optional</option>
                                            <option value="1" <?php echo (isset($settings['timeout_required']) && $settings['timeout_required'] == '1') ? 'selected' : ''; ?>>Required</option>
                                        </select>
                                        <small class="text-muted">Optional = can timeout anytime, Required = must timeout within time window</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-clock me-2"></i>Time Out Start
                                        </label>
                                        <input type="time" class="form-control" name="timeout_start" 
                                               value="<?php echo isset($settings['timeout_start']) ? htmlspecialchars($settings['timeout_start']) : '17:00:00'; ?>">
                                        <small class="text-muted">When time out window begins</small>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-clock me-2"></i>Time Out End
                                        </label>
                                        <input type="time" class="form-control" name="timeout_end" 
                                               value="<?php echo isset($settings['timeout_end']) ? htmlspecialchars($settings['timeout_end']) : '18:00:00'; ?>">
                                        <small class="text-muted">When time out window ends</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-hourglass-half me-2"></i>Minimum Duration Before Time Out
                                        </label>
                                        <input type="number" class="form-control" name="timeout_min_duration" 
                                               value="<?php echo isset($settings['timeout_min_duration']) ? htmlspecialchars($settings['timeout_min_duration']) : '60'; ?>"
                                               min="1" max="480">
                                        <small class="text-muted">Minimum minutes a cadet must stay before allowed to timeout (e.g., 60 minutes = 1 hour)</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <hr class="my-4">
                        
                        <div class="alert alert-info">
                            <i class="fas fa-lightbulb me-2"></i>
                            <strong>How it works:</strong>
                            <ul class="mb-0 mt-2">
                                <li>Cadets who time in before <strong><?php echo date('h:i A', strtotime($settings['late_threshold'])); ?></strong> are marked as <span class="badge bg-success">PRESENT</span></li>
                                <li>Cadets who time in after <strong><?php echo date('h:i A', strtotime($settings['late_threshold'])); ?></strong> are marked as <span class="badge bg-warning">LATE</span></li>
                                <li>Attendance is only allowed between <strong><?php echo date('h:i A', strtotime($settings['time_in_start'])); ?></strong> and <strong><?php echo date('h:i A', strtotime($settings['time_in_end'])); ?></strong></li>
                                <?php if ($settings['timeout_enabled'] == '1'): ?>
                                <li>Time out is <?php echo $settings['timeout_required'] == '1' ? 'required' : 'optional'; ?> 
                                    <?php if ($settings['timeout_required'] == '1'): ?>
                                    between <strong><?php echo date('h:i A', strtotime($settings['timeout_start'])); ?></strong> and <strong><?php echo date('h:i A', strtotime($settings['timeout_end'])); ?></strong>
                                    <?php endif; ?>
                                </li>
                                <li>Minimum attendance duration: <strong><?php echo $settings['timeout_min_duration']; ?> minutes</strong> before allowed to timeout</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        
                        <div class="text-center mt-4">
                            <button type="submit" class="btn-save">
                                <i class="fas fa-save me-2"></i>Save Settings
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary ms-2">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>