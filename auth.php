<?php
// auth.php
// User Authentication Endpoint

session_start();
header('Content-Type: application/json');
require_once 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($name) || empty($email) || empty($phone) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please fill in all required fields (including mobile number).']);
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email address format.']);
            exit;
        }

        // Split Full Name into First Name and Last Name
        $name_parts = explode(' ', $name, 2);
        $first_name = $name_parts[0];
        $last_name = $name_parts[1] ?? '';

        try {
            // Check if email or phone already exists
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? OR (phone = ? AND phone IS NOT NULL AND phone != '')");
            $stmt->execute([$email, $phone]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'This email or mobile number is already registered.']);
                exit;
            }

            // Insert new user
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, role_type, password, phone) VALUES (?, ?, ?, 'user', ?, ?)");
            $stmt->execute([$first_name, $last_name, $email, $hashed_password, $phone]);

            $new_user_id = $pdo->lastInsertId();

            // Destroy existing session (e.g. from admin portal) before setting user session
            $_SESSION = [];
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            session_start();
            $_SESSION['user_id'] = $new_user_id;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['email'] = $email;
            $_SESSION['phone'] = $phone;
            $_SESSION['role'] = 'customer';

            echo json_encode(['success' => true, 'message' => 'Account created successfully! Welcome to Hotel Homely.']);
            exit;

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }

    } elseif ($action === 'login') {
        $login_id = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($login_id) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Please enter email/mobile and password.']);
            exit;
        }

        try {
            // Verify in users table
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ?");
            $stmt->execute([$login_id, $login_id]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Destroy existing session (e.g. from admin portal) before setting user session
                $_SESSION = [];
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_destroy();
                }
                session_start();
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['phone'] = $user['phone'];
                $_SESSION['role'] = 'customer';

                echo json_encode(['success' => true, 'message' => 'Welcome back! Successfully logged in.']);
                exit;
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid email/mobile or password.']);
                exit;
            }

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    }
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header("Location: index.php");
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request.']);
exit;
?>
