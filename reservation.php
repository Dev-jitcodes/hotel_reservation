<?php
// reservation.php
// Guest review and booking payment checkout page

session_start();
require_once 'db.php';

// Check if customer is authenticated
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Get params
$room_id = intval($_GET['room_id'] ?? 0);
$city = $_GET['city'] ?? '';
$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';
$guests = intval($_GET['guests'] ?? 2);
$rooms_count = intval($_GET['rooms'] ?? 1);

if ($room_id <= 0 || empty($checkin) || empty($checkout)) {
    header("Location: index.php");
    exit;
}

// Fetch room and branch payment config details
try {
    $sql = "SELECT r.*, b.branch_name, b.address, b.city, b.upi_id, b.qr_code_url, h.name AS hotel_name
            FROM rooms r
            JOIN branches b ON r.branch_id = b.branch_id
            JOIN hotels h ON b.hotel_id = h.hotel_id
            WHERE r.room_id = :room_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':room_id' => $room_id]);
    $room = $stmt->fetch();
    
    if (!$room) {
        header("Location: index.php");
        exit;
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Fetch current user details for prefilling
try {
    $user_stmt = $pdo->prepare("SELECT first_name, last_name, email, phone FROM users WHERE user_id = ?");
    $user_stmt->execute([$_SESSION['user_id']]);
    $current_user = $user_stmt->fetch() ?: [
        'first_name' => $_SESSION['first_name'] ?? '',
        'last_name' => $_SESSION['last_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'phone' => ''
    ];
} catch (Exception $e) {
    $current_user = [
        'first_name' => $_SESSION['first_name'] ?? '',
        'last_name' => $_SESSION['last_name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'phone' => ''
    ];
}

// Calculate stay details
$checkin_time = strtotime($checkin);
$checkout_time = strtotime($checkout);
$nights = round(($checkout_time - $checkin_time) / 86400);

if ($nights <= 0) {
    header("Location: index.php");
    exit;
}

$room_total_price = $room['price_per_night'] * $nights;
$tax_rate = 0.12; // 12% luxury tax
$taxes_fees = round($room_total_price * $tax_rate, 2);
$grand_total = $room_total_price + $taxes_fees;

// Handle Book Now Post Request
$booking_err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    $guest_name = trim($_POST['guest_name'] ?? '');
    $guest_email = trim($_POST['guest_email'] ?? '');
    $guest_phone = trim($_POST['guest_phone'] ?? '');
    $special_requests = trim($_POST['special_requests'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'Card';
    
    if (empty($guest_name) || empty($guest_email) || empty($guest_phone)) {
        $booking_err = "Please fill in all required guest information fields.";
    } else {
        try {
            $payment_status = ($payment_method === 'Card') ? 'Paid' : 'Pending';
            
            $book_stmt = $pdo->prepare("INSERT INTO bookings (user_id, room_id, check_in_date, check_out_date, total_price, booking_status, guest_name, guest_email, guest_phone, special_requests, payment_method, payment_status) VALUES (?, ?, ?, ?, ?, 'Confirmed', ?, ?, ?, ?, ?, ?)");
            $book_stmt->execute([
                $_SESSION['user_id'],
                $room_id,
                $checkin,
                $checkout,
                $grand_total,
                $guest_name,
                $guest_email,
                $guest_phone,
                $special_requests,
                $payment_method,
                $payment_status
            ]);
            
            $booking_id = $pdo->lastInsertId();
            header("Location: booking_confirmation.php?booking_id=" . $booking_id);
            exit;
        } catch (Exception $e) {
            $booking_err = "Booking execution failed: " . $e->getMessage();
        }
    }
}

// Select default branch UPI ID
$upi_id = !empty($room['upi_id']) ? $room['upi_id'] : 'homely@upi';
$qr_code_url = !empty($room['qr_code_url']) ? $room['qr_code_url'] : 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode("upi://pay?pa=" . $upi_id . "&pn=Hotel%20Homely&am=" . $grand_total . "&cu=INR");

$room_images = !empty($room['images_json']) ? json_decode($room['images_json'], true) : getRoomImages($room['room_type']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Finalize Reservation - Hotel Homely</title>
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  
  <!-- Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Main Stylesheet -->
  <link href="style.css" rel="stylesheet">
  <!-- Global settings script -->
  <script src="site_settings.js" defer></script>
  
  <style>
    .header {
      background: rgba(15, 17, 21, 0.75) !important;
      backdrop-filter: blur(12px) !important;
      -webkit-backdrop-filter: blur(12px) !important;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    }
    body {
      background-color: var(--background-color);
      color: var(--default-color);
      font-family: 'Outfit', sans-serif;
    }
    .reservation-container {
      margin-top: 140px;
      margin-bottom: 80px;
    }
    .reservation-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      padding: 35px;
      backdrop-filter: blur(10px);
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4);
    }
    .reservation-input-label {
      font-weight: 600;
      font-size: 0.9rem;
      color: rgba(255, 255, 255, 0.7);
      margin-bottom: 8px;
    }
    .reservation-input {
      background-color: rgba(255, 255, 255, 0.03) !important;
      border: 1px solid rgba(255, 255, 255, 0.1) !important;
      color: #ffffff !important;
      border-radius: 8px;
      padding: 12px 15px;
    }
    .reservation-input:focus {
      border-color: #d1b06b !important;
      box-shadow: 0 0 8px rgba(209, 176, 107, 0.2) !important;
    }
    .payment-tab-btn {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.08);
      color: rgba(255, 255, 255, 0.6);
      padding: 15px;
      border-radius: 10px;
      cursor: pointer;
      text-align: center;
      transition: all 0.3s ease;
      font-weight: 600;
    }
    .payment-tab-btn.active {
      background: rgba(209, 176, 107, 0.1);
      border-color: #d1b06b;
      color: #d1b06b;
    }
    .booking-summary-sidebar {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      padding: 24px;
    }
    .price-breakdown-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 12px;
      font-size: 0.95rem;
      color: rgba(255, 255, 255, 0.7);
    }
    .price-breakdown-total {
      display: flex;
      justify-content: space-between;
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      font-size: 1.3rem;
      font-weight: 700;
      color: #d1b06b;
    }
    .btn-finalize-booking {
      background: linear-gradient(135deg, #d1b06b 0%, #b79553 100%);
      color: #0f1115;
      font-weight: 700;
      border: none;
      padding: 15px;
      border-radius: 8px;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-finalize-booking:hover {
      background: linear-gradient(135deg, #e3c480 0%, #caaa66 100%);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(209, 176, 107, 0.3);
      color: #0f1115;
    }
    .qr-payment-box {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.06);
      border-radius: 12px;
      padding: 20px;
      text-align: center;
    }
  </style>
</head>
<body class="index-page">

  <!-- Navigation Header -->
  <header id="header" class="header">
    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between header-row py-3">
        <div class="header-left">
          <a href="availability.php?city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>" class="d-flex align-items-center text-white text-decoration-none">
            <i class="bi bi-chevron-left me-2"></i>
            <span>Back to Search</span>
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

          <!-- Account info -->
          <div class="dropdown profile-dropdown me-2">
            <a href="#" class="account-link d-flex align-items-center gap-1" id="navAccountDropdown"
              data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle fs-5"></i>
              <span class="d-none d-md-inline"><?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end profile-dropdown-menu" aria-labelledby="navAccountDropdown">
              <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-gear me-2"></i>My Profile</a></li>
              <li><a class="dropdown-item" href="my_bookings.php"><i class="bi bi-calendar-check me-2"></i>My Bookings</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="auth.php?action=logout"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Checkout Container -->
  <main class="container reservation-container">
    
    <?php if ($booking_err): ?>
      <div class="alert alert-danger border-0 rounded-3 shadow text-center py-3 mb-4">
        <i class="bi bi-exclamation-triangle-fill fs-3 me-2 text-danger"></i>
        <span><?php echo htmlspecialchars($booking_err); ?></span>
      </div>
    <?php endif; ?>

    <div class="row g-5">
      
      <!-- Left Column: Guest info and Payment Gateway option -->
      <div class="col-lg-8">
        <div class="reservation-card">
          <h2 class="text-white fw-bold mb-4 border-bottom border-white-10 pb-3">Guest & Payment Information</h2>
          
          <form method="POST" action="" id="reservationForm">
            <!-- Hidden Fields -->
            <input type="hidden" name="payment_method" id="selectedPaymentMethod" value="Card">
            <input type="hidden" name="confirm_booking" value="1">

            <!-- Section 1: Guest Details -->
            <div class="row mb-4">
              <h5 class="text-accent fw-bold mb-3"><i class="bi bi-person-fill me-2"></i>Primary Guest Details</h5>
              
              <div class="col-md-6 mb-3">
                <label for="guest_name" class="form-label reservation-input-label">Full Guest Name</label>
                <input type="text" class="form-control reservation-input" id="guest_name" name="guest_name" 
                       value="<?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?>" required>
              </div>
              <div class="col-md-6 mb-3">
                <label for="guest_email" class="form-label reservation-input-label">Email Address</label>
                <input type="email" class="form-control reservation-input" id="guest_email" name="guest_email" 
                       value="<?php echo htmlspecialchars($current_user['email']); ?>" required>
              </div>
              <div class="col-md-12 mb-3">
                <label for="guest_phone" class="form-label reservation-input-label">Contact Phone Number</label>
                <input type="text" class="form-control reservation-input" id="guest_phone" name="guest_phone" 
                       value="<?php echo htmlspecialchars($current_user['phone']); ?>" placeholder="e.g. +91 98765 43210" required>
              </div>
              <div class="col-md-12 mb-3">
                <label for="special_requests" class="form-label reservation-input-label">Special Requests (Optional)</label>
                <textarea class="form-control reservation-input" id="special_requests" name="special_requests" rows="3" 
                          placeholder="e.g. High floor, extra pillows, early check-in preference..."></textarea>
              </div>
            </div>

            <!-- Section 2: Online Booking & Advance Payment -->
            <div class="row mb-4">
              <h5 class="text-accent fw-bold mb-3"><i class="bi bi-credit-card-fill me-2"></i>Advance Payment Method</h5>
              
              <div class="col-6 mb-4">
                <div class="payment-tab-btn active" id="tabCard" onclick="selectPayment('Card')">
                  <i class="bi bi-credit-card fs-4 d-block mb-1"></i>
                  <span>Debit / Credit Card</span>
                </div>
              </div>
              <div class="col-6 mb-4">
                <div class="payment-tab-btn" id="tabQR" onclick="selectPayment('QR Code')">
                  <i class="bi bi-qr-code-scan fs-4 d-block mb-1"></i>
                  <span>Scan to Pay UPI (QR)</span>
                </div>
              </div>

              <!-- Card Payment fields -->
              <div class="col-12" id="cardPaymentFields">
                <div class="row">
                  <div class="col-md-12 mb-3">
                    <label for="card_name" class="form-label reservation-input-label">Cardholder Name</label>
                    <input type="text" class="form-control reservation-input" id="card_name" placeholder="John Doe">
                  </div>
                  <div class="col-md-12 mb-3">
                    <label for="card_num" class="form-label reservation-input-label">Card Number</label>
                    <div class="input-group">
                      <span class="input-group-text bg-white-5 text-white border-white-10"><i class="bi bi-credit-card"></i></span>
                      <input type="text" class="form-control reservation-input" id="card_num" placeholder="0000 0000 0000 0000">
                    </div>
                  </div>
                  <div class="col-md-6 mb-3">
                    <label for="card_exp" class="form-label reservation-input-label">Expiration Date</label>
                    <input type="text" class="form-control reservation-input" id="card_exp" placeholder="MM/YY">
                  </div>
                  <div class="col-md-6 mb-3">
                    <label for="card_cvv" class="form-label reservation-input-label">CVV Code</label>
                    <input type="password" class="form-control reservation-input" id="card_cvv" placeholder="•••" maxlength="3">
                  </div>
                </div>
              </div>

              <!-- QR Code Payment fields -->
              <div class="col-12 d-none" id="qrPaymentFields">
                <div class="qr-payment-box">
                  <h6 class="text-white mb-2">Scan QR code using GooglePay, PhonePe, Paytm, or BHIM</h6>
                  <p class="text-white-50 small mb-3">UPI Merchant ID: <strong class="text-accent"><?php echo htmlspecialchars($upi_id); ?></strong></p>
                  
                  <div class="bg-white p-2 d-inline-block rounded-3 mb-3">
                    <img src="<?php echo htmlspecialchars($qr_code_url); ?>" alt="Scan UPI QR Code" style="width: 200px; height: 200px;">
                  </div>
                  
                  <div class="alert alert-info bg-white-5 border-white-10 text-start small mb-0 py-2">
                    <i class="bi bi-info-circle-fill me-2 text-info"></i>
                    <span>Your booking invoice status will be created as <strong>Pending Approval</strong> until the transaction hash is verified by the Delhi Diplomatic Enclave branch concierge.</span>
                  </div>
                </div>
              </div>

            </div>

            <!-- T&C Terms verification -->
            <div class="mb-4">
              <div class="form-check text-start">
                <input class="form-check-input" type="checkbox" id="termsCheck" required>
                <label class="form-check-label text-white-50 small" for="termsCheck">
                  By completing this reservation request, I understand and accept the Homely Hotel <a href="#" class="text-accent text-decoration-none">Terms and Booking Conditions</a>.
                </label>
              </div>
            </div>

            <button type="submit" class="btn btn-finalize-booking py-3">
              <i class="bi bi-shield-check me-2"></i>Book & Finalize Reservation
            </button>
          </form>

        </div>
      </div>

      <!-- Right Column: Booking breakdown recaps -->
      <div class="col-lg-4">
        <div class="booking-summary-sidebar">
          <h4 class="text-white fw-bold mb-4 border-bottom border-white-10 pb-3">Booking Summary</h4>
          
          <!-- Image -->
          <div class="rounded-3 overflow-hidden mb-3" style="height: 180px;">
            <img src="<?php echo htmlspecialchars($room_images[0] ?? ''); ?>" alt="<?php echo htmlspecialchars($room['room_type']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
          </div>

          <h5 class="text-white fw-bold mb-1"><?php echo htmlspecialchars($room['room_type']); ?></h5>
          <div class="text-white-50 small mb-3">
            <i class="bi bi-geo-alt-fill text-warning me-1"></i>
            <?php echo htmlspecialchars($room['hotel_name']); ?> • <?php echo htmlspecialchars($room['branch_name']); ?>
          </div>

          <!-- Date fields -->
          <div class="row bg-white-5 border border-white-10 rounded-3 p-3 mb-4 g-2 text-center text-sm-start">
            <div class="col-6 border-end border-white-10">
              <span class="d-block text-white-50 small uppercase">Check-In</span>
              <span class="text-white fw-bold small"><?php echo date('M d, Y', $checkin_time); ?></span>
            </div>
            <div class="col-6">
              <span class="d-block text-white-50 small uppercase">Check-Out</span>
              <span class="text-white fw-bold small"><?php echo date('M d, Y', $checkout_time); ?></span>
            </div>
            <div class="col-12 mt-2 pt-2 border-top border-white-10">
              <span class="text-white-50 small">Total stay length: </span>
              <span class="fw-bold text-accent"><?php echo $nights; ?> <?php echo $nights === 1 ? 'Night' : 'Nights'; ?></span>
            </div>
          </div>

          <!-- Price Recaps -->
          <h5 class="text-white fw-bold mb-3">Pricing Calculation</h5>
          
          <div class="price-breakdown-row">
            <span>Room Base Rate</span>
            <span><span class="room-price-amount" data-base-price="<?php echo $room['price_per_night']; ?>">₹<?php echo number_format($room['price_per_night']); ?></span> / Night</span>
          </div>

          <div class="price-breakdown-row">
            <span>Nights Count x Rate</span>
            <span><span class="total-price-amount" data-base-price="<?php echo $room_total_price; ?>">₹<?php echo number_format($room_total_price); ?></span></span>
          </div>

          <div class="price-breakdown-row">
            <span>Luxury Tax & Fees (12%)</span>
            <span><span class="total-price-amount" data-base-price="<?php echo $taxes_fees; ?>">₹<?php echo number_format($taxes_fees); ?></span></span>
          </div>

          <div class="price-breakdown-total">
            <span>Grand Total</span>
            <span><span class="total-price-amount" data-base-price="<?php echo $grand_total; ?>">₹<?php echo number_format($grand_total); ?></span></span>
          </div>

          <div class="alert alert-success bg-success bg-opacity-10 border border-success border-opacity-20 text-success mt-4 mb-0 py-2 text-center small">
            <i class="bi bi-gift-fill me-1"></i> Best Price Guarantee Applied
          </div>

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

  <!-- Tab Toggle Script -->
  <script>
    function selectPayment(method) {
      document.getElementById('selectedPaymentMethod').value = method;
      
      const tabCard = document.getElementById('tabCard');
      const tabQR = document.getElementById('tabQR');
      const cardFields = document.getElementById('cardPaymentFields');
      const qrFields = document.getElementById('qrPaymentFields');
      
      if (method === 'Card') {
        tabCard.classList.add('active');
        tabQR.classList.remove('active');
        cardFields.classList.remove('d-none');
        qrFields.classList.add('d-none');
        
        // Add card validation attributes
        document.getElementById('card_name').setAttribute('required', 'required');
        document.getElementById('card_num').setAttribute('required', 'required');
        document.getElementById('card_exp').setAttribute('required', 'required');
        document.getElementById('card_cvv').setAttribute('required', 'required');
      } else {
        tabCard.classList.remove('active');
        tabQR.classList.add('active');
        cardFields.classList.add('d-none');
        qrFields.classList.remove('d-none');
        
        // Remove card validation requirements
        document.getElementById('card_name').removeAttribute('required');
        document.getElementById('card_num').removeAttribute('required');
        document.getElementById('card_exp').removeAttribute('required');
        document.getElementById('card_cvv').removeAttribute('required');
      }
    }

    // Set initial card attributes on load
    document.addEventListener('DOMContentLoaded', () => {
      document.getElementById('card_name').setAttribute('required', 'required');
      document.getElementById('card_num').setAttribute('required', 'required');
      document.getElementById('card_exp').setAttribute('required', 'required');
      document.getElementById('card_cvv').setAttribute('required', 'required');
    });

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
