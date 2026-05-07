<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['member_id']) && isset($_POST['photo'])) {
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $member_id = mysqli_real_escape_string($conn, $_POST['member_id']);
    $photo_data = $_POST['photo'];
    
    $today = date('Y-m-d');
    $current_datetime = date('Y-m-d H:i:s');
    
    // Check if there's an active attendance (time_in exists but time_out is NULL)
    $attendance_check = $conn->query("
        SELECT * FROM attendance 
        WHERE member_id = '$member_id' 
        AND DATE(date) = '$today' 
        AND time_out IS NULL
        ORDER BY id DESC 
        LIMIT 1
    ");
    
    error_log("Time Out Check for Member: $member_id, Today: $today");
    error_log("Query result rows: " . $attendance_check->num_rows);
    
    if ($attendance_check->num_rows == 0) {
        // Check if there's any attendance at all for debugging
        $any_attendance = $conn->query("SELECT * FROM attendance WHERE member_id = '$member_id' AND DATE(date) = '$today'");
        error_log("Any attendance today? " . $any_attendance->num_rows);
        
        if ($any_attendance->num_rows > 0) {
            $existing = $any_attendance->fetch_assoc();
            error_log("Existing record - time_in: " . $existing['time_in'] . ", time_out: " . $existing['time_out']);
            echo json_encode([
                'status' => 'error', 
                'message' => 'You have already timed out today. Time in: ' . date('h:i A', strtotime($existing['time_in'])) . ', Time out: ' . ($existing['time_out'] ? date('h:i A', strtotime($existing['time_out'])) : 'Not set')
            ]);
        } else {
            echo json_encode([
                'status' => 'error', 
                'message' => 'No active time in record found for today. Please time in first.'
            ]);
        }
        exit();
    }
    
    $attendance = $attendance_check->fetch_assoc();
    error_log("Found attendance record ID: " . $attendance['id'] . ", Time in: " . $attendance['time_in']);
    
    // Create upload directory if not exists
    $upload_dir = '../assets/uploads/attendance_photos/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Save photo
    $photo_name = null;
    if ($photo_data) {
        // Remove data:image/jpeg;base64, prefix
        $photo_data = preg_replace('#^data:image/[^;]+;base64,#', '', $photo_data);
        $photo_data = str_replace(' ', '+', $photo_data);
        $photo_data = base64_decode($photo_data);
        
        if ($photo_data === false) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid photo data']);
            exit();
        }
        
        // Generate unique filename
        $photo_name = 'timeout_' . $member_id . '_' . date('Ymd_His') . '.jpg';
        $photo_path = $upload_dir . $photo_name;
        
        // Save file
        if (!file_put_contents($photo_path, $photo_data)) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save photo']);
            exit();
        }
        
        error_log("Photo saved: " . $photo_name);
    }
    
    // Calculate total minutes attended
    $time_in_timestamp = strtotime($attendance['time_in']);
    $current_timestamp = strtotime($current_datetime);
    $total_minutes = floor(($current_timestamp - $time_in_timestamp) / 60);
    
    // Update attendance with time out
    $sql = "UPDATE attendance SET 
            time_out = '$current_datetime', 
            time_out_photo = '$photo_name',
            total_minutes = '$total_minutes'
            WHERE id = " . $attendance['id'];
    
    error_log("Update SQL: " . $sql);
    
    if ($conn->query($sql)) {
        // Verify the update
        $verify = $conn->query("SELECT time_out FROM attendance WHERE id = " . $attendance['id']);
        $updated = $verify->fetch_assoc();
        error_log("Updated time_out: " . $updated['time_out']);
        
        // Get member name
        $member = $conn->query("SELECT full_name FROM members WHERE member_id = '$member_id'")->fetch_assoc();
        
        $hours = floor($total_minutes / 60);
        $minutes = $total_minutes % 60;
        $duration_text = '';
        if ($hours > 0) $duration_text .= $hours . ' hour' . ($hours > 1 ? 's' : '');
        if ($minutes > 0) $duration_text .= ($hours > 0 ? ' and ' : '') . $minutes . ' minute' . ($minutes > 1 ? 's' : '');
        
        echo json_encode([
            'status' => 'success',
            'message' => "TIME OUT successful! Goodbye, " . $member['full_name'] . ". Total attendance: $duration_text."
        ]);
    } else {
        error_log("SQL Error: " . $conn->error);
        echo json_encode(['status' => 'error', 'message' => 'Error recording time out: ' . $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request. Missing member_id or photo']);
}
?>