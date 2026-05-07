<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['status'])) {
    $db = new Database();
    $conn = $db->getConnection();
    
    $status = (int)$_POST['status'];
    
    // Check if settings table has the entry
    $check = $conn->query("SELECT * FROM settings WHERE setting_key = 'attendance_enabled'");
    
    if ($check->num_rows > 0) {
        $conn->query("UPDATE settings SET setting_value = '$status' WHERE setting_key = 'attendance_enabled'");
    } else {
        $conn->query("INSERT INTO settings (setting_key, setting_value) VALUES ('attendance_enabled', '$status')");
    }
    
    echo json_encode(['success' => true, 'status' => $status]);
} else {
    echo json_encode(['error' => 'Invalid request']);
}
?>