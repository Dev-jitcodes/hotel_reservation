<?php
// booking_confirmation.php
// Display booking receipt and details

session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$booking_id = intval($_GET['booking_id'] ?? 0);

if ($booking_id <= 0) {
    header("Location: index.php");
    exit;
}

try {
    // Fetch booking details
    $sql = "SELECT b.*, r.room_number, r.room_type, r.price_per_night, br.branch_name, br.city, br.address, h.name AS hotel_name
            FROM bookings b
            JOIN rooms r ON b.room_id = r.room_id
            JOIN branches br ON r.branch_id = br.branch_id
            JOIN hotels h ON br.hotel_id = h.hotel_id
            WHERE b.booking_id = :booking_id AND b.user_id = :user_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':booking_id' => $booking_id,
        ':user_id' => $_SESSION['user_id']
    ]);
    
    $booking = $stmt->fetch();
    
    if (!$booking) {
        $error_msg = "Booking not found or you are not authorized to view it.";
    } else {
        $checkin_time = strtotime($booking['check_in_date']);
        $checkout_time = strtotime($booking['check_out_date']);
        $nights = round(($checkout_time - $checkin_time) / 86400);
    }
} catch (Exception $e) {
    $error_msg = "Error fetching booking details: " . $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Booking Confirmed - Hotel Homely</title>
  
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
    .confirmation-container {
      margin-top: 150px;
      margin-bottom: 80px;
    }
    .receipt-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      padding: 40px;
      backdrop-filter: blur(10px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
    }
    .success-icon {
      font-size: 4rem;
      color: #10b981;
      margin-bottom: 20px;
    }
    .receipt-divider {
      border-top: 1px dashed rgba(255, 255, 255, 0.1);
      margin: 25px 0;
    }
    .detail-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 12px;
    }
    .detail-label {
      color: rgba(255, 255, 255, 0.5);
    }
    .detail-value {
      font-weight: 600;
      color: #ffffff;
    }
    .total-price-box {
      background: rgba(209, 176, 107, 0.05);
      border: 1px solid rgba(209, 176, 107, 0.2);
      border-radius: 8px;
      padding: 15px;
      text-align: center;
      margin-top: 20px;
    }
    .total-price-val {
      font-size: 1.8rem;
      font-weight: 700;
      color: #d1b06b;
    }
    .action-btn-group {
      display: flex;
      gap: 15px;
      margin-top: 30px;
    }
    .btn-dashboard {
      background: linear-gradient(135deg, #d1b06b 0%, #b79553 100%);
      color: #0f1115;
      font-weight: 700;
      border: none;
      padding: 12px 25px;
      border-radius: 8px;
      flex: 1;
      text-align: center;
      text-decoration: none;
      transition: all 0.3s ease;
    }
    .btn-dashboard:hover {
      background: linear-gradient(135deg, #e3c480 0%, #caaa66 100%);
      color: #0f1115;
      transform: translateY(-2px);
    }
    .btn-home-outline {
      background: transparent;
      border: 1px solid rgba(255, 255, 255, 0.15);
      color: #ffffff;
      font-weight: 700;
      padding: 12px 25px;
      border-radius: 8px;
      flex: 1;
      text-align: center;
      text-decoration: none;
      transition: all 0.3s ease;
    }
    .btn-home-outline:hover {
      background: rgba(255, 255, 255, 0.05);
      border-color: #d1b06b;
      color: #d1b06b;
    }
  </style>
</head>
<body>

  <!-- Navigation -->
  <header id="header" class="header">
    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between header-row py-3">
        <div class="header-left">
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

          <span class="text-white-50 small d-none d-lg-inline">Logged in as: <?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
        </div>
      </div>
    </div>
  </header>

  <!-- Confirmation Receipt Body -->
  <main class="container confirmation-container">
    <div class="row justify-content-center">
      <div class="col-lg-7 col-md-10">
        
        <?php if (isset($error_msg)): ?>
          <div class="alert alert-danger border-0 rounded-3 shadow text-center py-4">
            <i class="bi bi-x-circle-fill fs-2 d-block mb-2"></i>
            <h4>Authorization Error</h4>
            <p class="mb-3"><?php echo htmlspecialchars($error_msg); ?></p>
            <a href="index.php" class="btn btn-outline-light px-4">Back to Safety</a>
          </div>
        <?php else: ?>
          <div class="receipt-card text-start">
            <div class="text-center">
              <i class="bi bi-check-circle-fill success-icon"></i>
              <h2 class="text-white fw-bold">Reservation Confirmed!</h2>
              <p class="text-white-50">Thank you for booking with Hotel Homely. Your room is reserved.</p>
            </div>
            
            <div class="receipt-divider"></div>
            
            <h4 class="text-white mb-3">Reservation Details</h4>
            
            <div class="detail-row">
              <span class="detail-label">Booking reference ID</span>
              <span class="detail-value text-accent">#HM-<?php echo str_pad($booking['booking_id'], 5, '0', STR_PAD_LEFT); ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Hotel Brand</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['hotel_name']); ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Branch & Address</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['branch_name']); ?></span>
            </div>
            <div class="detail-row mb-0">
              <span class="detail-label"></span>
              <span class="small text-white-50"><?php echo htmlspecialchars($booking['address']); ?>, <?php echo htmlspecialchars($booking['city']); ?></span>
            </div>
            
            <div class="receipt-divider"></div>
            
            <div class="detail-row">
              <span class="detail-label">Room Type & Number</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['room_type']); ?> (Room <?php echo htmlspecialchars($booking['room_number']); ?>)</span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Check-In Date</span>
              <span class="detail-value"><?php echo date('l, F j, Y', strtotime($booking['check_in_date'])); ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Check-Out Date</span>
              <span class="detail-value"><?php echo date('l, F j, Y', strtotime($booking['check_out_date'])); ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Total Duration</span>
              <span class="detail-value"><?php echo $nights; ?> <?php echo $nights == 1 ? 'Night' : 'Nights'; ?></span>
            </div>
            
            <div class="receipt-divider"></div>
            
            <h4 class="text-white mb-3">Guest & Payment Info</h4>
            
            <div class="detail-row">
              <span class="detail-label">Guest Name</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['guest_name'] ?? ($_SESSION['first_name'] . ' ' . $_SESSION['last_name'])); ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Contact Email</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['guest_email'] ?? $_SESSION['email']); ?></span>
            </div>
            <div class="detail-row">
              <span class="detail-label">Contact Phone</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['guest_phone'] ?? ''); ?></span>
            </div>
            <?php if (!empty($booking['special_requests'])): ?>
            <div class="detail-row">
              <span class="detail-label">Special Requests</span>
              <span class="detail-value text-white-50 text-wrap"><?php echo htmlspecialchars($booking['special_requests']); ?></span>
            </div>
            <?php endif; ?>
            <div class="detail-row">
              <span class="detail-label">Payment Option</span>
              <span class="detail-value"><?php echo htmlspecialchars($booking['payment_method'] ?? 'Card'); ?></span>
            </div>
            <div class="detail-row align-items-center">
              <span class="detail-label">Payment Status</span>
              <span class="badge <?php echo ($booking['payment_status'] === 'Paid') ? 'bg-success text-white' : 'bg-warning text-dark'; ?>"><?php echo htmlspecialchars($booking['payment_status'] ?? 'Pending'); ?></span>
            </div>
            
            <div class="total-price-box">
              <div class="small text-white-50 text-uppercase mb-1">Total Stay Amount</div>
              <div class="total-price-val total-price-amount" data-base-price="<?php echo $booking['total_price']; ?>">₹<?php echo number_format($booking['total_price'], 2); ?></div>
              <div class="small text-accent mt-1"><?php echo ($booking['payment_status'] === 'Paid') ? 'Paid & Confirmed via Digital Invoice' : 'Awaiting Branch Approval (UPI QR Scan)'; ?></div>
            </div>
            
            <div class="action-btn-group">
              <a href="my_bookings.php" class="btn-dashboard">View My Bookings</a>
              <a href="index.php" class="btn-home-outline">Return to Home</a>
            </div>
          </div>
        <?php endif; ?>
        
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
