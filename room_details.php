<?php
// room_details.php
// Dynamic room details page showing specifications, suggested rooms, amenities, and booking support.

session_start();
require_once 'db.php';

// Get params
$room_id = intval($_GET['room_id'] ?? 0);
$city = $_GET['city'] ?? '';
$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';
$guests = intval($_GET['guests'] ?? 2);
$rooms_count = intval($_GET['rooms'] ?? 1);

if ($room_id <= 0) {
    header("Location: index.php");
    exit;
}

// Fetch room details
try {
    $sql = "SELECT r.*, b.branch_name, b.address, b.city, h.name AS hotel_name, h.description AS hotel_desc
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

// Calculate total nights (if dates are provided)
$nights = 0;
$room_total_price = 0;
$date_error = false;

if (!empty($checkin) && !empty($checkout)) {
    $checkin_time = strtotime($checkin);
    $checkout_time = strtotime($checkout);
    $nights = round(($checkout_time - $checkin_time) / 86400);
    if ($nights > 0) {
        $room_total_price = $room['price_per_night'] * $nights;
    } else {
        $date_error = true;
    }
}

// Handle AJAX inquiry price email request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_prices') {
    header('Content-Type: application/json');
    $email = trim($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        exit;
    }
    
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $branch_id = $room['branch_id'];
    $subject = "Price Quote Request for Room " . $room['room_number'] . " (" . $room['room_type'] . ")";
    
    $checkin_str = !empty($checkin) ? $checkin : 'Not selected';
    $checkout_str = !empty($checkout) ? $checkout : 'Not selected';
    $nights_str = ($nights > 0) ? $nights . " nights" : "N/A";
    
    $msg = "Customer Email: " . $email . "\n";
    $msg .= "Room Type: " . $room['room_type'] . " (Room " . $room['room_number'] . ")\n";
    $msg .= "Branch: " . $room['branch_name'] . " (" . $room['city'] . ")\n";
    $msg .= "Base Price: INR " . number_format($room['price_per_night'], 2) . " per night\n";
    $msg .= "Check-In: " . $checkin_str . "\n";
    $msg .= "Check-Out: " . $checkout_str . "\n";
    $msg .= "Duration: " . $nights_str . "\n";
    $msg .= "Calculated Price: INR " . number_format($room_total_price > 0 ? $room_total_price : $room['price_per_night'], 2) . "\n";
    
    try {
        $inq_stmt = $pdo->prepare("INSERT INTO inquiries (user_id, branch_id, subject, message) VALUES (?, ?, ?, ?)");
        $inq_stmt->execute([$user_id, $branch_id, $subject, $msg]);
        echo json_encode(['success' => true, 'message' => 'Prices have been requested! Our receptionist at ' . $room['branch_name'] . ' will email them to you shortly.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Check availability for these dates
$is_available = true;
if ($nights > 0) {
    try {
        $check_sql = "SELECT room_id FROM rooms 
                      WHERE room_id = :room_id AND status = 'Available' AND room_id NOT IN (
                          SELECT room_id FROM bookings 
                          WHERE booking_status IN ('Confirmed', 'Checked_In')
                            AND NOT (check_out_date <= :checkin OR check_in_date >= :checkout)
                      )";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([
            ':room_id' => $room_id,
            ':checkin' => $checkin,
            ':checkout' => $checkout
        ]);
        if (!$check_stmt->fetch()) {
            $is_available = false;
        }
    } catch (Exception $e) {
        $is_available = false;
    }
}

// REDIRECTED TO RESERVATION.PHP FOR CHECKOUT FLOW

// Fetch suggested rooms in the same city/branch (up to 3 other available rooms)
$suggested_rooms = [];
try {
    $sug_sql = "SELECT r.*, b.branch_name, b.city, h.name AS hotel_name 
                FROM rooms r
                JOIN branches b ON r.branch_id = b.branch_id
                JOIN hotels h ON b.hotel_id = h.hotel_id
                WHERE b.city = :city
                  AND r.room_id != :room_id
                  AND r.status = 'Available'";
                  
    if ($nights > 0) {
        $sug_sql .= " AND r.room_id NOT IN (
                          SELECT bk.room_id 
                          FROM bookings bk 
                          WHERE bk.booking_status IN ('Confirmed', 'Checked_In')
                            AND NOT (bk.check_out_date <= :checkin OR bk.check_in_date >= :checkout)
                      )";
    }
    
    $sug_sql .= " LIMIT 3";
    $sug_stmt = $pdo->prepare($sug_sql);
    
    $sug_params = [
        ':city' => $room['city'],
        ':room_id' => $room_id
    ];
    if ($nights > 0) {
        $sug_params[':checkin'] = $checkin;
        $sug_params[':checkout'] = $checkout;
    }
    
    $sug_stmt->execute($sug_params);
    $suggested_rooms = $sug_stmt->fetchAll();
} catch (Exception $e) {
    // Ignore suggestions errors gracefully
}

// Get room details dynamically from database columns (falling back to static helpers if not set)
$images = !empty($room['images_json']) ? json_decode($room['images_json'], true) : getRoomImages($room['room_type']);
$features = [
    'bed' => !empty($room['bed_type']) ? $room['bed_type'] : getRoomFeatures($room['room_type'])['bed'],
    'view' => !empty($room['view_type']) ? $room['view_type'] : getRoomFeatures($room['room_type'])['view'],
    'size' => !empty($room['room_size']) ? $room['room_size'] : getRoomFeatures($room['room_type'])['size'],
    'max_guests' => !empty($room['max_guests']) ? $room['max_guests'] : getRoomFeatures($room['room_type'])['max_guests'],
    'description' => !empty($room['description']) ? $room['description'] : getRoomFeatures($room['room_type'])['description']
];
$amenities = !empty($room['amenities_json']) ? json_decode($room['amenities_json'], true) : getRoomAmenitiesDetails($room['room_type']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($room['room_type']); ?> - Hotel Homely</title>
  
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
    body {
      background-color: var(--background-color);
      color: var(--default-color);
      font-family: 'Outfit', sans-serif;
    }
    
    .room-details-header {
      padding: 100px 0 40px 0;
      background: linear-gradient(135deg, #1b2028 0%, #0d1013 100%);
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .room-detail-carousel {
      border-radius: 16px;
      overflow: hidden;
      border: 1px solid rgba(255, 255, 255, 0.08);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
      height: 480px;
    }
    @media (max-width: 768px) {
      .room-detail-carousel {
        height: 300px;
      }
    }
    .room-detail-carousel .carousel-item {
      height: 480px;
    }
    @media (max-width: 768px) {
      .room-detail-carousel .carousel-item {
        height: 300px;
      }
    }
    .room-detail-carousel img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .spec-badge {
      background: rgba(255, 255, 255, 0.03);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 12px;
      padding: 16px 20px;
      display: flex;
      align-items: center;
      gap: 15px;
      transition: all 0.3s ease;
    }
    .spec-badge:hover {
      border-color: #d1b06b;
      background: rgba(209, 176, 107, 0.03);
    }
    .spec-icon {
      font-size: 1.4rem;
      color: #d1b06b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .spec-title {
      font-size: 0.8rem;
      color: rgba(255, 255, 255, 0.4);
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-right: 8px;
    }
    .spec-value {
      font-size: 0.95rem;
      font-weight: 600;
      color: #ffffff;
    }

    .amenity-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 10px;
      padding: 12px 16px;
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 0.95rem;
    }
    .amenity-card i {
      color: #d1b06b;
      font-size: 1.2rem;
    }
    
    .booking-sidebar-card {
      background: rgba(255, 255, 255, 0.03);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.07);
      border-radius: 16px;
      padding: 24px;
      position: sticky;
      top: 100px;
      box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
    }
    
    .booking-pricing-row {
      display: flex;
      justify-content: space-between;
      margin-bottom: 12px;
      font-size: 0.95rem;
      color: rgba(255, 255, 255, 0.7);
    }
    .booking-pricing-total {
      display: flex;
      justify-content: space-between;
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      font-size: 1.2rem;
      font-weight: 700;
      color: #d1b06b;
    }
    
    .btn-book-sidebar {
      background: linear-gradient(135deg, #d1b06b 0%, #b79553 100%);
      color: #0f1115;
      font-weight: 700;
      border: none;
      padding: 14px;
      border-radius: 8px;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-book-sidebar:hover {
      background: linear-gradient(135deg, #e3c480 0%, #caaa66 100%);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(209, 176, 107, 0.3);
      color: #0f1115;
    }
    
    .suggestion-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 12px;
      overflow: hidden;
      transition: all 0.3s ease;
    }
    .suggestion-card:hover {
      border-color: #d1b06b;
      transform: translateY(-3px);
    }
    .suggestion-img {
      height: 140px;
      overflow: hidden;
    }
    .suggestion-img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .suggestion-body {
      padding: 15px;
    }
    
    .btn-outline-light-custom {
      background: transparent;
      border: 1px solid rgba(255, 255, 255, 0.15);
      color: #ffffff;
      font-weight: 700;
      padding: 12px;
      border-radius: 8px;
      width: 100%;
      transition: all 0.3s ease;
      text-align: center;
      text-decoration: none;
      display: inline-block;
    }
    .btn-outline-light-custom:hover {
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
          <?php if (!empty($city) && !empty($checkin) && !empty($checkout)): ?>
            <a href="availability.php?city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>" class="d-flex align-items-center text-white text-decoration-none">
              <i class="bi bi-chevron-left me-2"></i>
              <span>Back to Results</span>
            </a>
          <?php else: ?>
            <a href="index.php" class="d-flex align-items-center text-white text-decoration-none">
              <i class="bi bi-chevron-left me-2"></i>
              <span>Back to Home</span>
            </a>
          <?php endif; ?>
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

          <!-- Account Dropdown -->
          <div class="dropdown profile-dropdown me-2">
            <a href="#" class="account-link d-flex align-items-center gap-1" id="navAccountDropdown"
              data-bs-toggle="dropdown" aria-expanded="false">
              <i class="bi bi-person-circle fs-5"></i>
              <span class="d-none d-md-inline"><?php echo isset($_SESSION['user_id']) ? htmlspecialchars($_SESSION['first_name']) : 'Account'; ?></span>
            </a>
            <ul class="dropdown-menu dropdown-menu-end profile-dropdown-menu" aria-labelledby="navAccountDropdown">
              <?php if (isset($_SESSION['user_id'])): ?>
                <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person-gear me-2"></i>My Profile</a></li>
                <li><a class="dropdown-item" href="my_bookings.php"><i class="bi bi-calendar-check me-2"></i>My Bookings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="auth.php?action=logout"><i class="bi bi-box-arrow-right me-2"></i>Sign Out</a></li>
              <?php else: ?>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#authModal" data-auth-tab="login"><i class="bi bi-box-arrow-in-right me-2"></i>Sign In</a></li>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#authModal" data-auth-tab="register"><i class="bi bi-person-plus me-2"></i>Register</a></li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Page Header -->
  <section class="room-details-header">
    <div class="container text-center text-md-start">
      <div class="row align-items-end gy-3">
        <div class="col-md-8">
          <span class="badge bg-secondary mb-2">Room <?php echo htmlspecialchars($room['room_number']); ?></span>
          <h1 class="text-white fw-extrabold mb-2"><?php echo htmlspecialchars($room['room_type']); ?></h1>
          <p class="text-white-50 mb-0">
            <i class="bi bi-geo-alt-fill text-warning me-2"></i>
            <?php echo htmlspecialchars($room['hotel_name']); ?> • <?php echo htmlspecialchars($room['branch_name']); ?>
          </p>
          <small class="text-muted d-block mt-1"><?php echo htmlspecialchars($room['address']); ?></small>
        </div>
        <div class="col-md-4 text-center text-md-end">
          <div class="d-inline-block px-4 py-2 rounded bg-white-5 text-start border border-white-10">
            <span class="text-white-50 small d-block uppercase">Price Per Night</span>
            <span class="text-accent fs-3 fw-bold room-price-amount" data-base-price="<?php echo $room['price_per_night']; ?>">₹<?php echo number_format($room['price_per_night']); ?></span>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Main Content -->
  <main class="py-5">
    <div class="container">
      
      <?php if (isset($booking_err)): ?>
        <div class="alert alert-danger border-0 rounded-3 shadow text-center py-4 mb-5">
          <i class="bi bi-exclamation-triangle-fill fs-2 d-block mb-2 text-danger"></i>
          <h4>Booking Failed</h4>
          <p class="mb-0"><?php echo htmlspecialchars($booking_err); ?></p>
        </div>
      <?php endif; ?>

      <div class="row g-5">
        
        <!-- Left Side: Room Gallery and Specs -->
        <div class="col-lg-8">
          
          <!-- Image Carousel -->
          <div id="roomDetailCarousel" class="carousel slide room-detail-carousel mb-5" data-bs-ride="carousel">
            <div class="carousel-indicators">
              <?php foreach ($images as $idx => $img): ?>
                <button type="button" data-bs-target="#roomDetailCarousel" data-bs-slide-to="<?php echo $idx; ?>" class="<?php echo $idx === 0 ? 'active' : ''; ?>" aria-current="<?php echo $idx === 0 ? 'true' : 'false'; ?>"></button>
              <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
              <?php foreach ($images as $idx => $img_url): ?>
                <div class="carousel-item <?php echo $idx === 0 ? 'active' : ''; ?>">
                  <img src="<?php echo htmlspecialchars($img_url); ?>" alt="<?php echo htmlspecialchars($room['room_type']); ?>">
                </div>
              <?php endforeach; ?>
            </div>
            <button class="carousel-control-prev" type="button" data-bs-target="#roomDetailCarousel" data-bs-slide="prev">
              <span class="carousel-control-prev-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Previous</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#roomDetailCarousel" data-bs-slide="next">
              <span class="carousel-control-next-icon" aria-hidden="true"></span>
              <span class="visually-hidden">Next</span>
            </button>
          </div>
          
          <!-- Specifications grid -->
          <h3 class="text-white fw-bold mb-4">Room Specifications</h3>
          <div class="row g-3 mb-5">
            <div class="col-md-6">
              <div class="spec-badge">
                <i class="bi bi-door-closed spec-icon"></i>
                <div>
                  <span class="spec-title">Room size</span>
                  <span class="spec-value"><?php echo htmlspecialchars($features['size']); ?></span>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="spec-badge">
                <i class="bi bi-briefcase spec-icon"></i>
                <div>
                  <span class="spec-title">Bed Configuration</span>
                  <span class="spec-value"><?php echo htmlspecialchars($features['bed']); ?></span>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="spec-badge">
                <i class="bi bi-eye spec-icon"></i>
                <div>
                  <span class="spec-title">Window View</span>
                  <span class="spec-value"><?php echo htmlspecialchars($features['view']); ?></span>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="spec-badge">
                <i class="bi bi-people spec-icon"></i>
                <div>
                  <span class="spec-title">Occupancy</span>
                  <span class="spec-value"><?php echo htmlspecialchars($features['max_guests']); ?></span>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Room Overview -->
          <div class="mb-5">
            <h3 class="text-white fw-bold mb-3">Room Overview</h3>
            <p class="text-white-50 fs-5 lead" style="line-height: 1.7;"><?php echo htmlspecialchars($features['description']); ?></p>
            <p class="text-white-50" style="line-height: 1.6;"><?php echo htmlspecialchars($room['hotel_desc']); ?></p>
          </div>
          
          <!-- Amenities -->
          <div class="mb-5">
            <h3 class="text-white fw-bold mb-4">Premium Amenities Included</h3>
            <div class="row g-3">
              <?php foreach ($amenities as $item): ?>
                <div class="col-md-6">
                  <div class="amenity-card">
                    <i class="bi <?php echo htmlspecialchars($item['icon']); ?>"></i>
                    <span class="text-white-80"><?php echo htmlspecialchars($item['label']); ?></span>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
          
          <!-- Suggestions -->
          <?php if (!empty($suggested_rooms)): ?>
            <div>
              <h3 class="text-white fw-bold mb-4">Suggested Alternative Rooms</h3>
              <div class="row g-4">
                <?php foreach ($suggested_rooms as $sug): ?>
                  <?php 
                    $sug_price = $sug['price_per_night'] * ($nights > 0 ? $nights : 1);
                    $sug_images = !empty($sug['images_json']) ? json_decode($sug['images_json'], true) : getRoomImages($sug['room_type']);
                  ?>
                  <div class="col-md-4">
                    <div class="suggestion-card h-100 d-flex flex-column justify-content-between">
                      <div class="suggestion-img">
                        <img src="<?php echo htmlspecialchars($sug_images[0]); ?>" alt="<?php echo htmlspecialchars($sug['room_type']); ?>">
                      </div>
                      <div class="suggestion-body d-flex flex-column justify-content-between flex-grow-1">
                        <div>
                          <span class="badge bg-secondary mb-2 small" style="font-size: 0.75rem;">Room <?php echo htmlspecialchars($sug['room_number']); ?></span>
                          <h5 class="text-white fw-bold text-truncate" style="font-size: 1rem;" title="<?php echo htmlspecialchars($sug['room_type']); ?>"><?php echo htmlspecialchars($sug['room_type']); ?></h5>
                          <p class="text-white-50 small mb-2"><i class="bi bi-geo-alt-fill text-warning"></i> <?php echo htmlspecialchars($sug['branch_name']); ?></p>
                        </div>
                        <div class="mt-3">
                          <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-accent fw-bold room-price-amount" data-base-price="<?php echo $sug['price_per_night']; ?>">₹<?php echo number_format($sug['price_per_night']); ?>/N</span>
                            <?php if ($nights > 0): ?>
                              <span class="text-white-50 small">Total: <span class="total-price-amount" data-base-price="<?php echo $sug_price; ?>">₹<?php echo number_format($sug_price); ?></span></span>
                            <?php endif; ?>
                          </div>
                          <a href="room_details.php?room_id=<?php echo $sug['room_id']; ?>&city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>" class="btn btn-outline-light-custom btn-sm w-100">
                            View Room Details
                          </a>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
          
        </div>
        
        <!-- Right Side: Booking Panel -->
        <div class="col-lg-4">
          
          <div class="booking-sidebar-card">
            <h4 class="text-white fw-bold border-bottom border-white-10 pb-3 mb-4">Booking Details</h4>
            
            <div class="mb-4">
              <span class="text-white-50 small d-block uppercase mb-1">Destination City</span>
              <div class="text-white fw-bold"><i class="bi bi-geo-alt-fill text-warning me-2"></i><?php echo htmlspecialchars($room['city']); ?></div>
            </div>
            
            <div class="row mb-4">
              <div class="col-6">
                <span class="text-white-50 small d-block uppercase mb-1">Check-in</span>
                <div class="text-white fw-bold"><i class="bi bi-calendar-event me-2 text-accent"></i><?php echo !empty($checkin) ? htmlspecialchars($checkin) : 'Select dates'; ?></div>
              </div>
              <div class="col-6">
                <span class="text-white-50 small d-block uppercase mb-1">Check-out</span>
                <div class="text-white fw-bold"><i class="bi bi-calendar-event me-2 text-accent"></i><?php echo !empty($checkout) ? htmlspecialchars($checkout) : 'Select dates'; ?></div>
              </div>
            </div>
            
            <div class="row mb-4">
              <div class="col-6">
                <span class="text-white-50 small d-block uppercase mb-1">Guests</span>
                <div class="text-white fw-bold"><i class="bi bi-people me-2"></i><?php echo $guests; ?> guests</div>
              </div>
              <div class="col-6">
                <span class="text-white-50 small d-block uppercase mb-1">Stay Duration</span>
                <div class="text-white fw-bold"><i class="bi bi-moon me-2"></i><?php echo $nights; ?> nights</div>
              </div>
            </div>
            
            <div class="border-top border-white-10 pt-4 mb-4">
              <h5 class="text-white fw-bold mb-3">Pricing Details</h5>
              
              <div class="booking-pricing-row">
                <span>Room Rate</span>
                <span><span class="room-price-amount" data-base-price="<?php echo $room['price_per_night']; ?>">₹<?php echo number_format($room['price_per_night']); ?></span> x <?php echo $nights; ?> Nights</span>
              </div>
              <div class="booking-pricing-row">
                <span>Service Fee & Tax</span>
                <span>Included</span>
              </div>
              
              <div class="booking-pricing-total">
                <span>Total stay price</span>
                <span><span class="total-price-amount" data-base-price="<?php echo $room_total_price; ?>">₹<?php echo number_format($room_total_price); ?></span></span>
              </div>
            </div>
            
            <div class="d-grid gap-3">
              <?php if (empty($checkin) || empty($checkout)): ?>
                <a href="index.php" class="btn btn-book-sidebar text-center">
                  Select Booking Dates
                </a>
              <?php elseif ($date_error): ?>
                <div class="alert alert-warning py-2 small text-center mb-0">Invalid dates selected</div>
              <?php elseif (!$is_available): ?>
                <button class="btn btn-secondary w-100 py-3 font-bold mb-0" disabled>Room Not Available</button>
              <?php else: ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                  <!-- Booking Redirect Form -->
                  <form method="GET" action="reservation.php" class="m-0">
                    <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
                    <input type="hidden" name="city" value="<?php echo htmlspecialchars($city); ?>">
                    <input type="hidden" name="checkin" value="<?php echo htmlspecialchars($checkin); ?>">
                    <input type="hidden" name="checkout" value="<?php echo htmlspecialchars($checkout); ?>">
                    <input type="hidden" name="guests" value="<?php echo $guests; ?>">
                    <input type="hidden" name="rooms" value="<?php echo $rooms_count; ?>">
                    <button type="submit" class="btn btn-book-sidebar">Confirm & Book Now</button>
                  </form>
                <?php else: ?>
                  <button class="btn btn-auth-trigger btn-book-sidebar py-3 text-center" data-bs-toggle="modal" data-bs-target="#authModal" data-auth-tab="login">
                    <i class="bi bi-lock-fill me-2"></i>Login to Book Room
                  </button>
                <?php endif; ?>
              <?php endif; ?>
              
              <?php if (!empty($city) && !empty($checkin) && !empty($checkout)): ?>
                <a href="availability.php?city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>" class="btn btn-outline-light-custom">
                  <i class="bi bi-arrow-left me-2"></i>Back to Search Results
                </a>
              <?php else: ?>
                <a href="index.php" class="btn btn-outline-light-custom">
                  <i class="bi bi-arrow-left me-2"></i>Modify Search Params
                </a>
              <?php endif; ?>
            </div>
            
          </div>
          
        </div>
        
      </div>
    </div>
  </main>

  <!-- Footer -->
  <footer id="footer" class="footer border-top border-white-10 mt-5">
    <div class="copyright py-4 text-center">
      <div class="container">
        <p class="m-0">© Copyright <strong><span>Hotel Homely</span></strong>. All Rights Reserved</p>
        <small class="text-white-50">Designed with Bootstrap 5 CSS layout frameworks.</small>
      </div>
    </div>
  </footer>

  <!-- Auth Modal -->
  <div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content auth-modal-content">
        <div class="modal-header border-0 pb-0">
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body pt-0 px-4 px-md-5 pb-5">
          <div class="text-center mb-4">
            <h2 class="sitename-modal fs-3 m-0">Hotel <span>Homely</span></h2>
            <p class="text-muted-custom small">Your gateway to luxury redefined</p>
          </div>

          <!-- Tabs navigation -->
          <ul class="nav nav-tabs custom-auth-tabs mb-4 justify-content-center" id="authTab" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-pane"
                type="button" role="tab" aria-controls="login-pane" aria-selected="true">Sign In</button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-pane"
                type="button" role="tab" aria-controls="register-pane" aria-selected="false">Sign Up</button>
            </li>
          </ul>

          <!-- Tab Content -->
          <div class="tab-content" id="authTabContent">
            <!-- Login Pane -->
            <div class="tab-pane fade show active" id="login-pane" role="tabpanel" aria-labelledby="login-tab">
              <form id="modal-login-form">
                <div class="mb-3 text-start">
                  <label for="login-email" class="form-label modal-label">Email Address</label>
                  <div class="input-group-custom">
                    <i class="bi bi-envelope icon-input"></i>
                    <input type="email" class="form-control modal-input" id="login-email" placeholder="name@example.com"
                      required>
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <div class="d-flex justify-content-between align-items-center">
                    <label for="login-password" class="form-label modal-label">Password</label>
                  </div>
                  <div class="input-group-custom">
                    <i class="bi bi-lock icon-input"></i>
                    <input type="password" class="form-control modal-input" id="login-password"
                      placeholder="Enter password" required>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-3" id="modal-login-submit">Sign In</button>
              </form>
            </div>

            <!-- Register Pane -->
            <div class="tab-pane fade" id="register-pane" role="tabpanel" aria-labelledby="register-tab">
              <form id="modal-register-form">
                <div class="mb-3 text-start">
                  <label for="register-name" class="form-label modal-label">Full Name</label>
                  <div class="input-group-custom">
                    <i class="bi bi-person icon-input"></i>
                    <input type="text" class="form-control modal-input" id="register-name" placeholder="John Doe"
                      required>
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <label for="register-email" class="form-label modal-label">Email Address</label>
                  <div class="input-group-custom">
                    <i class="bi bi-envelope icon-input"></i>
                    <input type="email" class="form-control modal-input" id="register-email"
                      placeholder="name@example.com" required>
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <label for="register-password" class="form-label modal-label">Password</label>
                  <div class="input-group-custom">
                    <i class="bi bi-lock icon-input"></i>
                    <input type="password" class="form-control modal-input" id="register-password"
                      placeholder="Create strong password" required>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-3"
                  id="modal-register-submit">Create Account</button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap 5 Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"></script>

  <!-- Auth Modal Script -->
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

    // Auth Modal handling: switch tab based on which button was clicked
    const authModal = document.getElementById('authModal');
    if (authModal) {
      authModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        if (button) {
          const tabToSelect = button.getAttribute('data-auth-tab');
          if (tabToSelect === 'register') {
            const registerTab = document.getElementById('register-tab');
            if (registerTab) {
              const tab = new bootstrap.Tab(registerTab);
              tab.show();
            }
          } else {
            const loginTab = document.getElementById('login-tab');
            if (loginTab) {
              const tab = new bootstrap.Tab(loginTab);
              tab.show();
            }
          }
        }
      });
    }

    // AJAX Auth form submissions
    const loginForm = document.getElementById('modal-login-form');
    if (loginForm) {
      loginForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const email = document.getElementById('login-email').value;
        const password = document.getElementById('login-password').value;

        const formData = new FormData();
        formData.append('email', email);
        formData.append('password', password);

        fetch('auth.php?action=login', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert(data.message);
            location.reload();
          } else {
            alert(data.message);
          }
        })
        .catch(err => {
          console.error(err);
          alert('An error occurred during login.');
        });
      });
    }

    const registerForm = document.getElementById('modal-register-form');
    if (registerForm) {
      registerForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const name = document.getElementById('register-name').value;
        const email = document.getElementById('register-email').value;
        const password = document.getElementById('register-password').value;

        const formData = new FormData();
        formData.append('name', name);
        formData.append('email', email);
        formData.append('password', password);

        fetch('auth.php?action=register', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert(data.message);
            location.reload();
          } else {
            alert(data.message);
          }
        })
        .catch(err => {
          console.error(err);
          alert('An error occurred during registration.');
        });
      });
    }

    function toggleInquiryBox(show) {
      const floatTab = document.getElementById('inquiryFloatTab');
      const popoutBox = document.getElementById('inquiryPopoutBox');
      
      if (show) {
        popoutBox.classList.remove('d-none');
        floatTab.classList.add('d-none');
      } else {
        popoutBox.classList.add('d-none');
        floatTab.classList.remove('d-none');
      }
    }
    
    // Handler for form submit
    document.addEventListener('DOMContentLoaded', function() {
      const inquiryForm = document.getElementById('priceInquiryForm');
      if (inquiryForm) {
        inquiryForm.addEventListener('submit', function(e) {
          e.preventDefault();
          const email = document.getElementById('inquiryEmail').value;
          const sendBtn = document.getElementById('inquirySendBtn');
          const messageBox = document.getElementById('inquiryMessage');
          
          sendBtn.disabled = true;
          sendBtn.innerText = 'Sending...';
          
          const formData = new FormData();
          formData.append('action', 'send_prices');
          formData.append('email', email);
          
          fetch(window.location.href, {
            method: 'POST',
            body: formData
          })
          .then(res => res.json())
          .then(data => {
            messageBox.classList.remove('d-none');
            if (data.success) {
              messageBox.className = 'mt-3 small text-center text-success';
              messageBox.innerText = data.message;
              setTimeout(() => {
                toggleInquiryBox(false);
                inquiryForm.reset();
                messageBox.classList.add('d-none');
                sendBtn.disabled = false;
                sendBtn.innerText = 'Send me the prices';
              }, 4000);
            } else {
              messageBox.className = 'mt-3 small text-center text-danger';
              messageBox.innerText = data.message;
              sendBtn.disabled = false;
              sendBtn.innerText = 'Send me the prices';
            }
          })
          .catch(err => {
            messageBox.classList.remove('d-none');
            messageBox.className = 'mt-3 small text-center text-danger';
            messageBox.innerText = 'An error occurred. Please try again.';
            sendBtn.disabled = false;
            sendBtn.innerText = 'Send me the prices';
          });
        });
      }
    });
  </script>

  <!-- Price Inquiry Styles -->
  <style>
    .inquiry-float-tab {
      position: fixed;
      right: 0;
      top: 50%;
      transform: translateY(-50%) rotate(-90deg);
      transform-origin: right bottom;
      background: linear-gradient(135deg, #d1b06b 0%, #b79553 100%);
      color: #0f1115;
      font-weight: 700;
      padding: 12px 20px;
      border: none;
      border-radius: 8px 8px 0 0;
      z-index: 1050;
      box-shadow: -2px 0 10px rgba(0,0,0,0.3);
      cursor: pointer;
      font-size: 0.9rem;
      transition: all 0.3s ease;
    }
    .inquiry-float-tab:hover {
      background: linear-gradient(135deg, #e3c480 0%, #caaa66 100%);
      padding-right: 25px;
    }
    .inquiry-popout-box {
      position: fixed;
      right: 20px;
      bottom: 80px;
      width: 320px;
      background: rgba(30, 32, 35, 0.98);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 12px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
      z-index: 1060;
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      padding: 30px 24px 20px 24px;
      animation: slideInRight 0.4s ease;
    }
    @keyframes slideInRight {
      from { transform: translateX(120%); opacity: 0; }
      to { transform: translateX(0); opacity: 1; }
    }
    .inquiry-close-btn {
      position: absolute;
      top: -15px;
      left: -15px;
      background: #1e2023;
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: #fff;
      width: 35px;
      height: 35px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      font-size: 1.2rem;
      transition: all 0.3s ease;
      box-shadow: 0 4px 10px rgba(0,0,0,0.3);
    }
    .inquiry-close-btn:hover {
      background: #c9302c;
      color: #fff;
    }
    .inquiry-popout-content h3 {
      font-size: 1.25rem;
      font-weight: 700;
      color: #fff;
      margin-bottom: 20px;
      line-height: 1.4;
      font-family: 'Playfair Display', serif;
    }
    .inquiry-input {
      background-color: rgba(255, 255, 255, 0.05) !important;
      border: 1px solid rgba(255, 255, 255, 0.15) !important;
      color: #ffffff !important;
      border-radius: 6px;
      padding: 10px 14px;
    }
    .inquiry-input:focus {
      border-color: #d1b06b !important;
      box-shadow: 0 0 8px rgba(209, 176, 107, 0.2) !important;
    }
    .btn-inquiry-send {
      background: linear-gradient(135deg, #d1b06b 0%, #b79553 100%);
      color: #0f1115;
      font-weight: 700;
      border: none;
      padding: 11px 16px;
      border-radius: 6px;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-inquiry-send:hover {
      background: linear-gradient(135deg, #e3c480 0%, #caaa66 100%);
      color: #0f1115;
    }
    .inquiry-footer-note {
      font-size: 0.8rem;
      color: rgba(255, 255, 255, 0.6);
      text-align: center;
      margin-bottom: 0;
    }
  </style>

  <!-- Floating Price Inquiry Drawer Tab -->
  <button class="inquiry-float-tab" id="inquiryFloatTab" onclick="toggleInquiryBox(true)" aria-label="Get Prices Email">
    <i class="bi bi-envelope-fill me-1"></i> Get Price Info
  </button>

  <!-- Price Inquiry Pop-out Box -->
  <div class="inquiry-popout-box d-none" id="inquiryPopoutBox">
    <button class="inquiry-close-btn" onclick="toggleInquiryBox(false)" aria-label="Close">
      <i class="bi bi-x"></i>
    </button>
    <div class="inquiry-popout-content">
      <h3>Get these prices emailed to you!</h3>
      <form id="priceInquiryForm">
        <input type="email" class="form-control inquiry-input" id="inquiryEmail" placeholder="Email" required>
        <button type="submit" class="btn btn-inquiry-send mt-3" id="inquirySendBtn">
          Send me the prices
        </button>
      </form>
      <p class="inquiry-footer-note mt-3">No spam ever, promise!</p>
      <div id="inquiryMessage" class="mt-2 small text-center d-none"></div>
    </div>
  </div>

</body>
</html>
