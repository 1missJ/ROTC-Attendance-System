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

// Get filter values from POST
$date_filter = isset($_POST['date']) ? $_POST['date'] : date('Y-m-d');
$member_filter = isset($_POST['member_id']) ? $_POST['member_id'] : '';
$status_filter = isset($_POST['status']) ? $_POST['status'] : '';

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

$result = $conn->query($query);

// Format the date for display
$display_date = date('F d, Y', strtotime($date_filter));

// Start HTML content for Word
$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Attendance Report - ' . $display_date . '</title>
    <style>
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11pt;
            margin: 0.5in;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            font-size: 11pt;
            font-weight: normal;
            margin: 0;
            padding: 0;
        }
        .header h2 {
            font-size: 11pt;
            font-weight: normal;
            margin: 0;
            padding: 0;
        }
        .header p {
            font-size: 11pt;
            margin: 5px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            border: 1px solid #000000;
            padding: 6px;
            text-align: left;
            font-size: 11pt;
            font-family: "Times New Roman", Times, serif;
        }
        th {
            font-weight: bold;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 11pt;
        }
        .summary {
            margin-top: 20px;
            font-size: 11pt;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>ROTC UNIT</h1>
        <h2>Attendance Report</h2>
        <p>Date: ' . $display_date . '</p>
    </div>';

// Table header - tab separated for better Word formatting
$html .= '<table>
    <thead>
        <tr>
            <th>Member ID</th>
            <th>Name</th>
            <th>Course/Year</th>
            <th>Time In</th>
            <th>Time Out</th>
            <th>Duration</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>';

$present_count = 0;
$late_count = 0;
$total_records = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $total_records++;
        
        // Calculate duration
        $duration = '--';
        if ($row['time_out'] && $row['time_in']) {
            $start = strtotime($row['time_in']);
            $end = strtotime($row['time_out']);
            $diff = $end - $start;
            $hours = floor($diff / 3600);
            $minutes = floor(($diff % 3600) / 60);
            $duration = $hours . 'h ' . $minutes . 'm';
        }
        
        // Count status
        if ($row['status'] == 'present') {
            $present_count++;
        } elseif ($row['status'] == 'late') {
            $late_count++;
        }
        
        $html .= '<tr>
            <td>' . htmlspecialchars($row['member_id']) . '</td>
            <td>' . htmlspecialchars($row['full_name']) . '</td>
            <td>' . htmlspecialchars($row['course']) . ' - ' . htmlspecialchars($row['year_level']) . '</td>
            <td>' . date('h:i:s A', strtotime($row['time_in'])) . '</td>
            <td>' . ($row['time_out'] ? date('h:i:s A', strtotime($row['time_out'])) : '--') . '</td>
            <td>' . $duration . '</td>
            <td>' . strtoupper($row['status']) . '</td>
        </tr>';
    }
} else {
    $html .= '<tr>
        <td colspan="7" style="text-align: center;">No attendance records found.</td>
    </tr>';
}

$html .= '</tbody>
</table>';

// Add summary
$html .= '<div class="summary">
    <strong>Summary:</strong><br>
    Total Records: ' . $total_records . '<br>
    Present: ' . $present_count . '<br>
    Late: ' . $late_count . '
</div>';

$html .= '<div class="footer">
    Generated on: ' . date('F d, Y h:i:s A') . ' (Philippine Time)
</div>';

$html .= '</body></html>';

// Set headers for Word download
$filename = 'attendance_report_' . $date_filter . '.doc';
header('Content-Type: application/msword');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Output the HTML content
echo $html;
?>