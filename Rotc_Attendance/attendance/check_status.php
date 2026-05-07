<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['member_id'])) {
    
    $db = new Database();
    $conn = $db->getConnection();
    
    $member_id = mysqli_real_escape_string($conn, $_POST['member_id']);
    $today = date('Y-m-d');
    
    $result = $conn->query("SELECT * FROM attendance WHERE member_id = '$member_id' AND DATE(date) = '$today'");
    
    $response = [
        'status' => 'success',
        'has_attendance' => false,
        'has_time_in' => false,
        'has_time_out' => false
    ];
    
    if ($result && $result->num_rows > 0) {
        $attendance = $result->fetch_assoc();
        $response['has_attendance'] = true;
        $response['has_time_in'] = !empty($attendance['time_in']);
        $response['has_time_out'] = !empty($attendance['time_out']);
        
        // Debug info - remove in production
        $response['debug'] = [
            'time_in' => $attendance['time_in'],
            'time_out' => $attendance['time_out'],
            'record_id' => $attendance['id']
        ];
    }
    
    echo json_encode($response);
    
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid request'
    ]);
}
?>