<?php
// admin/login.php
session_start();
require_once '../db.php';

// If logout action is requested
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['staff_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role_type != 'user'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $authenticated = false;
                if ($user['role_type'] === 'branch_admin') {
                    if ($password === $user['password']) {
                        $authenticated = true;
                    }
                } else {
                    if (password_verify($password, $user['password'])) {
                        $authenticated = true;
                    }
                }

                if ($authenticated) {
                    // Destroy any existing session (e.g. customer session) before setting staff session
                    $_SESSION = [];
                    if (session_status() === PHP_SESSION_ACTIVE) {
                        session_destroy();
                    }
                    session_start();

                    $_SESSION['staff_id'] = $user['user_id'];
                    $_SESSION['staff_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    
                    $role_mapping = [
                        'super_admin' => 'Admin',
                        'branch_admin' => 'Branch Admin',
                        'receptionist' => 'Receptionist',
                        'attendant (housekeeping/etc)' => 'Attendant',
                        'other_staff' => 'Other Staff'
                    ];
                    $_SESSION['staff_role'] = $role_mapping[$user['role_type']] ?? 'Other Staff';
                    $_SESSION['staff_branch_id'] = $user['branch_id'];

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = 'Invalid email or password.';
                }
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Secure administrative login for Homely Hotel Portal.">
    <title>Homely Admin - Login</title>
    <!-- Custom fonts -->
    <link href="vendor/fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom styles -->
    <link href="css/sb-admin-2.min.css" rel="stylesheet">
    <link href="css/custom-admin.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%) !important;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Outfit', sans-serif;
        }
        .login-container {
            width: 100%;
            max-width: 450px;
            padding: 15px;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            padding: 40px 30px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        }
        .brand-title {
            color: #ffffff;
            font-weight: 700;
            letter-spacing: 1px;
            text-align: center;
            margin-bottom: 5px;
            font-size: 1.8rem;
        }
        .brand-subtitle {
            color: #94a3b8;
            text-align: center;
            margin-bottom: 30px;
            font-size: 0.95rem;
        }
        .form-group label {
            color: #cbd5e1;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .form-control-user {
            background: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
            border-radius: 8px !important;
            padding: 12px 15px !important;
            height: auto !important;
            font-size: 0.95rem !important;
        }
        .form-control-user:focus {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.3) !important;
        }
        .btn-login {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%) !important;
            border: none !important;
            border-radius: 8px !important;
            padding: 12px !important;
            font-weight: 600 !important;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.4) !important;
            transition: all 0.2s ease !important;
            color: #ffffff !important;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(79, 70, 229, 0.6) !important;
        }
        .alert-danger {
            background: rgba(239, 68, 68, 0.15) !important;
            border: 1px solid rgba(239, 68, 68, 0.2) !important;
            color: #fca5a5 !important;
            border-radius: 8px !important;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="glass-card">
            <h2 class="brand-title">HOMELY</h2>
            <p class="brand-subtitle">Super Admin & Staff Portal</p>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm">
                <div class="form-group mb-4">
                    <label for="email" class="mb-2">Email Address</label>
                    <input type="email" class="form-control form-control-user" id="email" name="email" required placeholder="name@hotelhomely.com" autocomplete="email">
                </div>
                
                <div class="form-group mb-4">
                    <label for="password" class="mb-2">Password</label>
                    <input type="password" class="form-control form-control-user" id="password" name="password" required placeholder="Enter password" autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-login mt-4">
                    Sign In
                </button>
            </form>
        </div>
    </div>
    
    <!-- Core JavaScript -->
    <script src="vendor/jquery/jquery.min.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
