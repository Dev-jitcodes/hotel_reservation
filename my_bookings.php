<?php
// my_bookings.php
// Customer Reservation Dashboard

session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Handle Booking Cancellation Action
if (isset($_GET['action']) && $_GET['action'] === 'cancel') {
    $cancel_id = intval($_GET['booking_id'] ?? 0);
    if ($cancel_id > 0) {
        try {
            // Verify booking ownership and check if it is cancelable (Confirmed or Pending)
            $check_stmt = $pdo->prepare("SELECT booking_status FROM bookings WHERE booking_id = ? AND user_id = ?");
            $check_stmt->execute([$cancel_id, $user_id]);
            $b_status = $check_stmt->fetchColumn();
            
            if ($b_status) {
                if (in_array($b_status, ['Confirmed', 'Pending'])) {
                    $update_stmt = $pdo->prepare("UPDATE bookings SET booking_status = 'Cancelled' WHERE booking_id = ?");
                    $update_stmt->execute([$cancel_id]);
                    $success_msg = "Booking #HM-" . str_pad($cancel_id, 5, '0', STR_PAD_LEFT) . " has been successfully cancelled.";
                } else {
                    $error_msg = "This booking cannot be cancelled because its status is already: " . htmlspecialchars($b_status);
                }
            } else {
                $error_msg = "Booking not found or access denied.";
            }
        } catch (Exception $e) {
            $error_msg = "Cancellation failed: " . $e->getMessage();
        }
    }
}

$bookings = [];
try {
    // Fetch all bookings for logged-in user
    $sql = "SELECT b.*, r.room_number, r.room_type, br.branch_name, br.city, h.name AS hotel_name
            FROM bookings b
            JOIN rooms r ON b.room_id = r.room_id
            JOIN branches br ON r.branch_id = br.branch_id
            JOIN hotels h ON br.hotel_id = h.hotel_id
            WHERE b.user_id = :user_id
            ORDER BY b.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $user_id]);
    $bookings = $stmt->fetchAll();
} catch (Exception $e) {
    $error_msg = "Failed to load bookings: " . $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Bookings - Hotel Homely</title>
  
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
    .booking-list-item {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.04);
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 15px;
      transition: all 0.3s ease;
    }
    .booking-list-item:hover {
      border-color: #d1b06b;
      background: rgba(255, 255, 255, 0.03);
    }
    .status-badge {
      font-size: 0.8rem;
      padding: 5px 12px;
      border-radius: 20px;
      font-weight: 600;
    }
    .status-confirmed {
      background: rgba(16, 185, 129, 0.1);
      color: #10b981;
      border: 1px solid rgba(16, 185, 129, 0.3);
    }
    .status-pending {
      background: rgba(245, 158, 11, 0.1);
      color: #f59e0b;
      border: 1px solid rgba(245, 158, 11, 0.3);
    }
    .status-cancelled {
      background: rgba(239, 68, 68, 0.1);
      color: #ef4444;
      border: 1px solid rgba(239, 68, 68, 0.3);
    }
    .status-checkedin {
      background: rgba(59, 130, 246, 0.1);
      color: #3b82f6;
      border: 1px solid rgba(59, 130, 246, 0.3);
    }
    .status-checkedout {
      background: rgba(156, 163, 175, 0.1);
      color: #9ca3af;
      border: 1px solid rgba(156, 163, 175, 0.3);
    }
    
    .btn-cancel-booking {
      background: rgba(239, 68, 68, 0.08);
      border: 1px solid rgba(239, 68, 68, 0.2);
      color: #ef4444;
      padding: 6px 15px;
      font-size: 0.85rem;
      font-weight: 600;
      border-radius: 6px;
      text-decoration: none;
      transition: all 0.3s ease;
    }
    .btn-cancel-booking:hover {
      background: #ef4444;
      color: #ffffff;
      border-color: #ef4444;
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

          <!-- Language Selector -->
          <div class="dropdown me-1">
            <a href="#" class="account-link d-flex align-items-center gap-1 text-decoration-none dropdown-toggle" id="navLangDropdown"
              data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-translate text-warning fs-5"></i>
              <span id="selected-lang-label" class="d-none d-md-inline">English</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end profile-dropdown-menu" aria-labelledby="navLangDropdown">
              <li><a class="dropdown-item" href="#" onclick="changeLanguage('en'); return false;"><i class="bi bi-alphabet-uppercase me-2 text-warning"></i>English</a></li>
              <li><a class="dropdown-item" href="#" onclick="changeLanguage('hi'); return false;"><i class="bi bi-translate me-2 text-warning"></i>Hindi (हिन्दी)</a></li>
              <li><a class="dropdown-item" href="#" onclick="changeLanguage('es'); return false;"><i class="bi bi-translate me-2 text-warning"></i>Spanish (Español)</a></li>
              <li><a class="dropdown-item" href="#" onclick="changeLanguage('fr'); return false;"><i class="bi bi-translate me-2 text-warning"></i>French (Français)</a></li>
            </ul>
          </div>

          <!-- Currency Selector -->
          <div class="dropdown me-1">
            <a href="#" class="account-link d-flex align-items-center gap-1 text-decoration-none dropdown-toggle" id="navCurrencyDropdown"
              data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-currency-exchange text-warning fs-5"></i>
              <span id="selected-currency-label" class="d-none d-md-inline">INR (₹)</span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end profile-dropdown-menu" aria-labelledby="navCurrencyDropdown">
              <li><a class="dropdown-item" href="#" onclick="changeCurrency('USD', '$', 0.01205); return false;"><i class="bi bi-currency-dollar me-2 text-warning"></i>USD ($)</a></li>
              <li><a class="dropdown-item" href="#" onclick="changeCurrency('INR', '₹', 1.0); return false;"><i class="bi bi-currency-rupee me-2 text-warning"></i>INR (₹)</a></li>
              <li><a class="dropdown-item" href="#" onclick="changeCurrency('EUR', '€', 0.01111); return false;"><i class="bi bi-currency-euro me-2 text-warning"></i>EUR (€)</a></li>
              <li><a class="dropdown-item" href="#" onclick="changeCurrency('GBP', '£', 0.00952); return false;"><i class="bi bi-currency-pound me-2 text-warning"></i>GBP (£)</a></li>
            </ul>
          </div>

          <span class="text-white-50 small d-none d-lg-inline">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</span>
        </div>
      </div>
    </div>
  </header>

  <!-- Dashboard Container -->
  <main class="container dashboard-container">
    <div class="row">
      <div class="col-lg-3 mb-4">
        <!-- Dashboard Sidebar / Profile Card -->
        <div class="dashboard-card text-center">
          <i class="bi bi-person-circle text-white-50" style="font-size: 4rem;"></i>
          <h4 class="mt-3 text-white fw-bold"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
          <p class="text-white-50 small mb-4"><?php echo htmlspecialchars($_SESSION['email']); ?></p>
          <hr class="border-secondary">
          <ul class="nav flex-column text-start gap-2 pt-2">
            <li class="nav-item">
              <a class="nav-link active text-accent p-0" href="my_bookings.php">
                <i class="bi bi-calendar-check me-2"></i> My Stays
              </a>
            </li>
            <li class="nav-item mt-3">
              <a class="nav-link text-white-50 p-0" href="profile.php">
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
      
      <div class="col-lg-9">
        <div class="dashboard-card">
          <h2 class="text-white fw-bold mb-4">My Stay History</h2>
          
          <?php if (!empty($success_msg)): ?>
            <div class="alert alert-success border-0 text-white bg-success bg-opacity-25 rounded-3 mb-4 alert-dismissible fade show" role="alert">
              <i class="bi bi-check-circle-fill me-2"></i> <?php echo htmlspecialchars($success_msg); ?>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

          <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger border-0 text-white bg-danger bg-opacity-25 rounded-3 mb-4 alert-dismissible fade show" role="alert">
              <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo htmlspecialchars($error_msg); ?>
              <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

          <?php if (empty($bookings)): ?>
            <div class="text-center py-5">
              <i class="bi bi-calendar-x text-muted fs-1 mb-3 d-block"></i>
              <h4 class="text-white fw-bold">No Bookings Yet</h4>
              <p class="text-white-50">You haven't made any hotel reservations yet. Ready to experience luxury?</p>
              <a href="index.php#hotel-hero" class="btn btn-primary-custom mt-3">Search & Book Now</a>
            </div>
          <?php else: ?>
            <div class="booking-list">
              <?php foreach ($bookings as $b): ?>
                <?php 
                  $b_status_class = '';
                  switch ($b['booking_status']) {
                      case 'Confirmed': $b_status_class = 'status-confirmed'; break;
                      case 'Pending': $b_status_class = 'status-pending'; break;
                      case 'Cancelled': $b_status_class = 'status-cancelled'; break;
                      case 'Checked_In': $b_status_class = 'status-checkedin'; break;
                      case 'Checked_Out': $b_status_class = 'status-checkedout'; break;
                  }
                  
                  $formatted_checkin = date('M d, Y', strtotime($b['check_in_date']));
                  $formatted_checkout = date('M d, Y', strtotime($b['check_out_date']));
                ?>
                <div class="booking-list-item">
                  <div class="row align-items-center gy-3">
                    <div class="col-md-5">
                      <div class="d-flex align-items-center gap-2">
                        <span class="status-badge <?php echo $b_status_class; ?>"><?php echo htmlspecialchars($b['booking_status']); ?></span>
                        <span class="text-white-50 small">#HM-<?php echo str_pad($b['booking_id'], 5, '0', STR_PAD_LEFT); ?></span>
                      </div>
                      <h4 class="text-white fw-bold mt-2 mb-1"><?php echo htmlspecialchars($b['room_type']); ?></h4>
                      <div class="text-white-50 small">
                        <i class="bi bi-building me-1"></i> <?php echo htmlspecialchars($b['hotel_name']); ?> • <?php echo htmlspecialchars($b['branch_name']); ?>
                      </div>
                      <div class="text-white-50 small mt-1">
                        <i class="bi bi-door-open me-1"></i> Room Number: <?php echo htmlspecialchars($b['room_number']); ?>
                      </div>
                      <div class="mt-2">
                        <span class="badge <?php echo ($b['payment_status'] === 'Paid') ? 'bg-success text-white' : 'bg-warning text-dark'; ?>" style="font-size: 0.75rem;"><i class="bi bi-wallet2 me-1"></i><?php echo htmlspecialchars($b['payment_method'] ?? 'Card'); ?>: <?php echo htmlspecialchars($b['payment_status'] ?? 'Pending'); ?></span>
                      </div>
                    </div>
                    
                    <div class="col-md-4">
                      <div class="row text-center text-md-start">
                        <div class="col-6 col-md-12 mb-2">
                          <span class="d-block text-white-50 small">Check-In</span>
                          <span class="text-white fw-bold"><?php echo $formatted_checkin; ?></span>
                        </div>
                        <div class="col-6 col-md-12">
                          <span class="d-block text-white-50 small">Check-Out</span>
                          <span class="text-white fw-bold"><?php echo $formatted_checkout; ?></span>
                        </div>
                      </div>
                    </div>
                    
                    <div class="col-md-3 text-center text-md-end">
                      <div class="mb-3">
                        <span class="d-block text-white-50 small">Amount Paid</span>
                        <span class="text-accent fw-bold fs-4 total-price-amount" data-base-price="<?php echo $b['total_price']; ?>">₹<?php echo number_format($b['total_price'], 2); ?></span>
                      </div>
                      <?php if (in_array($b['booking_status'], ['Confirmed', 'Pending'])): ?>
                        <a href="my_bookings.php?action=cancel&booking_id=<?php echo $b['booking_id']; ?>" 
                           onclick="return confirm('Are you sure you want to cancel this reservation?');"
                           class="btn-cancel-booking">Cancel Booking</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>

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
    // Sticky Header scroll effect
    window.addEventListener('scroll', function () {
      const body = document.querySelector('body');
      if (window.scrollY > 20) {
        body.classList.add('scrolled');
      } else {
        body.classList.remove('scrolled');
      }
    });
  </script>
</body>
</html>
