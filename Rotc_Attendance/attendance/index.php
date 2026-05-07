<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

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
    <title>ROTC Attendance System - Cadet Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1507413245164-6160d8298b31?q=80&w=2070&auto=format&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', 'Arial', sans-serif;
            padding: 15px;
            position: relative;
        }
        
        /* Army pattern overlay */
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.1"><path fill="none" d="M10,10 L90,10 L90,90 L10,90 Z" stroke="white" stroke-width="2"/><path d="M20,20 L80,20 M20,30 L80,30 M20,40 L80,40 M20,50 L80,50 M20,60 L80,60 M20,70 L80,70 M20,80 L80,80" stroke="white" stroke-width="1"/><circle cx="50" cy="50" r="30" stroke="white" stroke-width="2" fill="none"/><circle cx="50" cy="50" r="20" stroke="white" stroke-width="1.5" fill="none"/><circle cx="50" cy="50" r="10" stroke="white" stroke-width="1" fill="none"/></svg>');
            background-repeat: repeat;
            pointer-events: none;
        }
        
        .container {
            width: 100%;
            max-width: 850px;
            position: relative;
            z-index: 1;
        }
        
        .card {
            background: rgba(30, 40, 25, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 35px 30px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5), 0 0 0 2px rgba(101, 67, 33, 0.3), 0 0 0 5px rgba(60, 40, 20, 0.2);
            width: 100%;
            border: 1px solid rgba(139, 90, 43, 0.5);
        }
        
        h2 {
            color: #d4c9a6;
            font-weight: 700;
            margin-bottom: 5px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 1.8rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .subtitle {
            color: #b8a87c;
            text-align: center;
            margin-bottom: 25px;
            font-size: 0.9rem;
            letter-spacing: 1px;
        }
        
        .member-card {
            background: linear-gradient(135deg, #2a3a20 0%, #1a2a10 100%);
            border-left: 5px solid #c4a747;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: none;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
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
            font-size: 1.5rem;
            font-weight: 700;
            color: #d4c9a6;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        
        .member-details {
            color: #a8b898;
            font-size: 0.95rem;
        }
        
        .member-id {
            color: #c4a747;
            font-weight: 600;
            font-size: 0.9rem;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #4a6a30;
        }
        
        .input-group {
            display: flex;
            margin-bottom: 20px;
        }
        
        .input-group input {
            flex: 1;
            border: 2px solid #4a6a30;
            border-right: none;
            padding: 15px;
            font-size: 1.1rem;
            border-radius: 12px 0 0 12px;
            outline: none;
            background: #2a3a20;
            color: #d4c9a6;
            font-weight: 500;
        }
        
        .input-group input:focus {
            border-color: #c4a747;
            background: #1a2a10;
        }
        
        .input-group input::placeholder {
            color: #6a7a50;
        }
        
        .input-group button {
            border: 2px solid #4a6a30;
            border-left: none;
            background: #2a3a20;
            padding: 0 20px;
            border-radius: 0 12px 12px 0;
            color: #c4a747;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .input-group button:hover {
            background: #3a4a30;
            color: #d4c9a6;
        }
        
        .btn-group {
            display: flex;
            gap: 15px;
            margin: 25px 0 15px;
        }
        
        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .btn-success {
            background: linear-gradient(135deg, #2d5a27 0%, #1a4a14 100%);
            color: #d4c9a6;
            border: 1px solid #4a8a30;
        }
        
        .btn-success:hover:not(:disabled) {
            background: linear-gradient(135deg, #3d6a37 0%, #2a5a24 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #8b4513 0%, #6b3510 100%);
            color: #d4c9a6;
            border: 1px solid #a86530;
        }
        
        .btn-danger:hover:not(:disabled) {
            background: linear-gradient(135deg, #9b5523 0%, #7b4513 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        
        .btn-secondary {
            background: #4a5a40;
            color: #d4c9a6;
            border: 1px solid #6a7a50;
        }
        
        .btn-secondary:hover {
            background: #5a6a50;
            transform: translateY(-2px);
        }
        
        /* CAMERA SECTION */
        .camera-section {
            display: none;
            margin: 20px 0;
        }
        
        .camera-section.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        
        .camera-container {
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            background: #000;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
            width: 100%;
            aspect-ratio: 4/3;
            border: 2px solid #c4a747;
        }
        
        #video {
            width: 100%;
            height: 100%;
            display: block;
            transform: scaleX(-1);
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
            width: 300px;
            height: 300px;
            border: 3px solid #c4a747;
            border-radius: 50%;
            box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.6), 0 0 20px rgba(196, 167, 71, 0.5);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% {
                border-color: #c4a747;
                box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.6), 0 0 20px rgba(196, 167, 71, 0.5);
            }
            50% {
                border-color: #d4c9a6;
                box-shadow: 0 0 0 999px rgba(0, 0, 0, 0.6), 0 0 40px rgba(196, 167, 71, 0.8);
            }
        }
        
        .camera-guide {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            color: #d4c9a6;
            font-weight: 600;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
            z-index: 20;
            background: rgba(0,0,0,0.8);
            padding: 10px 20px;
            border-radius: 50px;
            backdrop-filter: blur(5px);
            white-space: nowrap;
            font-size: 0.9rem;
            border: 1px solid #c4a747;
        }
        
        .camera-guide i {
            margin-right: 8px;
            color: #c4a747;
        }
        
        .camera-status {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(0,0,0,0.8);
            color: #c4a747;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 0.8rem;
            z-index: 20;
            backdrop-filter: blur(5px);
            border: 1px solid #4a6a30;
        }
        
        .countdown {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 6rem;
            font-weight: 800;
            color: #c4a747;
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
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #c4a747;
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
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
            border: 4px solid #4a6a30;
            border-top: 4px solid #c4a747;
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
            background: rgba(45, 90, 39, 0.9);
            color: #d4c9a6;
            border-left: 4px solid #c4a747;
        }
        
        .alert-danger {
            background: rgba(139, 69, 19, 0.9);
            color: #d4c9a6;
            border-left: 4px solid #ff6347;
        }
        
        .alert-warning {
            background: rgba(100, 80, 30, 0.9);
            color: #d4c9a6;
            border-left: 4px solid #ffc107;
        }
        
        .alert-info {
            background: rgba(30, 50, 70, 0.9);
            color: #d4c9a6;
            border-left: 4px solid #17a2b8;
        }
        
        .quick-tips {
            background: rgba(0, 0, 0, 0.5);
            border-radius: 12px;
            padding: 15px;
            font-size: 0.85rem;
            color: #a8b898;
            margin-top: 20px;
            border: 1px solid #4a6a30;
        }
        
        .quick-tips i {
            color: #c4a747;
            margin-right: 8px;
        }
        
        .quick-tips strong {
            color: #d4c9a6;
        }
        
        .status-badge {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .badge-active {
            background: linear-gradient(135deg, #2d5a27 0%, #1a4a14 100%);
            color: #c4a747;
            padding: 8px 25px;
            border-radius: 30px;
            font-size: 0.85rem;
            display: inline-block;
            border: 1px solid #4a8a30;
            font-weight: 600;
            letter-spacing: 1px;
        }
        
        .badge-active i {
            margin-right: 8px;
            animation: blink 2s infinite;
        }
        
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        /* ROTC Logo style */
        .rotc-logo {
            text-align: center;
            margin-bottom: 15px;
        }
        
        .rotc-logo i {
            font-size: 3rem;
            color: #c4a747;
            text-shadow: 0 0 10px rgba(196, 167, 71, 0.5);
        }
        
        .rotc-logo span {
            display: block;
            font-size: 0.7rem;
            color: #6a7a50;
            letter-spacing: 3px;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="rotc-logo">
                <i class="fas fa-shield-alt"></i>
                <span>RESERVE OFFICERS' TRAINING CORPS</span>
            </div>
            
            <div class="status-badge">
                <span class="badge-active">
                    <i class="fas fa-circle"></i> ATTENDANCE SYSTEM ACTIVE
                </span>
            </div>
            
            <h2>CADET ATTENDANCE</h2>
            <p class="subtitle">Present your ID for verification</p>
            
            <!-- Member Info Card -->
            <div class="member-card" id="memberCard">
                <div class="member-name" id="displayName">-</div>
                <div class="member-details" id="displayDetails">-</div>
                <div class="member-id" id="displayID">ID: -</div>
            </div>
            
            <!-- ID Input -->
            <div class="input-group">
                <input type="text" id="memberId" class="form-control" placeholder="Enter ROTC ID Number" value="<?php echo $member_info ? $member_info['member_id'] : ''; ?>" autocomplete="off">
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
                        <i class="fas fa-circle-notch fa-spin"></i> INITIALIZING...
                    </div>
                    
                    <div class="camera-guide" id="cameraGuide">
                        <i class="fas fa-smile"></i> FACE THE CAMERA
                    </div>
                    
                    <div class="countdown" id="countdown">3</div>
                </div>
            </div>
            
            <!-- Preview Section -->
            <div class="preview-section" id="previewSection">
                <img id="preview" class="preview-image" src="" alt="Preview">
                <p class="text-success mt-2"><i class="fas fa-check-circle"></i> PHOTO CAPTURED</p>
            </div>
            
            <!-- Loading -->
            <div class="loading" id="loading">
                <div class="spinner"></div>
                <p id="loadingMessage">PROCESSING...</p>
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
                <i class="fas fa-times"></i> CANCEL
            </button>
            
            <!-- Quick Tips -->
            <div class="quick-tips">
                <p class="mb-2"><i class="fas fa-lightbulb"></i> <strong>CADET GUIDELINES:</strong></p>
                <p class="mb-1"><i class="fas fa-circle"></i> Enter your ROTC ID number</p>
                <p class="mb-1"><i class="fas fa-circle"></i> Position your face within the circle</p>
                <p class="mb-1"><i class="fas fa-circle"></i> Remain still for 3 seconds</p>
                <p class="mb-0"><i class="fas fa-circle"></i> Maintain proper military bearing</p>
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
    
    <?php if ($member_info): ?>
    $(document).ready(function() {
        checkMember('<?php echo $member_info['member_id']; ?>');
    });
    <?php endif; ?>
    
    $('#memberId').on('keypress', function(e) {
        if (e.which == 13) {
            e.preventDefault();
            let id = $(this).val().trim();
            if (id.length >= 8) {
                checkMember(id);
            } else {
                showMessage('Please enter a valid ROTC ID', 'warning');
            }
        }
    });
    
    $('#memberId').on('input', function() {
        let id = $(this).val().trim();
        if (id.length >= 8) {
            checkMember(id);
        }
    });
    
    $('#clearBtn').click(function() {
        $('#memberId').val('').focus();
        hideMemberCard();
        disableButtons();
    });
    
    function checkMember(id) {
        showLoading('Verifying credentials...');
        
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
                    showMessage('Cadet verified! Select TIME IN or TIME OUT', 'success');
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
                            showMessage('Attendance completed for today.', 'info');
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
            showMessage('Please enter your ROTC ID first', 'warning');
            return;
        }
        
        attendanceType = type;
        isProcessing = true;
        
        $('#timeInBtn, #timeOutBtn').prop('disabled', true);
        $('#cancelBtn').show();
        $('#cameraSection').addClass('show');
        $('#cameraStatus').html('<i class="fas fa-circle-notch fa-spin"></i> STARTING CAMERA...');
        $('#cameraGuide').html('<i class="fas fa-smile"></i> FACE THE CAMERA');
        
        try {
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
            
            await new Promise((resolve) => {
                video.onloadedmetadata = () => {
                    video.play();
                    resolve();
                };
            });
            
            $('#cameraStatus').html('<i class="fas fa-check-circle"></i> CAMERA READY');
            $('#cameraGuide').html('<i class="fas fa-hourglass-half"></i> GET READY...');
            
            await new Promise(r => setTimeout(r, 1000));
            
            for (let i = 3; i > 0; i--) {
                $('#countdown').text(i).addClass('show');
                $('#cameraGuide').html(`<i class="fas fa-clock"></i> CAPTURING IN ${i}...`);
                await new Promise(r => setTimeout(r, 1000));
                $('#countdown').removeClass('show');
            }
            
            $('#cameraGuide').html('<i class="fas fa-camera"></i> CAPTURING...');
            $('#cameraStatus').html('<i class="fas fa-camera"></i> CAPTURING IMAGE...');
            
            await new Promise(r => setTimeout(r, 500));
            
            const photo = capturePhoto();
            stopCamera();
            
            document.getElementById('preview').src = photo;
            $('#previewSection').addClass('show');
            $('#cameraSection').removeClass('show');
            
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
        
        ctx.translate(canvas.width, 0);
        ctx.scale(-1, 1);
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        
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
        showLoading('Saving attendance record...');
        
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
                    
                    if (currentMember) {
                        checkAttendanceStatus(currentMember.member_id);
                    }
                }
            },
            error: function(xhr, status, error) {
                hideLoading();
                showMessage('Server error: ' + error, 'error');
                console.error('Save error:', error);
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
    
    window.addEventListener('beforeunload', function() {
        stopCamera();
    });
    
    $(document).ready(function() {
        if (<?php echo $member_info ? 'true' : 'false'; ?>) {
            $('#timeInBtn, #timeOutBtn').prop('disabled', false);
        }
    });
    </script>
</body>
</html>