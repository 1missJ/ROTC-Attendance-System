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

// Get statistics
$total_members = $conn->query("SELECT COUNT(*) as count FROM members WHERE status = 'active'")->fetch_assoc()['count'];

// Fix: Today's attendance count (using correct date format)
$today = date('Y-m-d');
$today_attendance = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = '$today'")->fetch_assoc()['count'];

// Fix: Currently present (timed in but not timed out)
$present_today = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = '$today' AND time_out IS NULL")->fetch_assoc()['count'];

// Get attendance enabled status
$settings_result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'attendance_enabled'");
$attendance_enabled = '0';
if ($settings_result && $settings_result->num_rows > 0) {
    $attendance_enabled = $settings_result->fetch_assoc()['setting_value'];
}

// Get all time settings
$time_settings = [];
$time_result = $conn->query("SELECT setting_key, setting_value FROM settings");
if ($time_result && $time_result->num_rows > 0) {
    while ($row = $time_result->fetch_assoc()) {
        $time_settings[$row['setting_key']] = $row['setting_value'];
    }
}

// Set default late threshold if not set
$late_threshold = isset($time_settings['late_threshold']) ? $time_settings['late_threshold'] : '08:00:00';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROTC Attendance System - Admin Dashboard</title>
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
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }
        .stat-card i {
            position: absolute;
            right: 20px;
            bottom: 20px;
            font-size: 60px;
            opacity: 0.2;
        }
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        input:checked + .toggle-slider {
            background-color: #2196F3;
        }
        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }
        .current-ph-time {
            font-size: 0.9rem;
            color: #666;
            margin-left: 15px;
        }
        .badge-late {
            background-color: #ffc107;
            color: #000;
        }
        .badge-present {
            background-color: #28a745;
            color: #fff;
        }
        .table-responsive {
            overflow-x: auto;
        }
        .duration-cell {
            font-family: monospace;
            font-size: 0.9rem;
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
                    <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
                    <a href="manage_members.php"><i class="fas fa-users me-2"></i>Manage Members</a>
                    <a href="attendance_records.php"><i class="fas fa-clock me-2"></i>Attendance Records</a>
                    <a href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2>Dashboard</h2>
                    <div class="current-ph-time">
                        <i class="fas fa-clock me-1"></i>
                        Philippine Time: <strong><?php echo date('F d, Y - h:i:s A'); ?></strong>
                        <span class="badge bg-primary ms-1">PHT (UTC+8)</span>
                    </div>
                </div>
                
                <!-- Attendance Toggle -->
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h5>Attendance System</h5>
                            <p class="text-muted mb-0">Enable/disable attendance taking (based on Philippine Time)</p>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-3">Status: 
                                <span class="badge <?php echo $attendance_enabled == '1' ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $attendance_enabled == '1' ? 'ENABLED' : 'DISABLED'; ?>
                                </span>
                            </span>
                            <label class="toggle-switch">
                                <input type="checkbox" id="attendanceToggle" <?php echo $attendance_enabled == '1' ? 'checked' : ''; ?>>
                                <span class="toggle-slider"></span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="text-muted">Total Active Members</h6>
                            <h3><?php echo $total_members; ?></h3>
                            <i class="fas fa-users text-primary"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="text-muted">Today's Attendance</h6>
                            <h3><?php echo $today_attendance; ?></h3>
                            <i class="fas fa-clock text-success"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="text-muted">Currently Present</h6>
                            <h3><?php echo $present_today; ?></h3>
                            <i class="fas fa-user-check text-info"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Attendance -->
                <div class="stat-card">
                    <h5>Recent Attendance Records (Last 10)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Member ID</th>
                                    <th>Name</th>
                                    <th>Date</th>
                                    <th>Time In (PHT)</th>
                                    <th>Time Out (PHT)</th>
                                    <th>Duration</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Fix: Get recent attendance with correct JOIN and ORDER BY
                                $recent_query = "
                                    SELECT a.*, m.full_name 
                                    FROM attendance a 
                                    INNER JOIN members m ON a.member_id = m.member_id 
                                    ORDER BY a.id DESC 
                                    LIMIT 10
                                ";
                                $recent = $conn->query($recent_query);
                                
                                if ($recent && $recent->num_rows > 0):
                                    while($row = $recent->fetch_assoc()):
                                        // Calculate duration if timed out
                                        $duration = '--';
                                        $duration_class = '';
                                        if ($row['time_out'] && $row['time_in']) {
                                            $time_in_ts = strtotime($row['time_in']);
                                            $time_out_ts = strtotime($row['time_out']);
                                            $diff_seconds = $time_out_ts - $time_in_ts;
                                            $hours = floor($diff_seconds / 3600);
                                            $minutes = floor(($diff_seconds % 3600) / 60);
                                            $duration = $hours . 'h ' . $minutes . 'm';
                                            $duration_class = 'duration-cell';
                                        }
                                        
                                        // Use database status (should be correct now with fixed time_in.php)
                                        $status = $row['status'];
                                        $status_badge_class = ($status == 'present') ? 'bg-success' : 'bg-warning text-dark';
                                        $status_text = ucfirst($status);
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['member_id']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                    <td><?php echo date('h:i:s A', strtotime($row['time_in'])); ?></td>
                                    <td>
                                        <?php if ($row['time_out']): ?>
                                            <?php echo date('h:i:s A', strtotime($row['time_out'])); ?>
                                        <?php else: ?>
                                            <span class="text-warning">Not yet timed out</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="<?php echo $duration_class; ?>"><?php echo $duration; ?></td>
                                    <td>
                                        <span class="badge <?php echo $status_badge_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php 
                                    endwhile;
                                else:
                                ?>
                                <tr>
                                    <td colspan="7" class="text-center">No attendance records found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Alert for timezone -->
                <div class="alert alert-info alert-dismissible fade show mt-3" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <strong>Philippine Time (PHT) Active:</strong> All times displayed are in Philippine Standard Time (UTC+8).
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    $('#attendanceToggle').change(function() {
        var status = $(this).is(':checked') ? 1 : 0;
        $.ajax({
            url: 'toggle_attendance.php',
            method: 'POST',
            data: {status: status},
            success: function(response) {
                location.reload();
            },
            error: function() {
                alert('Error toggling attendance system');
            }
        });
    });
    </script>
</body>
</html>