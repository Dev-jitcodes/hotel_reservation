<?php
// profile.php
// User Profile Page with AJAX updates
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
require_once 'db.php';

$user_id = $_SESSION['user_id'];

// Handle Profile Update AJAX Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    header('Content-Type: application/json');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';

    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email address format.']);
        exit;
    }

    try {
        // Check if email already in use
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'This email address is already in use by another account.']);
            exit;
        }

        // Check if phone already in use
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE phone = ? AND user_id != ?");
        $stmt->execute([$phone, $user_id]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'This mobile number is already in use by another account.']);
            exit;
        }

        $password_update_sql = "";
        $params = [$first_name, $last_name, $email, $phone];

        if (!empty($new_password)) {
            if (empty($current_password)) {
                echo json_encode(['success' => false, 'message' => 'Please enter your current password to set a new password.']);
                exit;
            }

            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $hashed_password = $stmt->fetchColumn();

            if (!password_verify($current_password, $hashed_password)) {
                echo json_encode(['success' => false, 'message' => 'Incorrect current password.']);
                exit;
            }

            $new_hashed_password = password_hash($new_password, PASSWORD_BCRYPT);
            $password_update_sql = ", password = ?";
            $params[] = $new_hashed_password;
        }

        $params[] = $user_id;

        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, phone = ? $password_update_sql WHERE user_id = ?");
        $stmt->execute($params);

        // Update active session
        $_SESSION['first_name'] = $first_name;
        $_SESSION['last_name'] = $last_name;
        $_SESSION['email'] = $email;
        $_SESSION['phone'] = $phone;

        echo json_encode(['success' => true, 'message' => 'Profile details updated successfully!']);
        exit;

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Load fresh details
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    if (!$user) {
        header("Location: auth.php?action=logout");
        exit;
    }
} catch (Exception $e) {
    die("Database error occurred while loading profile: " . $e->getMessage());
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Profile - Hotel Homely</title>
  
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Main Stylesheet -->
  <link href="style.css" rel="stylesheet">
  <!-- Global settings script -->
  <script src="site_settings.js" defer></script>
  
  <style>
    body {
      background-color: var(--background-color);
      color: var(--default-color);
    }
    .dashboard-container {
      margin-top: 130px;
      margin-bottom: 80px;
      min-height: 70vh;
    }
    .dashboard-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      padding: 30px;
      backdrop-filter: blur(10px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
    }
    .profile-form-container {
      background: rgba(255, 255, 255, 0.01);
      border: 1px solid rgba(255, 255, 255, 0.03);
      border-radius: 16px;
      padding: 40px;
      backdrop-filter: blur(10px);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
    }
    .form-group-custom {
      margin-bottom: 25px;
    }
    .form-label-custom {
      font-weight: 500;
      color: var(--accent-color);
      margin-bottom: 8px;
      font-size: 0.95rem;
      letter-spacing: 0.5px;
    }
    .profile-input {
      background-color: rgba(18, 20, 22, 0.6) !important;
      border: 1px solid rgba(255, 255, 255, 0.08) !important;
      color: #fff !important;
      padding: 12px 15px !important;
      border-radius: 6px !important;
      transition: all 0.3s ease;
    }
    .profile-input:focus {
      border-color: var(--accent-color) !important;
      box-shadow: 0 0 0 0.25rem rgba(197, 157, 95, 0.15) !important;
      background-color: rgba(18, 20, 22, 0.85) !important;
    }
    .profile-input.password-input {
      padding-right: 45px !important;
    }
    .password-toggle-container {
      position: relative;
      width: 100%;
    }
    .password-toggle-container .toggle-password {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: #888;
      font-size: 16px;
      cursor: pointer;
      transition: color 0.3s ease;
      z-index: 10;
    }
    .password-toggle-container .toggle-password:hover {
      color: var(--accent-color);
    }
    .btn-update-profile {
      background-color: var(--accent-color);
      color: #121416;
      font-weight: 600;
      letter-spacing: 0.5px;
      padding: 12px 30px;
      border: 1px solid var(--accent-color);
      border-radius: 6px;
      transition: all 0.3s ease;
    }
    .btn-update-profile:hover {
      background-color: transparent;
      color: var(--accent-color);
      border-color: var(--accent-color);
    }
    .section-divider {
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      margin: 30px 0;
    }
  </style>
</head>
<body>

  <!-- Navigation -->
  <header id="header" class="header">
    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between header-row py-3">
        <div class="header-left">
          <a href="index.php" class="d-flex align-items-center text-white text-decoration-none">
            <i class="bi bi-chevron-left me-2"></i>
            <span>Back to Home</span>
          </a>
        </div>
        <div class="header-middle">
          <a href="index.php" class="logo d-flex align-items-center text-decoration-none">
            <h1 class="sitename m-0">Hotel <span>Homely</span></h1>
          </a>
        </div>
        <div class="header-right d-flex align-items-center gap-2 gap-md-3">
          <!-- Theme Toggle -->
          <button class="btn text-warning p-1 fs-5 me-1 border-0" id="theme-toggle-btn" onclick="toggleTheme(); return false;" aria-label="Toggle Theme">
            <i class="bi bi-sun-fill" id="theme-icon"></i>
          </button>
          
          <span class="text-white-50 small d-none d-lg-inline">Welcome, <?php echo htmlspecialchars($user['first_name']); ?>!</span>
        </div>
      </div>
    </div>
  </header>

  <!-- Profile Container -->
  <main class="container dashboard-container">
    <div class="row">
      <!-- Left Column: Sidebar -->
      <div class="col-lg-3 mb-4">
        <div class="dashboard-card text-center">
          <i class="bi bi-person-circle text-white-50" style="font-size: 4rem;"></i>
          <h4 class="mt-3 text-white fw-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h4>
          <p class="text-white-50 small mb-4"><?php echo htmlspecialchars($user['email']); ?></p>
          <hr class="border-secondary">
          <ul class="nav flex-column text-start gap-2 pt-2">
            <li class="nav-item">
              <a class="nav-link text-white-50 p-0" href="my_bookings.php">
                <i class="bi bi-calendar-check me-2"></i> My Stays
              </a>
            </li>
            <li class="nav-item mt-3">
              <a class="nav-link active text-accent p-0" href="profile.php">
                <i class="bi bi-person-gear me-2"></i> My Profile
              </a>
            </li>
            <li class="nav-item mt-3">
              <a class="nav-link text-white-50 p-0" href="auth.php?action=logout">
                <i class="bi bi-box-arrow-right me-2"></i> Logout
              </a>
            </li>
          </ul>
        </div>
      </div>

      <!-- Right Column: Profile Form -->
      <div class="col-lg-9">
        <div class="profile-form-container">
          <h3 class="text-white fw-bold mb-4">Account Profile Details</h3>
          
          <!-- Alerts Area -->
          <div id="alert-container"></div>
          
          <form id="profile-form">
            <div class="row">
              <div class="col-md-6 form-group-custom">
                <label for="first_name" class="form-label form-label-custom">First Name</label>
                <input type="text" class="form-control profile-input" id="first_name" name="first_name" 
                  value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
              </div>
              <div class="col-md-6 form-group-custom">
                <label for="last_name" class="form-label form-label-custom">Last Name</label>
                <input type="text" class="form-control profile-input" id="last_name" name="last_name" 
                  value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
              </div>
            </div>

            <div class="row">
              <div class="col-md-6 form-group-custom">
                <label for="email" class="form-label form-label-custom">Email Address</label>
                <input type="email" class="form-control profile-input" id="email" name="email" 
                  value="<?php echo htmlspecialchars($user['email']); ?>" required>
              </div>
              <div class="col-md-6 form-group-custom">
                <label for="phone" class="form-label form-label-custom">Mobile Number</label>
                <input type="tel" class="form-control profile-input" id="phone" name="phone" 
                  value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Enter mobile number" required>
              </div>
            </div>

            <div class="section-divider"></div>

            <h4 class="text-white fw-bold mb-3">Change Password <span class="text-white-50 fs-6 fw-normal">(Optional)</span></h4>
            <p class="text-white-50 small mb-4">Leave the fields blank if you do not wish to update your password.</p>

            <div class="row">
              <div class="col-md-6 form-group-custom">
                <label for="current_password" class="form-label form-label-custom">Current Password</label>
                <div class="password-toggle-container">
                  <input type="password" class="form-control profile-input password-input" id="current_password" name="current_password" 
                    placeholder="Enter current password">
                  <i class="bi bi-eye toggle-password"></i>
                </div>
              </div>
              <div class="col-md-6 form-group-custom">
                <label for="new_password" class="form-label form-label-custom">New Password</label>
                <div class="password-toggle-container">
                  <input type="password" class="form-control profile-input password-input" id="new_password" name="new_password" 
                    placeholder="Enter new password">
                  <i class="bi bi-eye toggle-password"></i>
                </div>
              </div>
            </div>

            <div class="text-end mt-4">
              <button type="submit" class="btn btn-update-profile">Save Changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer id="footer" class="footer border-top border-white-10">
    <div class="copyright py-4 text-center">
      <div class="container">
        <p class="m-0">© Copyright <strong><span>Hotel Homely</span></strong>. All Rights Reserved</p>
      </div>
    </div>
  </footer>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"></script>

  <script>
    // Theme Toggle Function
    function toggleTheme() {
      const body = document.body;
      const themeIcon = document.getElementById('theme-icon');
      if (body.classList.contains('light-theme')) {
        body.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
        if (themeIcon) {
          themeIcon.className = 'bi bi-sun-fill';
        }
      } else {
        body.classList.add('light-theme');
        localStorage.setItem('theme', 'light');
        if (themeIcon) {
          themeIcon.className = 'bi bi-moon-fill';
        }
      }
    }

    // Apply stored theme on load
    document.addEventListener('DOMContentLoaded', () => {
      const savedTheme = localStorage.getItem('theme');
      const body = document.body;
      const themeIcon = document.getElementById('theme-icon');
      if (savedTheme === 'light') {
        body.classList.add('light-theme');
        if (themeIcon) {
          themeIcon.className = 'bi bi-moon-fill';
        }
      } else {
        body.classList.remove('light-theme');
        if (themeIcon) {
          themeIcon.className = 'bi bi-sun-fill';
        }
      }
    });

    // Sticky Header Scroll Effect
    window.addEventListener('scroll', function () {
      const header = document.querySelector('.header');
      if (window.scrollY > 20) {
        header.classList.add('scrolled');
      } else {
        header.classList.remove('scrolled');
      }
    });

    // Password visibility toggle logic
    document.querySelectorAll('.toggle-password').forEach(function(toggle) {
      toggle.addEventListener('click', function() {
        const input = this.parentElement.querySelector('input');
        if (input) {
          if (input.type === 'password') {
            input.type = 'text';
            this.classList.remove('bi-eye');
            this.classList.add('bi-eye-slash');
          } else {
            input.type = 'password';
            this.classList.remove('bi-eye-slash');
            this.classList.add('bi-eye');
          }
        }
      });
    });

    // Handle AJAX profile submission
    const profileForm = document.getElementById('profile-form');
    const alertContainer = document.getElementById('alert-container');

    function showAlert(type, message) {
      alertContainer.innerHTML = `
        <div class="alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show bg-opacity-10 border-opacity-25" role="alert" style="background-color: ${type === 'success' ? 'rgba(25, 135, 84, 0.1)' : 'rgba(220, 53, 69, 0.1)'}; border-color: ${type === 'success' ? 'rgba(25, 135, 84, 0.3)' : 'rgba(220, 53, 69, 0.3)'}; color: ${type === 'success' ? '#198754' : '#dc3545'};">
          <i class="bi ${type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} me-2"></i>
          ${message}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      `;
    }

    if (profileForm) {
      profileForm.addEventListener('submit', function (e) {
        e.preventDefault();
        
        const firstName = document.getElementById('first_name').value;
        const lastName = document.getElementById('last_name').value;
        const email = document.getElementById('email').value;
        const phone = document.getElementById('phone').value;
        const currentPassword = document.getElementById('current_password').value;
        const newPassword = document.getElementById('new_password').value;

        const formData = new FormData();
        formData.append('action', 'update_profile');
        formData.append('first_name', firstName);
        formData.append('last_name', lastName);
        formData.append('email', email);
        formData.append('phone', phone);
        formData.append('current_password', currentPassword);
        formData.append('new_password', newPassword);

        fetch('profile.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            showAlert('success', data.message);
            // Clear password fields
            document.getElementById('current_password').value = '';
            document.getElementById('new_password').value = '';
            
            // Update sidebar user name
            const userNameHeaders = document.querySelectorAll('.dashboard-card h4');
            userNameHeaders.forEach(el => {
              el.textContent = firstName + ' ' + lastName;
            });
            const userNameParas = document.querySelectorAll('.dashboard-card p');
            userNameParas.forEach(el => {
              el.textContent = email;
            });
          } else {
            showAlert('danger', data.message);
          }
        })
        .catch(err => {
          console.error(err);
          showAlert('danger', 'An error occurred while updating your profile.');
        });
      });
    }
  </script>
</body>
</html>
