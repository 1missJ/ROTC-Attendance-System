<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['member_id'])) {
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $member_id = mysqli_real_escape_string($conn, $_POST['member_id']);
    
    // Check if member exists and is active
    $result = $conn->query("SELECT * FROM members WHERE member_id = '$member_id' AND status = 'active'");
    
    if ($result && $result->num_rows > 0) {
        $member = $result->fetch_assoc();
        
        // Check if attendance is enabled
        $settings = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'attendance_enabled'");
        $attendance_enabled = '0';
        if ($settings && $settings->num_rows > 0) {
            $attendance_enabled = $settings->fetch_assoc()['setting_value'];
        }
        
        if ($attendance_enabled == '1') {
            echo json_encode([
                'status' => 'success',
                'member' => [
                    'member_id' => $member['member_id'],
                    'full_name' => $member['full_name'],
                    'course' => $member['course'],
                    'year_level' => $member['year_level']
                ],
                'can_time_in' => true,
                'can_time_out' => true
            ]);
        } else {
            echo json_encode([
                'status' => 'error', 
                'message' => 'Attendance system is currently disabled'
            ]);
        }
    } else {
        echo json_encode([
            'status' => 'error', 
            'message' => 'Invalid Member ID or inactive member'
        ]);
    }
} else {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Invalid request'
    ]);
}
?>