<?php
// availability.php
// Check and show room availability, handle bookings

session_start();
require_once 'db.php';

// Get search params
$city = $_GET['city'] ?? '';
$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';
$guests = intval($_GET['guests'] ?? 2);
$rooms_count = intval($_GET['rooms'] ?? 1);

if (empty($city) || empty($checkin) || empty($checkout)) {
    header("Location: index.php");
    exit;
}

// Calculate total nights
$checkin_time = strtotime($checkin);
$checkout_time = strtotime($checkout);
$nights = round(($checkout_time - $checkin_time) / 86400);

if ($nights <= 0) {
    $error_msg = "Invalid dates: Check-out must be at least 1 day after check-in.";
}

$available_rooms = [];

if (!isset($error_msg)) {
    try {
        // Query live room availability matching the user's requested date range and city
        $sql = "SELECT r.*, b.branch_name, b.address, b.city, h.name AS hotel_name 
                FROM rooms r
                JOIN branches b ON r.branch_id = b.branch_id
                JOIN hotels h ON b.hotel_id = h.hotel_id
                WHERE b.city = :city
                  AND r.status = 'Available'
                  AND r.room_id NOT IN (
                      SELECT bk.room_id 
                      FROM bookings bk 
                      WHERE bk.booking_status IN ('Confirmed', 'Checked_In')
                        AND NOT (bk.check_out_date <= :checkin OR bk.check_in_date >= :checkout)
                  )
                ORDER BY r.price_per_night ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':city' => $city,
            ':checkin' => $checkin,
            ':checkout' => $checkout
        ]);
        $available_rooms = $stmt->fetchAll();
    } catch (Exception $e) {
        $error_msg = "Search failed: " . $e->getMessage();
    }
}

// REDIRECTED TO RESERVATION.PHP FOR CHECKOUT FLOW

// Room type images mapping
function getRoomImage($room_type) {
    $type = strtolower($room_type);
    if (strpos($type, 'penthouse') !== false) {
        return 'https://images.unsplash.com/photo-1582719508461-905c673771fd?q=80&w=600';
    } elseif (strpos($type, 'spa') !== false) {
        return 'https://images.unsplash.com/photo-1591088398332-8a7791972843?q=80&w=600';
    } elseif (strpos($type, 'family') !== false) {
        return 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=600';
    } elseif (strpos($type, 'business') !== false || strpos($type, 'executive') !== false) {
        return 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=600';
    } elseif (strpos($type, 'garden') !== false || strpos($type, 'deluxe') !== false) {
        return 'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=600';
    } elseif (strpos($type, 'superior') !== false) {
        return 'https://images.unsplash.com/photo-1596394516093-501ba68a0ba6?q=80&w=600';
    } elseif (strpos($type, 'junior') !== false) {
        return 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?q=80&w=600';
    } elseif (strpos($type, 'premium') !== false) {
        return 'https://images.unsplash.com/photo-1505691938895-1758d7feb511?q=80&w=600';
    } elseif (strpos($type, 'presidential') !== false) {
        return 'https://images.unsplash.com/photo-1590490359683-658d3d23f972?q=80&w=600';
    }
    return 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=600';
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Available Rooms - Hotel Homely</title>
  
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
    
    .availability-page-header {
      padding: 120px 0 60px 0;
      background: linear-gradient(135deg, #1b2028 0%, #0d1013 100%);
      border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }
    
    .search-summary-card {
      background: rgba(255, 255, 255, 0.03);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.06);
      border-radius: 12px;
      padding: 20px;
      margin-top: -30px;
    }
    
    .summary-item {
      border-right: 1px solid rgba(255, 255, 255, 0.1);
    }
    .summary-item:last-child {
      border-right: none;
    }
    
    .room-result-card {
      background: rgba(255, 255, 255, 0.02);
      border: 1px solid rgba(255, 255, 255, 0.05);
      border-radius: 16px;
      overflow: hidden;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .room-result-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
      border-color: #d1b06b;
    }
    
    .room-img-container {
      position: relative;
      height: 240px;
      overflow: hidden;
    }
    .room-img-container img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.6s ease;
    }
    .room-result-card:hover .room-img-container img {
      transform: scale(1.05);
    }
    
    .room-price-badge {
      position: absolute;
      bottom: 15px;
      right: 15px;
      background: rgba(15, 17, 21, 0.85);
      backdrop-filter: blur(5px);
      color: #d1b06b;
      padding: 8px 14px;
      border-radius: 8px;
      font-weight: 700;
      border: 1px solid rgba(209, 176, 107, 0.3);
      z-index: 10;
    }
    
    .room-title a {
      color: #ffffff;
      text-decoration: none;
      transition: color 0.3s ease;
    }
    .room-title a:hover {
      color: #d1b06b;
    }

    .room-img-container .carousel {
      height: 100%;
    }
    .room-img-container .carousel-inner {
      height: 100%;
    }
    .room-img-container .carousel-item {
      height: 100%;
    }

    .room-img-container .carousel-control-prev,
    .room-img-container .carousel-control-next {
      width: 12%;
      opacity: 0;
      transition: opacity 0.3s ease;
      z-index: 11;
    }
    .room-img-container:hover .carousel-control-prev,
    .room-img-container:hover .carousel-control-next {
      opacity: 0.9;
    }
    .room-img-container .carousel-indicators {
      z-index: 11;
      margin-bottom: 10px;
    }
    .room-img-container .carousel-indicators [data-bs-target] {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      margin: 0 4px;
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
      font-size: 0.95rem;
    }
    .btn-outline-light-custom:hover {
      background: rgba(255, 255, 255, 0.05);
      border-color: #d1b06b;
      color: #d1b06b;
    }
    
    .room-info-body {
      padding: 25px;
    }
    
    .room-title {
      font-size: 1.35rem;
      font-weight: 700;
      color: #ffffff;
      margin-bottom: 8px;
    }
    
    .branch-indicator {
      font-size: 0.85rem;
      color: rgba(255, 255, 255, 0.5);
      margin-bottom: 15px;
    }
    
    .room-amenity-icon {
      font-size: 0.9rem;
      color: rgba(255, 255, 255, 0.7);
      margin-right: 12px;
      margin-bottom: 8px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    
    .room-total-summary {
      background: rgba(209, 176, 107, 0.05);
      border: 1px dashed rgba(209, 176, 107, 0.2);
      border-radius: 8px;
      padding: 12px;
      color: #d1b06b;
      font-size: 0.95rem;
      font-weight: 600;
      margin-bottom: 20px;
    }
    
    .btn-book-room {
      background: linear-gradient(135deg, #d1b06b 0%, #b79553 100%);
      color: #0f1115;
      font-weight: 700;
      border: none;
      padding: 12px;
      border-radius: 8px;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-book-room:hover {
      background: linear-gradient(135deg, #e3c480 0%, #caaa66 100%);
      transform: scale(1.02);
      color: #0f1115;
    }
    
    .btn-auth-trigger {
      background: transparent;
      border: 1px solid rgba(255, 255, 255, 0.15);
      color: #ffffff;
      font-weight: 700;
      padding: 12px;
      border-radius: 8px;
      width: 100%;
      transition: all 0.3s ease;
    }
    .btn-auth-trigger:hover {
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
          <a href="index.php" class="d-flex align-items-center text-white text-decoration-none">
            <i class="bi bi-chevron-left me-2"></i>
            <span data-translate-key="back_home">Back to Home</span>
          </a>
        </div>
        <div class="header-middle">
          <a href="index.php" class="logo d-flex align-items-center text-decoration-none">
            <h1 class="sitename m-0">Hotel <span>Homely</span></h1>
          </a>
        </div>
        <div class="header-right d-flex align-items-center gap-3">
          
          <!-- Theme Toggle -->
          <button class="btn text-warning p-1 fs-5 me-1 border-0" id="theme-toggle-btn" onclick="toggleTheme(); return false;" aria-label="Toggle Theme">
            <i class="bi bi-sun-fill" id="theme-icon"></i>
          </button>

          <!-- Language Selector -->
          <div class="dropdown me-2">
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
          <div class="dropdown me-2">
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
          <div class="dropdown profile-dropdown">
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
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#authModal"
                    data-auth-tab="login">Login</a></li>
                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#authModal"
                    data-auth-tab="register">Register</a></li>
              <?php endif; ?>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </header>

  <!-- Page Header Title -->
  <section class="availability-page-header text-center">
    <div class="container">
      <h1 class="display-5 fw-bold text-white mb-2" data-translate-key="heading_title">Find Your Perfect Sanctuary</h1>
      <p class="text-white-50" data-translate-key="heading_subtitle">Review available boutique collections matching your search criteria below</p>
    </div>
  </section>

  <!-- Summary Card -->
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-10">
        <div class="search-summary-card">
          <div class="row align-items-center text-center py-2">
            <div class="col-md-3 col-6 summary-item mb-3 mb-md-0">
              <span class="d-block text-white-50 small text-uppercase" data-translate-key="dest_city">Destination City</span>
              <span class="d-block fw-bold text-white fs-5"><?php echo htmlspecialchars($city); ?></span>
            </div>
            <div class="col-md-3 col-6 summary-item mb-3 mb-md-0">
              <span class="d-block text-white-50 small text-uppercase" data-translate-key="checkin_date">Check-In Date</span>
              <span class="d-block fw-bold text-white fs-5"><?php echo date('M d, Y', strtotime($checkin)); ?></span>
            </div>
            <div class="col-md-3 col-6 summary-item">
              <span class="d-block text-white-50 small text-uppercase" data-translate-key="checkout_date">Check-Out Date</span>
              <span class="d-block fw-bold text-white fs-5"><?php echo date('M d, Y', strtotime($checkout)); ?></span>
            </div>
            <div class="col-md-3 col-6 summary-item">
              <span class="d-block text-white-50 small text-uppercase" data-translate-key="stay_length">Stay Length</span>
              <span class="d-block fw-bold text-accent fs-5">
                <span class="nights-count-val"><?php echo $nights; ?></span> 
                <span class="nights-label" data-nights-count="<?php echo $nights; ?>"><?php echo $nights == 1 ? 'Night' : 'Nights'; ?></span>
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Search Results list -->
  <main class="py-5">
    <div class="container">
      
      <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger border-0 rounded-3 shadow text-center py-4 my-4">
          <i class="bi bi-exclamation-triangle-fill fs-2 d-block mb-2"></i>
          <h4>Oops! Date Selection Error</h4>
          <p class="mb-3"><?php echo htmlspecialchars($error_msg); ?></p>
          <a href="index.php" class="btn btn-outline-light px-4">Search Again</a>
        </div>
      <?php elseif (isset($booking_err)): ?>
        <div class="alert alert-warning border-0 rounded-3 shadow text-center py-4 my-4">
          <i class="bi bi-info-circle-fill fs-2 d-block mb-2"></i>
          <h4>Booking Interrupted</h4>
          <p class="mb-3"><?php echo htmlspecialchars($booking_err); ?></p>
          <a href="index.php" class="btn btn-outline-light px-4">Back to Search</a>
        </div>
      <?php elseif (empty($available_rooms)): ?>
        <div class="text-center py-5">
          <i class="bi bi-house-x text-muted fs-1 mb-3 d-block"></i>
          <h3 class="text-white fw-bold" data-translate-key="no_rooms_found">No Available Rooms Found</h3>
          <p class="text-white-50 max-width-500 mx-auto">We couldn't find any vacant rooms in <strong><?php echo htmlspecialchars($city); ?></strong> for the dates: <?php echo htmlspecialchars($checkin); ?> to <?php echo htmlspecialchars($checkout); ?>. Try adjusting your dates or choosing another city.</p>
          <a href="index.php" class="btn btn-primary-custom mt-4 px-5" data-translate-key="modify_search">Modify Search</a>
        </div>
      <?php else: ?>
        <div class="row gy-4 mt-2">
          <?php foreach ($available_rooms as $room): ?>
            <?php 
              $room_total_price = $room['price_per_night'] * $nights;
            ?>
            <div class="col-lg-4 col-md-6">
              <div class="room-result-card h-100 d-flex flex-column">
                <div class="room-img-container">
                  <?php 
                    $room_carousel_images = !empty($room['images_json']) ? json_decode($room['images_json'], true) : getRoomImages($room['room_type']);
                    $carousel_id = "carousel-room-" . $room['room_id'];
                  ?>
                  <div id="<?php echo $carousel_id; ?>" class="carousel slide h-100" data-bs-ride="false">
                    <div class="carousel-indicators">
                      <?php foreach ($room_carousel_images as $idx => $img): ?>
                        <button type="button" data-bs-target="#<?php echo $carousel_id; ?>" data-bs-slide-to="<?php echo $idx; ?>" class="<?php echo $idx === 0 ? 'active' : ''; ?>" aria-current="<?php echo $idx === 0 ? 'true' : 'false'; ?>"></button>
                      <?php endforeach; ?>
                    </div>
                    <div class="carousel-inner h-100">
                      <?php foreach ($room_carousel_images as $idx => $img_url): ?>
                        <div class="carousel-item h-100 <?php echo $idx === 0 ? 'active' : ''; ?>">
                          <a href="room_details.php?room_id=<?php echo $room['room_id']; ?>&city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>">
                            <img src="<?php echo htmlspecialchars($img_url); ?>" alt="<?php echo htmlspecialchars($room['room_type']); ?>" class="d-block w-100 h-100" style="object-fit: cover;">
                          </a>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#<?php echo $carousel_id; ?>" data-bs-slide="prev">
                      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                      <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#<?php echo $carousel_id; ?>" data-bs-slide="next">
                      <span class="carousel-control-next-icon" aria-hidden="true"></span>
                      <span class="visually-hidden">Next</span>
                    </button>
                  </div>
                  <div class="room-price-badge">
                    <span class="room-price-amount" data-base-price="<?php echo $room['price_per_night']; ?>">₹<?php echo number_format($room['price_per_night']); ?></span> 
                    <span class="small font-normal">/ <span data-translate-key="nights_singular">Night</span></span>
                  </div>
                </div>
                <div class="room-info-body d-flex flex-column justify-content-between flex-grow-1">
                  <div>
                    <span class="badge bg-secondary mb-2">Room <?php echo htmlspecialchars($room['room_number']); ?></span>
                    <h3 class="room-title">
                      <a href="room_details.php?room_id=<?php echo $room['room_id']; ?>&city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>">
                        <?php echo htmlspecialchars($room['room_type']); ?>
                      </a>
                    </h3>
                    <div class="branch-indicator">
                      <i class="bi bi-geo-alt-fill text-warning me-1"></i>
                      <span><?php echo htmlspecialchars($room['hotel_name']); ?> • <?php echo htmlspecialchars($room['branch_name']); ?></span>
                      <p class="text-white-50 small mt-1 mb-0"><?php echo htmlspecialchars($room['address']); ?></p>
                    </div>
                    
                    <div class="room-amenities-row mb-3">
                      <span class="room-item-amenity me-3 small text-white-50"><i class="bi bi-wifi text-accent"></i> <span data-translate-key="free_wifi">Free WiFi</span></span>
                      <span class="room-item-amenity me-3 small text-white-50"><i class="bi bi-water text-accent"></i> <span data-translate-key="ocean_side">Ocean Side</span></span>
                      <span class="room-item-amenity small text-white-50"><i class="bi bi-cup-hot text-accent"></i> <span data-translate-key="butler_support">Butler Support</span></span>
                    </div>
                  </div>
                  
                  <div>
                    <div class="room-total-summary text-center">
                      <span data-translate-key="total_stay_price">Total Stay Price:</span> 
                      <span class="total-price-amount" data-base-price="<?php echo $room_total_price; ?>">₹<?php echo number_format($room_total_price); ?></span> 
                      <span data-translate-key="for">for</span> 
                      <?php echo $nights; ?> 
                      <span class="nights-label" data-nights-count="<?php echo $nights; ?>"><?php echo $nights == 1 ? 'night' : 'nights'; ?></span>
                    </div>
                    
                    <div class="d-grid gap-2">
                      <a href="room_details.php?room_id=<?php echo $room['room_id']; ?>&city=<?php echo urlencode($city); ?>&checkin=<?php echo urlencode($checkin); ?>&checkout=<?php echo urlencode($checkout); ?>&guests=<?php echo $guests; ?>&rooms=<?php echo $rooms_count; ?>" class="btn btn-outline-light-custom">
                        <i class="bi bi-info-circle me-1"></i> <span data-translate-key="view_details">View Room Details</span>
                      </a>
                      
                      <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- Booking Redirect Form -->
                        <form method="GET" action="reservation.php" class="m-0">
                          <input type="hidden" name="room_id" value="<?php echo $room['room_id']; ?>">
                          <input type="hidden" name="city" value="<?php echo htmlspecialchars($city); ?>">
                          <input type="hidden" name="checkin" value="<?php echo htmlspecialchars($checkin); ?>">
                          <input type="hidden" name="checkout" value="<?php echo htmlspecialchars($checkout); ?>">
                          <input type="hidden" name="guests" value="<?php echo $guests; ?>">
                          <input type="hidden" name="rooms" value="<?php echo $rooms_count; ?>">
                          <button type="submit" class="btn btn-book-room w-100" data-translate-key="book_now">Confirm & Book Now</button>
                        </form>
                      <?php else: ?>
                        <!-- Must login dialog trigger -->
                        <button class="btn btn-auth-trigger w-100" data-bs-toggle="modal" data-bs-target="#authModal" data-auth-tab="login">
                          <i class="bi bi-lock-fill me-1"></i> <span data-translate-key="login_to_reserve">Login to Reserve Room</span>
                        </button>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      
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
  </script>
</body>
</html>
