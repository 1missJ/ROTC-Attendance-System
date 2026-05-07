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
    
    // Check if member exists and is active
    $member_check = $conn->query("SELECT * FROM members WHERE member_id = '$member_id' AND status = 'active'");
    
    if ($member_check->num_rows == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid or inactive Member ID']);
        exit();
    }
    
    $member = $member_check->fetch_assoc();
    
    // Get current Philippine time
    $current_datetime = date('Y-m-d H:i:s');
    $today = date('Y-m-d');
    $current_time = date('H:i:s');
    
    // Check if already timed in today
    $attendance_check = $conn->query("SELECT * FROM attendance WHERE member_id = '$member_id' AND DATE(date) = '$today'");
    
    if ($attendance_check->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'You have already timed in today']);
        exit();
    }
    
    // Get time settings for validation
    $time_settings = [];
    $settings_result = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('time_in_start', 'time_in_end', 'late_threshold')");
    if ($settings_result && $settings_result->num_rows > 0) {
        while ($row = $settings_result->fetch_assoc()) {
            $time_settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    // Set defaults if not found
    $time_in_start = isset($time_settings['time_in_start']) ? $time_settings['time_in_start'] : '07:00:00';
    $time_in_end = isset($time_settings['time_in_end']) ? $time_settings['time_in_end'] : '08:00:00';
    $late_threshold = isset($time_settings['late_threshold']) ? $time_settings['late_threshold'] : '08:00:00';
    
    // Check if within attendance hours (using 24-hour format)
    $is_within_time_window = ($current_time >= $time_in_start && $current_time <= $time_in_end);
    
    if (!$is_within_time_window) {
        echo json_encode([
            'status' => 'error', 
            'message' => 'Attendance can only be taken between ' . date('h:i A', strtotime($time_in_start)) . ' and ' . date('h:i A', strtotime($time_in_end)) . ' (Philippine Time)'
        ]);
        exit();
    }
    
    // Determine status based on late threshold
    $status = ($current_time > $late_threshold) ? 'late' : 'present';
    
    // Create upload directory if not exists
    $upload_dir = '../assets/uploads/attendance_photos/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // Save photo
    $photo_name = null;
    if ($photo_data) {
        // Remove data:image/jpeg;base64, prefix (handle different formats)
        $photo_data = preg_replace('#^data:image/[^;]+;base64,#', '', $photo_data);
        $photo_data = str_replace(' ', '+', $photo_data);
        $photo_data = base64_decode($photo_data);
        
        if ($photo_data === false) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid photo data']);
            exit();
        }
        
        // Generate unique filename
        $photo_name = 'timein_' . $member_id . '_' . date('Ymd_His') . '.jpg';
        $photo_path = $upload_dir . $photo_name;
        
        // Save file
        if (!file_put_contents($photo_path, $photo_data)) {
            echo json_encode(['status' => 'error', 'message' => 'Failed to save photo']);
            exit();
        }
    }
    
    // Save attendance with correct Philippine Time
    $sql = "INSERT INTO attendance (member_id, time_in, time_in_photo, date, status) 
            VALUES ('$member_id', '$current_datetime', '$photo_name', '$today', '$status')";
    
    if ($conn->query($sql)) {
        echo json_encode([
            'status' => 'success',
            'message' => "TIME IN successful! Welcome, " . $member['full_name']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error recording attendance: ' . $conn->error]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
?>