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

if (isset($_GET['id'])) {
    $id = intval($_GET['id']); // Convert to integer for security
    
    // Get photo names first
    $result = $conn->query("SELECT time_in_photo, time_out_photo FROM attendance WHERE id = $id");
    
    if ($result && $result->num_rows > 0) {
        $photos = $result->fetch_assoc();
        
        // Delete photo files if they exist
        if ($photos['time_in_photo'] && !empty($photos['time_in_photo'])) {
            $file = '../assets/uploads/attendance_photos/' . $photos['time_in_photo'];
            if (file_exists($file)) {
                unlink($file);
            }
        }
        
        if ($photos['time_out_photo'] && !empty($photos['time_out_photo'])) {
            $file = '../assets/uploads/attendance_photos/' . $photos['time_out_photo'];
            if (file_exists($file)) {
                unlink($file);
            }
        }
        
        // Delete record
        if ($conn->query("DELETE FROM attendance WHERE id = $id")) {
            $_SESSION['message'] = "Attendance record deleted successfully!";
        } else {
            $_SESSION['error'] = "Error deleting record: " . $conn->error;
        }
    } else {
        $_SESSION['error'] = "Record not found!";
    }
} else {
    $_SESSION['error'] = "Invalid request!";
}

// Redirect back to attendance records page
header('Location: attendance_records.php');
exit();
?>