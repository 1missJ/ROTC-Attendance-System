<?php
session_start();
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

// Check if attendance is enabled
$settings_result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'attendance_enabled'");
$attendance_enabled = '0';
if ($settings_result && $settings_result->num_rows > 0) {
    $attendance_enabled = $settings_result->fetch_assoc()['setting_value'];
}

if (!$attendance_enabled) {
    die("
    <div style='text-align: center; margin-top: 50px; font-family: Arial, sans-serif;'>
        <h2 style='color: #dc3545;'>Attendance system is currently disabled</h2>
        <p style='color: #6c757d;'>Please contact the ROTC administrator.</p>
        <a href='../index.php' style='display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px;'>Go to Login</a>
    </div>");
}

// Get member if ID is provided
$member_info = null;
if (isset($_GET['id'])) {
    $member_id = mysqli_real_escape_string($conn, $_GET['id']);
    $member_result = $conn->query("SELECT * FROM members WHERE member_id = '$member_id' AND status = 'active'");
    if ($member_result && $member_result->num_rows > 0) {
        $member_info = $member_result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROTC Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 15px;
        }
        
        .container {
            width: 100%;
            max-width: 800px; /* Pinalaki para sa malaking camera */
        }
        
        .card {
            background: white;
            border-radius: 20px;
            padding: 30px 25px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            width: 100%;
        }
        
        h2 {
            color: #333;
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 25px;
            font-size: 0.95rem;
        }
        
        .member-card {
            background: #f0f4f8;
            border-left: 5px solid #28a745;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: none;
        }
        
        .member-card.show {
            display: block;
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .member-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .member-details {
            color: #666;
            font-size: 0.95rem;
        }
        
        .member-id {
            color: #28a745;
            font-weight: 500;
            font-size: 0.9rem;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #dee2e6;
        }
        
        .input-group {
            display: flex;
            margin-bottom: 20px;
        }
        
        .input-group input {
            flex: 1;
            border: 2px solid #e9ecef;
            border-right: none;
            padding: 15px;
            font-size: 1.1rem;
            border-radius: 12px 0 0 12px;
            outline: none;
        }
        
        .input-group input:focus {
            border-color: #667eea;
        }
        
        .input-group button {
            border: 2px solid #e9ecef;
            border-left: none;
            background: white;
            padding: 0 20px;
            border-radius: 0 12px 12px 0;
            color: #666;
            cursor: pointer;
        }
        
        .btn-group {
            display: flex;
            gap: 10px;
            margin: 25px 0 15px;
        }
        
        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover:not(:disabled) {
            background: #218838;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover:not(:disabled) {
            background: #c82333;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        /* BIG CAMERA SECTION */
        .camera-section {
            display: none;
            margin: 20px 0;
        }
        
        .camera-section.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .camera-container {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            background: #000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            width: 100%;
            aspect-ratio: 4/3; /* Fixed aspect ratio */
        }
        
        #video {
            width: 100%;
            height: 100%;
            display: block;
            transform: scaleX(-1); /* Mirror effect */
            object-fit: cover;
        }
        
        .camera-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 10;
        }
        
        .face-frame {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 350px; /* Mas malaking bilog */
            height: 350px;
            border: 4px solid rgba(255, 255, 255, 0.9);
            border-radius: 50%;
            box-shadow: 
                0 0 0 999px rgba(0, 0, 0, 0.5),
                0 0 20px rgba(255, 255, 255, 0.5);
            animation: pulse 2s infinite;
        }
        
        @media (max-width: 768px) {
            .face-frame {
                width: 280px;
                height: 280px;
            }
        }
        
        @media (max-width: 480px) {
            .face-frame {
                width: 220px;
                height: 220px;
            }
        }
        
        @keyframes pulse {
            0% {
                border-color: rgba(255, 255, 255, 0.9);
                box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.5), 0 0 20px rgba(255, 255, 255, 0.5);
            }
            50% {
                border-color: rgba(102, 126, 234, 0.9);
                box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.5), 0 0 30px rgba(102, 126, 234, 0.8);
            }
            100% {
                border-color: rgba(255, 255, 255, 0.9);
                box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.5), 0 0 20px rgba(255, 255, 255, 0.5);
            }
        }
        
        .camera-guide {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            color: white;
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
            z-index: 20;
            background: rgba(0,0,0,0.7);
            padding: 12px 25px;
            border-radius: 50px;
            backdrop-filter: blur(5px);
            white-space: nowrap;
        }
        
        .camera-guide i {
            margin-right: 8px;
            color: #ffd700;
        }
        
        .camera-status {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 0.9rem;
            z-index: 20;
            backdrop-filter: blur(5px);
        }
        
        .countdown {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 8rem; /* Mas malaking countdown */
            font-weight: 800;
            color: white;
            text-shadow: 0 0 30px rgba(0,0,0,0.8);
            z-index: 30;
            display: none;
            animation: countdownPulse 1s infinite;
        }
        
        @keyframes countdownPulse {
            0% {
                transform: translate(-50%, -50%) scale(1);
                opacity: 1;
            }
            100% {
                transform: translate(-50%, -50%) scale(1.5);
                opacity: 0;
            }
        }
        
        .countdown.show {
            display: block;
        }
        
        .preview-section {
            display: none;
            text-align: center;
            margin: 20px 0;
        }
        
        .preview-section.show {
            display: block;
        }
        
        .preview-image {
            width: 250px;
            height: 250px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #28a745;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            margin: 10px auto;
            transform: scaleX(-1);
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 30px;
        }
        
        .loading.show {
            display: block;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .alert {
            border-radius: 12px;
            padding: 15px 20px;
            margin-top: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border-left: 4px solid #ffc107;
        }
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }
        
        .quick-tips {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            font-size: 0.9rem;
            color: #666;
            margin-top: 20px;
        }
        
        .quick-tips i {
            color: #667eea;
            margin-right: 8px;
        }
        
        .quick-tips p {
            margin-bottom: 8px;
        }
        
        .status-badge {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .badge-active {
            background: #28a745;
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 0.9rem;
            display: inline-block;
        }
        
        .badge-active i {
            margin-right: 5px;
            animation: blink 2s infinite;
        }
        
        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="status-badge">
                <span class="badge-active">
                    <i class="fas fa-circle"></i> Attendance System Active
                </span>
            </div>
            
            <h2>ROTC Attendance</h2>
            <p class="subtitle">Enter your ID to time in or out</p>
            
            <!-- Member Info Card -->
            <div class="member-card" id="memberCard">
                <div class="member-name" id="displayName">-</div>
                <div class="member-details" id="displayDetails">-</div>
                <div class="member-id" id="displayID">ID: -</div>
            </div>
            
            <!-- ID Input -->
            <div class="input-group">
                <input type="text" id="memberId" class="form-control" placeholder="Enter ROTC ID (e.g., ROTC20240001)" value="<?php echo $member_info ? $member_info['member_id'] : ''; ?>" autocomplete="off">
                <button id="clearBtn"><i class="fas fa-times"></i></button>
            </div>
            
            <!-- Camera Section -->
            <div class="camera-section" id="cameraSection">
                <div class="camera-container">
                    <video id="video" autoplay playsinline></video>
                    
                    <div class="camera-overlay">
                        <div class="face-frame"></div>
                    </div>
                    
                    <div class="camera-status" id="cameraStatus">
                        <i class="fas fa-circle-notch fa-spin"></i> Preparing camera...
                    </div>
                    
                    <div class="camera-guide" id="cameraGuide">
                        <i class="fas fa-smile"></i> Look at the circle and smile!
                    </div>
                    
                    <div class="countdown" id="countdown">3</div>
                </div>
            </div>
            
            <!-- Preview Section -->
            <div class="preview-section" id="previewSection">
                <img id="preview" class="preview-image" src="" alt="Preview">
                <p class="text-success mt-2"><i class="fas fa-check-circle"></i> Photo captured!</p>
            </div>
            
            <!-- Loading -->
            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p id="loadingMessage">Processing...</p>
            </div>
            
            <!-- Action Buttons -->
            <div class="btn-group">
                <button class="btn btn-success" id="timeInBtn" onclick="startAttendance('in')">
                    <i class="fas fa-sign-in-alt"></i> TIME IN
                </button>
                <button class="btn btn-danger" id="timeOutBtn" onclick="startAttendance('out')">
                    <i class="fas fa-sign-out-alt"></i> TIME OUT
                </button>
            </div>
            
            <!-- Cancel Button -->
            <button class="btn btn-secondary" id="cancelBtn" style="display: none;" onclick="cancelAttendance()">
                <i class="fas fa-times"></i> Cancel
            </button>
            
            <!-- Quick Tips -->
            <div class="quick-tips">
                <p class="mb-2"><i class="fas fa-lightbulb"></i> <strong>Quick Tips:</strong></p>
                <p class="mb-1"><i class="fas fa-circle"></i> Press ENTER after typing your ID</p>
                <p class="mb-1"><i class="fas fa-circle"></i> Look directly at the circle</p>
                <p class="mb-1"><i class="fas fa-circle"></i> Wait for the countdown (3 seconds)</p>
                <p class="mb-0"><i class="fas fa-circle"></i> Smile for the camera!</p>
            </div>
            
            <!-- Message Area -->
            <div id="messageArea"></div>
        </div>
    </div>
    
    <canvas id="canvas" style="display: none;"></canvas>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
    let currentMember = null;
    let cameraStream = null;
    let isProcessing = false;
    let attendanceType = null;
    
    // Auto check if may ID sa URL
    <?php if ($member_info): ?>
    $(document).ready(function() {
        checkMember('<?php echo $member_info['member_id']; ?>');
    });
    <?php endif; ?>
    
    // ID Input handler
    $('#memberId').on('keypress', function(e) {
        if (e.which == 13) {
            e.preventDefault();
            let id = $(this).val().trim();
            if (id.length >= 8) {
                checkMember(id);
            } else {
                showMessage('Please enter a valid Member ID', 'warning');
            }
        }
    });
    
    // ID Input change handler
    $('#memberId').on('input', function() {
        let id = $(this).val().trim();
        if (id.length >= 8) {
            checkMember(id);
        }
    });
    
    // Clear button
    $('#clearBtn').click(function() {
        $('#memberId').val('').focus();
        hideMemberCard();
        disableButtons();
    });
    
    function checkMember(id) {
        showLoading('Checking member...');
        
        $.ajax({
            url: 'check_member.php',
            method: 'POST',
            data: {member_id: id},
            dataType: 'json',
            success: function(response) {
                hideLoading();
                
                if (response.status === 'success') {
                    currentMember = response.member;
                    showMemberCard(response.member);
                    checkAttendanceStatus(id);
                    showMessage('Member found! Click TIME IN or TIME OUT', 'success');
                } else {
                    currentMember = null;
                    hideMemberCard();
                    disableButtons();
                    showMessage(response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                hideLoading();
                showMessage('Connection error: ' + error, 'error');
                console.error('AJAX Error:', error);
                console.error('Response:', xhr.responseText);
            }
        });
    }
    
    function checkAttendanceStatus(id) {
        $.ajax({
            url: 'check_status.php',
            method: 'POST',
            data: {member_id: id},
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    if (response.has_attendance) {
                        if (response.has_time_in && !response.has_time_out) {
                            $('#timeInBtn').prop('disabled', true);
                            $('#timeOutBtn').prop('disabled', false);
                            showMessage('You have already timed in. Please time out when leaving.', 'info');
                        } else if (response.has_time_in && response.has_time_out) {
                            $('#timeInBtn, #timeOutBtn').prop('disabled', true);
                            showMessage('You have completed your attendance for today.', 'info');
                        }
                    } else {
                        $('#timeInBtn').prop('disabled', false);
                        $('#timeOutBtn').prop('disabled', true);
                    }
                }
            },
            error: function(xhr, status, error) {
                console.error('Status check error:', error);
            }
        });
    }
    
    function showMemberCard(member) {
        $('#displayName').text(member.full_name);
        $('#displayDetails').text(member.course + ' - ' + member.year_level);
        $('#displayID').text('ID: ' + member.member_id);
        $('#memberCard').addClass('show');
    }
    
    function hideMemberCard() {
        $('#memberCard').removeClass('show');
        currentMember = null;
    }
    
    function disableButtons() {
        $('#timeInBtn, #timeOutBtn').prop('disabled', true);
    }
    
    async function startAttendance(type) {
        if (isProcessing) {
            showMessage('Please wait, processing...', 'warning');
            return;
        }
        
        if (!currentMember) {
            showMessage('Please enter your ID first', 'warning');
            return;
        }
        
        attendanceType = type;
        isProcessing = true;
        
        $('#timeInBtn, #timeOutBtn').prop('disabled', true);
        $('#cancelBtn').show();
        $('#cameraSection').addClass('show');
        $('#cameraStatus').html('<i class="fas fa-circle-notch fa-spin"></i> Starting camera...');
        $('#cameraGuide').html('<i class="fas fa-smile"></i> Look at the circle and smile!');
        
        try {
            // Start camera with higher resolution
            cameraStream = await navigator.mediaDevices.getUserMedia({ 
                video: { 
                    width: { ideal: 1280 },
                    height: { ideal: 720 },
                    facingMode: 'user'
                },
                audio: false
            });
            
            const video = document.getElementById('video');
            video.srcObject = cameraStream;
            
            // Wait for video to be ready
            await new Promise((resolve) => {
                video.onloadedmetadata = () => {
                    video.play();
                    resolve();
                };
            });
            
            // Update status
            $('#cameraStatus').html('<i class="fas fa-check-circle"></i> Camera ready');
            $('#cameraGuide').html('<i class="fas fa-hourglass-half"></i> Get ready...');
            
            // Small delay
            await new Promise(r => setTimeout(r, 1000));
            
            // Start countdown
            for (let i = 3; i > 0; i--) {
                $('#countdown').text(i).addClass('show');
                $('#cameraGuide').html(`<i class="fas fa-clock"></i> Capturing in ${i}...`);
                await new Promise(r => setTimeout(r, 1000));
                $('#countdown').removeClass('show');
            }
            
            // Capture
            $('#cameraGuide').html('<i class="fas fa-camera"></i> Capturing...');
            $('#cameraStatus').html('<i class="fas fa-camera"></i> Capturing...');
            
            // Small delay for camera to adjust
            await new Promise(r => setTimeout(r, 500));
            
            // Capture photo
            const photo = capturePhoto();
            
            // Stop camera
            stopCamera();
            
            // Show preview
            document.getElementById('preview').src = photo;
            $('#previewSection').addClass('show');
            $('#cameraSection').removeClass('show');
            
            // Save attendance
            await saveAttendance(type, photo);
            
        } catch (error) {
            console.error('Camera error:', error);
            
            if (error.name === 'NotAllowedError') {
                showMessage('Camera access denied. Please allow camera access.', 'error');
            } else if (error.name === 'NotFoundError') {
                showMessage('No camera found on this device.', 'error');
            } else {
                showMessage('Cannot access camera. Please check permissions.', 'error');
            }
            
            stopCamera();
            isProcessing = false;
            $('#cancelBtn').hide();
            
            // Re-enable buttons
            if (currentMember) {
                checkAttendanceStatus(currentMember.member_id);
            }
        }
    }
    
    function capturePhoto() {
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        
        const ctx = canvas.getContext('2d');
        
        // Flip horizontally for mirror effect
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        
        // Reset transform
        ctx.setTransform(1, 0, 0, 1, 0, 0);
        
        return canvas.toDataURL('image/jpeg', 0.9);
    }
    
    function stopCamera() {
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => {
                track.stop();
            });
            cameraStream = null;
        }
        $('#cameraSection').removeClass('show');
        $('#cancelBtn').hide();
        $('#countdown').removeClass('show');
    }
    
    function saveAttendance(type, photo) {
        showLoading('Saving attendance...');
        
        $.ajax({
            url: type === 'in' ? 'time_in.php' : 'time_out.php',
            method: 'POST',
            data: {
                member_id: currentMember.member_id,
                photo: photo
            },
            dataType: 'json',
            timeout: 30000,
            success: function(response) {
                hideLoading();
                
                if (response.status === 'success') {
                    showMessage(response.message, 'success');
                    
                    // Reset after 2 seconds
                    setTimeout(() => {
                        $('#memberId').val('').focus();
                        $('#previewSection').removeClass('show');
                        hideMemberCard();
                        disableButtons();
                        currentMember = null;
                    }, 2000);
                } else {
                    showMessage(response.message, 'error');
                    isProcessing = false;
                    
                    // Re-enable buttons
                    if (currentMember) {
                        checkAttendanceStatus(currentMember.member_id);
                    }
                }
            },
            error: function(xhr, status, error) {
                hideLoading();
                showMessage('Server error: ' + error, 'error');
                console.error('Save error:', error);
                console.error('Response:', xhr.responseText);
                isProcessing = false;
                
                if (currentMember) {
                    checkAttendanceStatus(currentMember.member_id);
                }
            }
        });
    }
    
    function cancelAttendance() {
        stopCamera();
        $('#previewSection').removeClass('show');
        isProcessing = false;
        
        if (currentMember) {
            checkAttendanceStatus(currentMember.member_id);
        }
        
        showMessage('Attendance cancelled', 'info');
    }
    
    function showLoading(message) {
        $('#loadingMessage').text(message);
        $('#loading').addClass('show');
    }
    
    function hideLoading() {
        $('#loading').removeClass('show');
    }
    
    function showMessage(message, type = 'info') {
        let icon = 'info-circle';
        let bgClass = 'alert-info';
        
        if (type === 'success') {
            icon = 'check-circle';
            bgClass = 'alert-success';
        } else if (type === 'error') {
            icon = 'exclamation-circle';
            bgClass = 'alert-danger';
        } else if (type === 'warning') {
            icon = 'exclamation-triangle';
            bgClass = 'alert-warning';
        }
        
        $('#messageArea').html(`
            <div class="alert ${bgClass}">
                <i class="fas fa-${icon} me-2"></i>${message}
            </div>
        `);
        
        setTimeout(() => {
            $('#messageArea').fadeOut(function() {
                $(this).html('').show();
            });
        }, 5000);
    }
    
    // Stop camera when leaving page
    window.addEventListener('beforeunload', function() {
        stopCamera();
    });
    
    // Enable buttons by default for testing
    $(document).ready(function() {
        // For testing, you can enable buttons
        // Remove this in production
        if (<?php echo $member_info ? 'true' : 'false'; ?>) {
            $('#timeInBtn, #timeOutBtn').prop('disabled', false);
        }
    });
    </script>
</body>
</html>