<?php
// Set timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

session_start();
require_once 'config/database.php';

if (isset($_SESSION['admin_logged_in'])) {
    header('Location: admin/dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db = new Database();
    $conn = $db->getConnection();
    
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];
    
    $result = $conn->query("SELECT * FROM users WHERE username = '$username'");
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if ($password === 'admin123') {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_name'] = $user['full_name'];
            header('Location: admin/dashboard.php');
            exit();
        } else {
            $error = 'Invalid password';
        }
    } else {
        $error = 'Invalid username';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ROTC Attendance System - Admin Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.75), rgba(0, 0, 0, 0.75)), 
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
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" opacity="0.08"><path fill="none" d="M10,10 L90,10 L90,90 L10,90 Z" stroke="white" stroke-width="2"/><path d="M20,20 L80,20 M20,30 L80,30 M20,40 L80,40 M20,50 L80,50 M20,60 L80,60 M20,70 L80,70 M20,80 L80,80" stroke="white" stroke-width="1"/><circle cx="50" cy="50" r="30" stroke="white" stroke-width="2" fill="none"/><circle cx="50" cy="50" r="20" stroke="white" stroke-width="1.5" fill="none"/><circle cx="50" cy="50" r="10" stroke="white" stroke-width="1" fill="none"/></svg>');
            background-repeat: repeat;
            pointer-events: none;
        }
        
        .login-card {
            background: rgba(30, 40, 25, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px 35px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5), 0 0 0 2px rgba(101, 67, 33, 0.3), 0 0 0 5px rgba(60, 40, 20, 0.2);
            max-width: 420px;
            width: 100%;
            border: 1px solid rgba(139, 90, 43, 0.5);
            position: relative;
            z-index: 1;
        }
        
        .rotc-logo {
            text-align: center;
            margin-bottom: 25px;
        }
        
        .rotc-logo i {
            font-size: 3.5rem;
            color: #c4a747;
            text-shadow: 0 0 15px rgba(196, 167, 71, 0.5);
        }
        
        .rotc-logo span {
            display: block;
            font-size: 0.7rem;
            color: #6a7a50;
            letter-spacing: 3px;
            margin-top: 8px;
        }
        
        h2 {
            color: #d4c9a6;
            font-weight: 700;
            margin-bottom: 5px;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-size: 1.6rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .subtitle {
            color: #b8a87c;
            text-align: center;
            margin-bottom: 30px;
            font-size: 0.85rem;
            letter-spacing: 1px;
            text-transform: uppercase;
        }
        
        .form-label {
            color: #d4c9a6;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }
        
        .form-control {
            background: #2a3a20;
            border: 2px solid #4a6a30;
            color: #d4c9a6;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            background: #1a2a10;
            border-color: #c4a747;
            box-shadow: 0 0 0 3px rgba(196, 167, 71, 0.2);
            color: #d4c9a6;
            outline: none;
        }
        
        .form-control::placeholder {
            color: #6a7a50;
        }
        
        .text-muted {
            color: #8a9a70 !important;
            font-size: 0.75rem;
            margin-top: 5px;
            display: block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #2d5a27 0%, #1a4a14 100%);
            border: 1px solid #4a8a30;
            color: #d4c9a6;
            padding: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            border-radius: 10px;
            font-size: 0.9rem;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #3d6a37 0%, #2a5a24 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            border-color: #c4a747;
        }
        
        .btn-link {
            color: #c4a747;
            text-decoration: none;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s;
        }
        
        .btn-link:hover {
            color: #d4c9a6;
            text-decoration: none;
            letter-spacing: 2px;
        }
        
        hr {
            border-color: #4a6a30;
            margin: 25px 0;
        }
        
        .alert-danger {
            background: rgba(139, 69, 19, 0.9);
            color: #d4c9a6;
            border-left: 4px solid #ff6347;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
        
        .input-group-icon {
            position: relative;
        }
        
        .input-group-icon i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6a7a50;
            z-index: 10;
        }
        
        .input-group-icon .form-control {
            padding-left: 45px;
        }
        
        .admin-badge {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .badge-admin {
            background: linear-gradient(135deg, #2d5a27 0%, #1a4a14 100%);
            color: #c4a747;
            padding: 6px 20px;
            border-radius: 30px;
            font-size: 0.7rem;
            display: inline-block;
            border: 1px solid #4a8a30;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
        
        .badge-admin i {
            margin-right: 6px;
        }
        
        .footer-note {
            text-align: center;
            margin-top: 20px;
            font-size: 0.7rem;
            color: #6a7a50;
        }
        
        .footer-note i {
            color: #c4a747;
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="rotc-logo">
            <i class="fas fa-shield-alt"></i>
            <span>RESERVE OFFICERS' TRAINING CORPS</span>
        </div>
        
        <div class="admin-badge">
            <span class="badge-admin">
                <i class="fas fa-lock"></i> ADMIN ACCESS
            </span>
        </div>
        
        <h2>COMMAND CENTER</h2>
        <p class="subtitle">Authorized Personnel Only</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label for="username" class="form-label">
                    <i class="fas fa-user me-2"></i> Username
                </label>
                <div class="input-group-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" required autocomplete="off">
                </div>
            </div>
            
            <div class="mb-3">
                <label for="password" class="form-label">
                    <i class="fas fa-key me-2"></i> Password
                </label>
                <div class="input-group-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                </div>
                <small class="text-muted">
                    <i class="fas fa-info-circle me-1"></i> Default credentials: admin / admin123
                </small>
            </div>
            
            <button type="submit" class="btn-primary">
                <i class="fas fa-sign-in-alt me-2"></i> Login to Dashboard
            </button>
        </form>
        
        <hr>
        
        <div class="text-center">
            <a href="attendance/" class="btn-link">
                <i class="fas fa-fingerprint me-2"></i> CADET ATTENDANCE PORTAL
            </a>
        </div>
        
        <div class="footer-note">
            <i class="fas fa-shield-alt"></i> P.H. Army ROTC | Philippine Time (UTC+8)
        </div>
    </div>
</body>
</html>