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

// Handle filters
$date_filter = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$member_filter = isset($_GET['member_id']) ? $_GET['member_id'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query with filters
$query = "SELECT a.*, m.full_name, m.course, m.year_level 
          FROM attendance a 
          JOIN members m ON a.member_id = m.member_id 
          WHERE 1=1";

if (!empty($date_filter)) {
    $query .= " AND DATE(a.date) = '$date_filter'";
}

if (!empty($member_filter)) {
    $query .= " AND a.member_id LIKE '%$member_filter%'";
}

if (!empty($status_filter)) {
    $query .= " AND a.status = '$status_filter'";
}

$query .= " ORDER BY a.time_in DESC";

$attendance_records = $conn->query($query);

// Get all members for filter dropdown
$members = $conn->query("SELECT member_id, full_name FROM members WHERE status = 'active' ORDER BY full_name");

// Get statistics
$today = date('Y-m-d');
$total_today_result = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = '$today'");
$total_today = $total_today_result ? $total_today_result->fetch_assoc()['count'] : 0;

$present_today_result = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = '$today' AND time_out IS NULL");
$present_today = $present_today_result ? $present_today_result->fetch_assoc()['count'] : 0;

$completed_today_result = $conn->query("SELECT COUNT(*) as count FROM attendance WHERE DATE(date) = '$today' AND time_out IS NOT NULL");
$completed_today = $completed_today_result ? $completed_today_result->fetch_assoc()['count'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Records - ROTC Attendance System</title>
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
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .photo-thumbnail {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
        }
        .photo-modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
        }
        .photo-modal-content {
            margin: auto;
            display: block;
            max-width: 90%;
            max-height: 90%;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }
        .photo-modal-close {
            position: absolute;
            top: 15px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
        /* Fixed action buttons - vertical alignment */
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
            align-items: center;
            flex-wrap: nowrap;
        }
        .action-buttons .btn {
            padding: 5px 10px;
            margin: 0;
            white-space: nowrap;
        }
        .current-ph-time {
            font-size: 0.9rem;
            color: #666;
        }
        .report-buttons {
            margin-bottom: 20px;
        }
        .btn-report {
            background: #1e3c72;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-report:hover {
            background: #0f2748;
            transform: translateY(-2px);
            color: white;
        }
        .btn-word {
            background: #2b5797;
        }
        .btn-word:hover {
            background: #1e3c72;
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
                    <a href="attendance_records.php" class="active"><i class="fas fa-clock me-2"></i>Attendance Records</a>
                    <a href="settings.php"><i class="fas fa-cog me-2"></i>Settings</a>
                    <a href="profile.php"><i class="fas fa-user-circle me-2"></i>Profile</a>  <!-- ADD THIS LINE -->
                    <a href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 content">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2>Attendance Records</h2>
                    <div class="current-ph-time">
                        <i class="fas fa-clock me-1"></i>
                        Philippine Time: <strong><?php echo date('F d, Y - h:i:s A'); ?></strong>
                        <span class="badge bg-primary ms-1">PHT (UTC+8)</span>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="text-muted">Total Today</h6>
                            <h3><?php echo $total_today; ?></h3>
                            <i class="fas fa-users text-primary"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="text-muted">Present Now (No Time Out)</h6>
                            <h3><?php echo $present_today; ?></h3>
                            <i class="fas fa-user-check text-success"></i>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="text-muted">Completed Today (With Time Out)</h6>
                            <h3><?php echo $completed_today; ?></h3>
                            <i class="fas fa-check-circle text-info"></i>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" class="row g-3" id="filterForm">
                        <div class="col-md-3">
                            <label class="form-label">Date</label>
                            <input type="date" class="form-control" name="date" id="reportDate" value="<?php echo $date_filter; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Member</label>
                            <select class="form-control" name="member_id">
                                <option value="">All Members</option>
                                <?php if ($members && $members->num_rows > 0): ?>
                                    <?php while($member = $members->fetch_assoc()): ?>
                                        <option value="<?php echo $member['member_id']; ?>" <?php echo $member_filter == $member['member_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($member['full_name']); ?> (<?php echo $member['member_id']; ?>)
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <select class="form-control" name="status">
                                <option value="">All Status</option>
                                <option value="present" <?php echo $status_filter == 'present' ? 'selected' : ''; ?>>Present</option>
                                <option value="late" <?php echo $status_filter == 'late' ? 'selected' : ''; ?>>Late</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="attendance_records.php" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Report Generation Buttons -->
                <div class="report-buttons">
                    <button onclick="generateWordReport()" class="btn btn-word btn-report">
                        <i class="fas fa-file-word"></i> Generate Word Report
                    </button>
                </div>
                
                <!-- Attendance Records Table -->
                <div class="table-container">
                    <div class="table-responsive">
                        <table class="table table-hover" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Member ID</th>
                                    <th>Name</th>
                                    <th>Course/Year</th>
                                    <th>Time In (PHT)</th>
                                    <th>Time Out (PHT)</th>
                                    <th>Duration</th>
                                    <th>Time In Photo</th>
                                    <th>Time Out Photo</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($attendance_records && $attendance_records->num_rows > 0): ?>
                                    <?php while($record = $attendance_records->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($record['date'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($record['member_id']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($record['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['course']); ?> - <?php echo htmlspecialchars($record['year_level']); ?></td>
                                        <td><?php echo date('h:i:s A', strtotime($record['time_in'])); ?></td>
                                        <td><?php echo $record['time_out'] ? date('h:i:s A', strtotime($record['time_out'])) : '<span class="text-warning">Not yet timed out</span>'; ?></td>
                                        <td>
                                            <?php 
                                            if ($record['time_out'] && $record['time_in']) {
                                                $start = strtotime($record['time_in']);
                                                $end = strtotime($record['time_out']);
                                                $diff = $end - $start;
                                                $hours = floor($diff / 3600);
                                                $minutes = floor(($diff % 3600) / 60);
                                                echo $hours . 'h ' . $minutes . 'm';
                                            } else {
                                                echo '--';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if ($record['time_in_photo']): ?>
                                                <img src="../assets/uploads/attendance_photos/<?php echo $record['time_in_photo']; ?>" 
                                                     class="photo-thumbnail" 
                                                     onclick="showPhoto('../assets/uploads/attendance_photos/<?php echo $record['time_in_photo']; ?>')">
                                            <?php else: ?>
                                                <span class="text-muted">No photo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($record['time_out_photo']): ?>
                                                <img src="../assets/uploads/attendance_photos/<?php echo $record['time_out_photo']; ?>" 
                                                     class="photo-thumbnail" 
                                                     onclick="showPhoto('../assets/uploads/attendance_photos/<?php echo $record['time_out_photo']; ?>')">
                                            <?php else: ?>
                                                <span class="text-muted">No photo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge <?php 
                                                echo $record['status'] == 'present' ? 'bg-success' : 'bg-warning text-dark'; 
                                            ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="action-buttons">
                                                <button class="btn btn-sm btn-info" onclick='viewDetails(<?php echo json_encode($record); ?>)' title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-sm btn-danger" onclick="deleteRecord(<?php echo $record['id']; ?>)" title="Delete Record">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                          </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" class="text-center">
                                            No attendance records found for the selected filters.
                                         </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Photo Modal -->
    <div id="photoModal" class="photo-modal" onclick="hidePhoto()">
        <span class="photo-modal-close">&times;</span>
        <img class="photo-modal-content" id="modalPhoto">
    </div>
    
    <!-- View Details Modal -->
    <div class="modal fade" id="viewDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Attendance Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsContent">
                    <!-- Dynamic content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Photo viewer
        function showPhoto(src) {
            document.getElementById('modalPhoto').src = src;
            document.getElementById('photoModal').style.display = 'block';
        }
        
        function hidePhoto() {
            document.getElementById('photoModal').style.display = 'none';
        }
        
        // View details
        function viewDetails(record) {
            let timeIn = new Date(record.time_in);
            let timeOut = record.time_out ? new Date(record.time_out) : null;
            let duration = '';
            
            if (timeOut) {
                let diff = (timeOut - timeIn) / 1000;
                let hours = Math.floor(diff / 3600);
                let minutes = Math.floor((diff % 3600) / 60);
                let seconds = Math.floor(diff % 60);
                duration = `${hours}h ${minutes}m ${seconds}s`;
            } else {
                duration = 'Still present';
            }
            
            let html = `
                <div class="text-center mb-3">
                    <h4>${record.full_name}</h4>
                    <p class="text-muted">${record.member_id}</p>
                </div>
                <table class="table table-bordered">
                    <tr>
                        <th>Date:</th>
                        <td>${new Date(record.date).toLocaleDateString()}</td>
                    </tr>
                    <tr>
                        <th>Time In:</th>
                        <td>${new Date(record.time_in).toLocaleTimeString()} PHT</td>
                    </tr>
                    <tr>
                        <th>Time Out:</th>
                        <td>${record.time_out ? new Date(record.time_out).toLocaleTimeString() + ' PHT' : '<span class="text-warning">Not yet timed out</span>'}</td>
                    </tr>
                    <tr>
                        <th>Duration:</th>
                        <td>${duration}</td>
                    </tr>
                    <tr>
                        <th>Status:</th>
                        <td><span class="badge ${record.status == 'present' ? 'bg-success' : 'bg-warning text-dark'}">${record.status.toUpperCase()}</span></td>
                    </tr>
                </table>
                <div class="row">
                    <div class="col-6 text-center">
                        <h6>Time In Photo</h6>
                        ${record.time_in_photo ? 
                            `<img src="../assets/uploads/attendance_photos/${record.time_in_photo}" style="max-width: 100%; max-height: 250px; border-radius: 10px;" class="img-fluid">` : 
                            '<p class="text-muted">No photo available</p>'}
                    </div>
                    <div class="col-6 text-center">
                        <h6>Time Out Photo</h6>
                        ${record.time_out_photo ? 
                            `<img src="../assets/uploads/attendance_photos/${record.time_out_photo}" style="max-width: 100%; max-height: 250px; border-radius: 10px;" class="img-fluid">` : 
                            '<p class="text-muted">No photo available</p>'}
                    </div>
                </div>
            `;
            
            document.getElementById('detailsContent').innerHTML = html;
            new bootstrap.Modal(document.getElementById('viewDetailsModal')).show();
        }
        
        // Delete record function
        function deleteRecord(id) {
            if (confirm('Are you sure you want to delete this attendance record? This action cannot be undone.')) {
                const btn = event.target.closest('button');
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                btn.disabled = true;
                
                $.ajax({
                    url: 'delete_attendance.php',
                    method: 'GET',
                    data: { id: id },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            showAlert(response.message, 'success');
                            $(`button[onclick="deleteRecord(${id})"]`).closest('tr').fadeOut(300, function() {
                                $(this).remove();
                                if ($('#attendanceTable tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                        } else {
                            showAlert(response.message, 'error');
                            btn.innerHTML = originalHtml;
                            btn.disabled = false;
                        }
                    },
                    error: function(xhr, status, error) {
                        showAlert('Error deleting record: ' + error, 'error');
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }
                });
            }
        }
        
        // Show alert function
        function showAlert(message, type) {
            const alertHtml = `
                <div class="alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed top-0 end-0 m-3" style="z-index: 9999; min-width: 300px;" role="alert">
                    <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            $('body').append(alertHtml);
            setTimeout(() => {
                $('.alert').fadeOut(300, function() { $(this).remove(); });
            }, 3000);
        }
        
        // Generate Word Report
        function generateWordReport() {
            // Get current filter values
            const date = document.getElementById('reportDate').value;
            const memberId = document.querySelector('select[name="member_id"]').value;
            const status = document.querySelector('select[name="status"]').value;
            
            // Show loading
            showAlert('Generating report...', 'info');
            
            // Create form and submit
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'generate_report.php';
            form.target = '_blank';
            
            const dateInput = document.createElement('input');
            dateInput.type = 'hidden';
            dateInput.name = 'date';
            dateInput.value = date;
            form.appendChild(dateInput);
            
            const memberInput = document.createElement('input');
            memberInput.type = 'hidden';
            memberInput.name = 'member_id';
            memberInput.value = memberId;
            form.appendChild(memberInput);
            
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = status;
            form.appendChild(statusInput);
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        }
        
        // Close modal with ESC key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hidePhoto();
            }
        });
    </script>
</body>
</html>