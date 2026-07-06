<?php
session_start();
require_once 'db.php';

try {
    $city_stmt = $pdo->query("SELECT DISTINCT city FROM branches ORDER BY city ASC");
    $cities = $city_stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $cities = [];
}

// Fetch homepage settings
$search_title = getHomepageSetting('search_bar_title', 'Find Your Sanctuary');
$search_subtitle = getHomepageSetting('search_bar_subtitle', 'Experience Luxury Redefined Boutique Hotel & Suites');
$about_title = getHomepageSetting('about_title', 'Our Story: A Sanctuary of Tailored Hospitality');
$about_subtitle = getHomepageSetting('about_subtitle', 'Unmatched Boutique Experience');
$about_content = getHomepageSetting('about_content', 'For over two decades, Hotel Homely has defined central metropolitan luxury. Combining regional architectural styles with bespoke client-care services, we cater to guests seeking absolute peace and personalized premium hospitality.');
$about_btn_text = getHomepageSetting('about_button_text', 'Inquire Details');
$about_btn_url = getHomepageSetting('about_button_url', 'contact.php');
$rooms_title = getHomepageSetting('rooms_title', 'Luxury Suites & Rooms');
$rooms_subtitle = getHomepageSetting('rooms_subtitle', 'Handpicked premium accommodations across our premier branches.');
$tour_title = getHomepageSetting('virtual_tour_title', 'All Around Virtual Tour');
$tour_subtitle = getHomepageSetting('virtual_tour_subtitle', 'Experience our premium suites and world-class lounges virtually.');
$tour_video = getHomepageSetting('virtual_tour_video_url', 'https://www.w3schools.com/html/mov_bbb.mp4');
$amenities_title = getHomepageSetting('amenities_title', 'World Class Amenities');
$amenities_subtitle = getHomepageSetting('amenities_subtitle', 'Curated custom services and facilities to elevate your luxury stay.');
$testimonials_title = getHomepageSetting('testimonials_title', 'Client Testimonials');
$testimonials_subtitle = getHomepageSetting('testimonials_subtitle', 'Hear feedback from our satisfied guests across destinations.');
$packages_title = getHomepageSetting('packages_title', 'Special Packages & Offers');
$packages_subtitle = getHomepageSetting('packages_subtitle', 'Exclusive hand-tailored deals curated for your perfect getaway.');
$flash_title = getHomepageSetting('flash_sale_title', 'Claim Your Limited Time Flash Deal');
$flash_subtitle = getHomepageSetting('flash_sale_subtitle', 'Enjoy 40% exclusive booking discounts on select family and spa penthouses if booked within the next 48 hours.');
$flash_btn_text = getHomepageSetting('flash_sale_button_text', 'Claim Flash Deal');
$flash_btn_url = getHomepageSetting('flash_sale_button_url', 'contact.php');
$footer_about = getHomepageSetting('footer_about_text', 'Providing custom, boutique hospitality experiences in elegant modern settings. 24/7 client care, private spaces, and world-class dining choices.');
$footer_address = getHomepageSetting('footer_address', 'A108 Luxury Avenue, Sector 4, New Delhi, DL 110021');
$footer_phone = getHomepageSetting('footer_phone', '+91 98625 48565');
$footer_email = getHomepageSetting('footer_email', 'reservations@hotelhomely.com');
$social_tw = getHomepageSetting('social_twitter', '#');
$social_fb = getHomepageSetting('social_facebook', '#');
$social_ig = getHomepageSetting('social_instagram', '#');
$social_li = getHomepageSetting('social_linkedin', '#');

$menu_links = json_decode(getHomepageSetting('menu_links_json', '[]'), true);
$quick_links = json_decode(getHomepageSetting('quick_links_json', '[]'), true);
$venues_links = json_decode(getHomepageSetting('venues_links_json', '[]'), true);
$policies_links = json_decode(getHomepageSetting('policies_links_json', '[]'), true);
$testimonials = json_decode(getHomepageSetting('testimonials_json', '[]'), true);
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hotel Homely - Luxury Redefined Boutique Hotel & Suites</title>
  <meta name="description"
    content="Experience unparalleled comfort, elegance, and bespoke services at Hotel Homely. Book your luxury suite today for an unforgettable retreat.">
  <meta name="keywords"
    content="luxury hotel, boutique suites, room reservation, hotel homely, fine dining, spa retreat">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">

  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

  <!-- Custom CSS stylesheet -->
  <link href="style.css" rel="stylesheet">
  <!-- Global settings script -->
  <script src="site_settings.js" defer></script>
</head>

<body class="index-page">

  <!--HEADER & NAVIGATION-->
  <header id="header" class="header">
    <!-- Topbar -->
    <div class="topbar d-flex align-items-center py-2">
      <div class="container d-flex justify-content-between align-items-center">
        <div class="contact-info d-flex align-items-center gap-3">
          <a href="mailto:<?php echo htmlspecialchars($footer_email); ?>" class="d-flex align-items-center gap-1">
            <i class="bi bi-envelope"></i> <span><?php echo htmlspecialchars($footer_email); ?></span>
          </a>
          <span class="d-sm-inline-flex align-items-center gap-1">
            <i class="bi bi-phone"></i> <span><?php echo htmlspecialchars($footer_phone); ?></span>
          </span>
        </div>
        <div class="social-links d-flex align-items-center gap-3">
          <a href="<?php echo htmlspecialchars($social_tw); ?>" id="social-tw"><i class="bi bi-twitter-x"></i></a>
          <a href="<?php echo htmlspecialchars($social_fb); ?>" id="social-fb"><i class="bi bi-facebook"></i></a>
          <a href="<?php echo htmlspecialchars($social_ig); ?>" id="social-ig"><i class="bi bi-instagram"></i></a>
          <a href="<?php echo htmlspecialchars($social_li); ?>" id="social-li"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
    </div>

    <!-- Main Branding & Nav -->
    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between header-row">

        <!-- LEFT: 3bar Icon / Hamburger menu toggle -->
        <div class="header-left d-flex align-items-center">
          <a href="#" class="hamburger-trigger d-flex align-items-center gap-2" data-bs-toggle="offcanvas"
            data-bs-target="#navDrawer" aria-controls="navDrawer">
            <i class="bi bi-list"></i>
            <span class="menu-label">Menu</span>
          </a>
        </div>

        <!-- MIDDLE: Logo -->
        <div class="header-middle">
          <a href="index.html" class="logo d-flex align-items-center">
            <h1 class="sitename m-0">Hotel <span>Homely</span></h1>
          </a>
        </div>

        <!-- RIGHT: Contact, Account, Booking Button -->
        <div class="header-right d-flex align-items-center gap-3">
          <a href="contact.php" class="contact-link d-none d-sm-inline-block">Contact Us</a>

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

          <!-- Booking Button -->
          <a href="#rooms-showcase" class="btn btn-booking">Booking</a>
        </div>

      </div>
    </div>
  </header>

  <!-- HERO SECTION & BOOKING ENGINE -->
  <section id="hotel-hero" class="hotel-hero"
    style="background-image: url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?q=80&w=1920');">
    <div class="hero-overlay"></div>
    <div class="hero-content text-center">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-10">
            <div class="hero-text">
              <h1><?php echo htmlspecialchars($search_title); ?></h1>
              <p class="hero-subtitle"><?php echo htmlspecialchars($search_subtitle); ?></p>
              <div class="hero-actions">
                <a href="#rooms-showcase" class="btn btn-primary-custom" id="hero-btn-book">Book Your Stay</a>
                <a href="#amenities-cards" class="btn btn-outline-custom" id="hero-btn-explore">Explore Amenities</a>
              </div>
            </div>

            <!-- Booking Card Form -->
            <div class="booking-card">
              <form class="booking-form" action="availability.php" method="get" id="booking-engine-form">
                <div class="row g-3">
                  <div class="col-lg-3 col-md-6 text-start">
                    <label for="city" class="form-label">Destination City</label>
                    <select name="city" class="form-select" id="city" required>
                      <option value="" disabled selected>Select Destination</option>
                      <?php foreach ($cities as $city): ?>
                        <option value="<?php echo htmlspecialchars($city); ?>"><?php echo htmlspecialchars($city); ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-6 text-start">
                    <label for="checkin" class="form-label">Check-in Date</label>
                    <input type="date" name="checkin" class="form-control" id="checkin" required>
                  </div>
                  <div class="col-lg-2 col-md-6 text-start">
                    <label for="checkout" class="form-label">Check-out Date</label>
                    <input type="date" name="checkout" class="form-control" id="checkout" required>
                  </div>
                  <div class="col-lg-2 col-md-6 text-start">
                    <label for="guests" class="form-label">Guests</label>
                    <select name="guests" class="form-select" id="guests" required>
                      <option value="1">1 Guest</option>
                      <option value="2" selected>2 Guests</option>
                      <option value="3">3 Guests</option>
                      <option value="4">4 Guests</option>
                      <option value="5">5+ Guests</option>
                    </select>
                  </div>
                  <div class="col-lg-1 col-md-6 text-start">
                    <label for="rooms" class="form-label">Rooms</label>
                    <select name="rooms" class="form-select" id="rooms" required>
                      <option value="1" selected>1 Room</option>
                      <option value="2">2 Rooms</option>
                      <option value="3">3 Rooms</option>
                      <option value="4">4+ Rooms</option>
                    </select>
                  </div>
                  <div class="col-lg-2 col-md-12">
                    <button type="submit" class="btn btn-search" id="booking-search-submit">
                      <i class="bi bi-search"></i> Search
                    </button>
                  </div>
                </div>
              </form>
            </div>


          </div>
        </div>
      </div>
    </div>
  </section>

  <main>
    <!-- ===============================
              ABOUT US SECTION
     ================================ -->
    <section id="about-home" class="about-home">
      <div class="container">
        <div class="row align-items-center g-5">
          <!-- Text Content -->
          <div class="col-lg-4 col-md-12">
            <div class="content-wrapper">
              <div class="section-badge">
                <i class="bi bi-gem"></i>
                <span><?php echo htmlspecialchars($about_subtitle); ?></span>
              </div>
              <h2><?php echo htmlspecialchars($about_title); ?></h2>
              <p><?php echo htmlspecialchars($about_content); ?></p>

              <!-- Stats grid -->
              <div class="highlight-stats">
                <div class="stat-item">
                  <div class="stat-number">25+</div>
                  <div class="stat-label">Years of Excellence</div>
                </div>
                <div class="stat-item">
                  <div class="stat-number">150</div>
                  <div class="stat-label">Luxury Suites</div>
                </div>
                <div class="stat-item">
                  <div class="stat-number">5★</div>
                  <div class="stat-label">Verified Rating</div>
                </div>
              </div>

              <!-- Tags list -->
              <div class="amenities-list">
                <div class="amenity-tag">
                  <i class="bi bi-wifi"></i>
                  <span>Complimentary WiFi</span>
                </div>
                <div class="amenity-tag">
                  <i class="bi bi-car-front"></i>
                  <span>Valet Parking</span>
                </div>
                <div class="amenity-tag">
                  <i class="bi bi-water"></i>
                  <span>Infinity Pool</span>
                </div>
                <div class="amenity-tag">
                  <i class="bi bi-cup-hot"></i>
                  <span>24/7 Butler Support</span>
                </div>
              </div>

              <div class="d-flex gap-3">
                <a href="#rooms-showcase" class="btn btn-primary-custom" id="about-btn-rooms">Explore Rooms</a>
                <a href="<?php echo htmlspecialchars($about_btn_url); ?>" class="btn btn-outline-custom" id="about-btn-contact"><?php echo htmlspecialchars($about_btn_text); ?></a>
              </div>
            </div>
          </div>

          <!-- Graphic/Gallery Column -->
          <div class="col-lg-8 col-md-12">
            <div class="about-gallery-slider-wrapper">
              <button class="gallery-nav-btn next-btn" id="about-gallery-next" aria-label="Next Slide">
                <i class="bi bi-chevron-right"></i>
              </button>
              <div class="about-gallery-slider-track" id="about-gallery-track">
                <!-- Dynamically populated by JavaScript -->
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ==========================================
         ROOMS SHOWCASE SECTION
         ========================================== -->
    <section id="rooms-showcase" class="rooms-showcase light-background">
      <div class="container">

        <div class="section-title">
          <h2><?php echo htmlspecialchars($rooms_title); ?></h2>
          <p><?php echo htmlspecialchars($rooms_subtitle); ?></p>
        </div>

        <div class="row gy-4">
          <!-- Featured Suite Room -->
          <div class="col-lg-6">
            <div class="featured-suite-container">
              <div class="suite-header">
                <span class="category-pill">Signature Penthouse Collection</span>
                <h3 class="mt-2">Royal Ocean Penthouse</h3>
                <div class="suite-location d-flex gap-2 align-items-center">
                  <i class="bi bi-geo-alt text-warning"></i>
                  <span>32nd Floor • Complete Panoramic Skyline & Bay Views</span>
                </div>
              </div>

              <div class="suite-image-wrapper">
                <img src="https://images.unsplash.com/photo-1582719508461-905c673771fd?q=80&w=800"
                  alt="Royal Ocean Suite Bed">
                <div class="suite-overlay">
                  <div class="suite-specs-row">
                    <div class="spec-badge">
                      <i class="bi bi-people"></i> <span>Up to 8 Guests</span>
                    </div>
                    <div class="spec-badge">
                      <i class="bi bi-house"></i> <span>250 m² Space</span>
                    </div>
                    <div class="spec-badge">
                      <i class="bi bi-water"></i> <span>Ocean Side</span>
                    </div>
                  </div>
                </div>
              </div>

              <div class="suite-info">
                <p class="suite-description">Our royal suite offers luxury and privacy. Spanning a vast master bedroom,
                  private dining hall, private sauna spa jacuzzi bath, and a personal round-the-clock butler service to
                  serve you gourmet meals anytime.</p>

                <div class="suite-highlights">
                  <div class="highlight-item text-center">
                    <i class="bi bi-shield-check"></i>
                    <span class="d-block text-white">Private Concierge</span>
                  </div>
                  <div class="highlight-item text-center">
                    <i class="bi bi-car-front"></i>
                    <span class="d-block text-white">Valet Booking</span>
                  </div>
                  <div class="highlight-item text-center">
                    <i class="bi bi-cup-hot"></i>
                    <span class="d-block text-white">24/7 In-Suite Dine</span>
                  </div>
                </div>

                <div class="suite-booking">
                  <div class="pricing-info">
                    <span class="rate room-price-amount" data-base-price="899">₹899</span>
                    <span class="period">/ <span data-translate-key="nights_singular">Night</span></span>
                  </div>
                  <a href="contact.php" class="reserve-btn" id="featured-reserve-btn">Reserve Suite</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Room selection Grid -->
          <div class="col-lg-6">
            <div class="room-selection-grid">

              <!-- Card 1 -->
              <div class="selection-item">
                <div class="item-image">
                  <img src="https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=400"
                    alt="Deluxe Room View">
                  <div class="price-overlay"><span class="room-price-amount" data-base-price="199">₹199</span> / <span data-translate-key="nights_singular">Night</span></div>
                </div>
                <div class="item-details">
                  <h5>Deluxe Garden Suite</h5>
                  <div class="room-features">
                    <span><i class="bi bi-tree"></i> Garden Facing</span>
                    <span><i class="bi bi-door-open"></i> Private Balcony</span>
                  </div>
                  <a href="contact.php" class="view-btn" id="room-btn-garden">Reserve Room</a>
                </div>
              </div>

              <!-- Card 2 -->
              <div class="selection-item">
                <div class="item-image">
                  <img src="https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=400"
                    alt="Business Room View">
                  <div class="price-overlay"><span class="room-price-amount" data-base-price="379">₹379</span> / <span data-translate-key="nights_singular">Night</span></div>
                </div>
                <div class="item-details">
                  <h5>Executive Business Suite</h5>
                  <div class="room-features">
                    <span><i class="bi bi-briefcase"></i> Working Desks</span>
                    <span><i class="bi bi-building"></i> High City View</span>
                  </div>
                  <a href="contact.php" class="view-btn" id="room-btn-exec">Reserve Room</a>
                </div>
              </div>

              <!-- Card 3 -->
              <div class="selection-item">
                <div class="item-image">
                  <img src="https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=400"
                    alt="Family Room View">
                  <div class="price-overlay"><span class="room-price-amount" data-base-price="459">₹459</span> / <span data-translate-key="nights_singular">Night</span></div>
                </div>
                <div class="item-details">
                  <h5>Family Connected Suite</h5>
                  <div class="room-features">
                    <span><i class="bi bi-people"></i> Twin Rooms</span>
                    <span><i class="bi bi-controller"></i> Play Consoles</span>
                  </div>
                  <a href="contact.php" class="view-btn" id="room-btn-family">Reserve Room</a>
                </div>
              </div>

              <!-- Card 4 -->
              <div class="selection-item">
                <div class="item-image">
                  <img src="https://images.unsplash.com/photo-1591088398332-8a7791972843?q=80&w=400"
                    alt="Wellness Suite View">
                  <div class="price-overlay"><span class="room-price-amount" data-base-price="529">₹529</span> / <span data-translate-key="nights_singular">Night</span></div>
                </div>
                <div class="item-details">
                  <h5>Wellness Spa Suite</h5>
                  <div class="room-features">
                    <span><i class="bi bi-heart"></i> Spa Therapies</span>
                    <span><i class="bi bi-droplet"></i> In-Room Tub</span>
                  </div>
                  <a href="contact.php" class="view-btn" id="room-btn-spa">Reserve Room</a>
                </div>
              </div>

            </div>
          </div>
        </div>

        <!-- Accommodation Overview Grid List -->
        <div class="row accommodation-overview mt-5 g-3">

          <div class="col-lg-2 col-6">
            <div class="overview-card">
              <div class="overview-image">
                <img src="https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=300"
                  alt="Standard Room Minimal">
              </div>
              <div class="overview-content">
                <h6>Standard Room</h6>
                <div class="starting-price">From $149</div>
                <div class="room-amenities">
                  <i class="bi bi-wifi"></i>
                  <i class="bi bi-tv"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-2 col-6">
            <div class="overview-card">
              <div class="overview-image">
                <img src="https://images.unsplash.com/photo-1596394516093-501ba68a0ba6?q=80&w=300"
                  alt="Superior King Room">
              </div>
              <div class="overview-content">
                <h6>Superior King</h6>
                <div class="starting-price">From $219</div>
                <div class="room-amenities">
                  <i class="bi bi-cup-hot"></i>
                  <i class="bi bi-snow"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-2 col-6">
            <div class="overview-card">
              <div class="overview-image">
                <img src="https://images.unsplash.com/photo-1631049307264-da0ec9d70304?q=80&w=300"
                  alt="Junior Room View">
              </div>
              <div class="overview-content">
                <h6>Junior Suite</h6>
                <div class="starting-price">From $299</div>
                <div class="room-amenities">
                  <i class="bi bi-door-open"></i>
                  <i class="bi bi-telephone"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-2 col-6">
            <div class="overview-card">
              <div class="overview-image">
                <img src="https://images.unsplash.com/photo-1505691938895-1758d7feb511?q=80&w=300"
                  alt="Premium Suite View">
              </div>
              <div class="overview-content">
                <h6>Premium Suite</h6>
                <div class="starting-price">From $429</div>
                <div class="room-amenities">
                  <i class="bi bi-water"></i>
                  <i class="bi bi-award"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-2 col-6">
            <div class="overview-card">
              <div class="overview-image">
                <img src="https://images.unsplash.com/photo-1590490359683-658d3d23f972?q=80&w=300"
                  alt="Presidential Suite Lounge">
              </div>
              <div class="overview-content">
                <h6>Presidential King</h6>
                <div class="starting-price">From $799</div>
                <div class="room-amenities">
                  <i class="bi bi-star"></i>
                  <i class="bi bi-gem"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-2 col-6">
            <div class="overview-card special-offer">
              <div class="offer-content">
                <div class="offer-icon">
                  <i class="bi bi-percent"></i>
                </div>
                <h6>Special Deals</h6>
                <a href="#offer-cards" class="offer-link">View Offers</a>
              </div>
            </div>
          </div>

        </div>

        <div class="text-center mt-5">
          <a href="room_details.php" class="explore-rooms-btn" id="browse-rooms-btn">
            <span>Browse All Available Options</span>
            <i class="bi bi-arrow-right"></i>
          </a>
        </div>

      </div>
    </section>

    <!-- ==========================================
         HOTEL ALL-ROUND TOUR VIDEO SECTION
         ========================================== -->
    <section id="resort-tour-video" class="resort-tour-video">
      <div class="video-background-container">
        <video autoplay muted loop id="tour-bg-video" playsinline poster="https://images.unsplash.com/photo-1540555700478-4be289fbecef?q=80&w=1920">
          <source src="<?php echo htmlspecialchars($tour_video); ?>" type="video/mp4">
        </video>
        <div class="video-overlay-tint"></div>
      </div>
      
      <div class="container tour-content-container">
        <div class="row align-items-center justify-content-between py-5" style="min-height: 100vh;">
          <!-- Left Column: Branding and Intro -->
          <div class="col-lg-5 col-md-12 text-start mb-5 mb-lg-0">
            <div class="section-badge">
              <i class="bi bi-play-circle-fill"></i>
              <span>All-Round Virtual Tour</span>
            </div>
            <h2 class="display-4 fw-bold text-white mb-4"><?php echo htmlspecialchars($tour_title); ?></h2>
            <p class="lead text-white-75 mb-4"><?php echo htmlspecialchars($tour_subtitle); ?></p>
            <div class="video-control-buttons">
              <button id="btn-toggle-video" class="btn btn-primary-custom d-inline-flex align-items-center gap-2">
                <i class="bi bi-pause-fill" id="btn-video-icon"></i>
                <span id="btn-video-text">Pause Tour</span>
              </button>
            </div>
          </div>
          
          <!-- Right Column: Interactive Tour Info Panels (Glassmorphism) -->
          <div class="col-lg-6 col-md-12">
            <div class="tour-info-card">
              <div class="tour-tabs d-flex gap-2 mb-4 overflow-x-auto pb-2">
                <button class="tour-tab-btn active" data-tab="scenery">
                  <i class="bi bi-camera"></i> Scenery
                </button>
                <button class="tour-tab-btn" data-tab="resort">
                  <i class="bi bi-building"></i> Resort & Amenities
                </button>
                <button class="tour-tab-btn" data-tab="travel">
                  <i class="bi bi-compass"></i> Surrounding Sights
                </button>
                <button class="tour-tab-btn" data-tab="reach">
                  <i class="bi bi-airplane"></i> How to Reach
                </button>
              </div>
              
              <div class="tour-tab-content">
                <!-- Scenery Tab -->
                <div class="tab-pane-custom active" id="pane-scenery">
                  <h4>In & Out Aesthetics</h4>
                  <p>Step into a world of curated HSL gradients, elegant European craftsmanship, and modern glassmorphic architectural details. Witness our botanical indoor courtyards and sunset terraces.</p>
                  <ul class="tour-spec-list">
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Double-height ceiling lobbies with marble detailing</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Lush tropical garden courtyards for morning walks</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Rooftop terrace overlooking New Delhi's skyline</span></li>
                  </ul>
                </div>
                
                <!-- Resort Tab -->
                <div class="tab-pane-custom" id="pane-resort">
                  <h4>Amenities & Relax Zones</h4>
                  <p>Experience a tour of the premium services designed to pamper you throughout your stay, from high-temperature sauna suites to michelin-star breakfast halls.</p>
                  <ul class="tour-spec-list">
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Temperature-controlled indoor & rooftop pools</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Registered therapists at the Zen Aromatherapy Spa</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span>24/7 private butler services for penthouse suites</span></li>
                  </ul>
                </div>
                
                <!-- Travel Tab -->
                <div class="tab-pane-custom" id="pane-travel">
                  <h4>Tour & Travel Places Around</h4>
                  <p>Hotel Homely lies within brief driving distances of major historical landmarks, shopping avenues, and recreational spaces.</p>
                  <ul class="tour-spec-list">
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Museum of Modern Art — 8 mins drive</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Central Recreation Park & Lake — 5 mins drive</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span>Historic Old Town monuments & bazaars — 7 mins drive</span></li>
                  </ul>
                </div>
                
                <!-- Reach Tab -->
                <div class="tab-pane-custom" id="pane-reach">
                  <h4>Arrival & Proximities</h4>
                  <p>Our location inside the diplomatic enclave ensures safe, quiet streets with fast transit links from major local terminals.</p>
                  <ul class="tour-spec-list">
                    <li><i class="bi bi-check-circle text-accent"></i> <span><strong>IGI Airport:</strong> 20 mins drive (direct express taxi available)</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span><strong>Central Bus Stand:</strong> 15 mins drive via Ring Road</span></li>
                    <li><i class="bi bi-check-circle text-accent"></i> <span><strong>Metro Hub:</strong> 6 mins walking distance from lobby gates</span></li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ==========================================
         AMENITIES SECTION
         ========================================== -->
    <section id="amenities-cards" class="amenities-cards">
      <div class="container">

        <div class="section-title">
          <h2><?php echo htmlspecialchars($amenities_title); ?></h2>
          <p><?php echo htmlspecialchars($amenities_subtitle); ?></p>
        </div>

        <div class="row gy-4">
          <!-- Pool -->
          <div class="col-lg-4 col-md-6">
            <div class="amenity-card">
              <div class="amenity-icon">
                <i class="bi bi-water"></i>
              </div>
              <div class="amenity-content">
                <h4>Swimming Pools</h4>
                <p>We feature an temperature controlled indoor pool and a magnificent sunset infinity pool located on
                  the rooftop deck.</p>
              </div>
            </div>
          </div>

          <!-- Spa -->
          <div class="col-lg-4 col-md-6">
            <div class="amenity-card">
              <div class="amenity-icon">
                <i class="bi bi-heart-pulse"></i>
              </div>
              <div class="amenity-content">
                <h4>Spa & Wellness Care</h4>
                <p>Holistic aromatherapy sessions, stone massage options, and face facials handled by registered spa
                  therapist experts.</p>
              </div>
            </div>
          </div>

          <!-- Resto -->
          <div class="col-lg-4 col-md-6">
            <div class="amenity-card">
              <div class="amenity-icon">
                <i class="bi bi-cup-hot"></i>
              </div>
              <div class="amenity-content">
                <h4>Michelin Dining & Lounge</h4>
                <p>Three unique bars and an award-winning restaurant serving global gourmet recipes paired with premium
                  aged wines.</p>
              </div>
            </div>
          </div>

          <!-- Gym -->
          <div class="col-lg-4 col-md-6">
            <div class="amenity-card">
              <div class="amenity-icon">
                <i class="bi bi-bicycle"></i>
              </div>
              <div class="amenity-content">
                <h4>Fitness Center</h4>
                <p>Equipped with state-of-the-art strength training and cardio machinery, functional fitness zones, and
                  professional trainers.</p>
              </div>
            </div>
          </div>

          <!-- Wifi -->
          <div class="col-lg-4 col-md-6">
            <div class="amenity-card">
              <div class="amenity-icon">
                <i class="bi bi-wifi"></i>
              </div>
              <div class="amenity-content">
                <h4>High-Speed Wi-Fi</h4>
                <p>Blazing fast multi-gigabit connections covering all rooms, lobbies, dining halls, gardens, and
                  general public facilities.</p>
              </div>
            </div>
          </div>

          <!-- Parking -->
          <div class="col-lg-4 col-md-6">
            <div class="amenity-card">
              <div class="amenity-icon">
                <i class="bi bi-car-front"></i>
              </div>
              <div class="amenity-content">
                <h4>Free Safe Valet</h4>
                <p>Protected parking facilities with 24/7 video monitoring and professional valet operators to assist
                  your vehicles.</p>
              </div>
            </div>
          </div>

        </div>

        <div class="text-center mt-5">
          <a href="availability.php" class="btn-amenities" id="view-facilities-btn">
            <span>View All Hotel Facilities</span>
          </a>
        </div>

      </div>
    </section>


    <!-- TESTIMONIALS SECTION -->
    <section id="testimonials" class="testimonials light-background">
      <div class="container">

        <div class="section-title">
          <h2><?php echo htmlspecialchars($testimonials_title); ?></h2>
          <p><?php echo htmlspecialchars($testimonials_subtitle); ?></p>
        </div>

        <div class="row g-4 justify-content-center">
          <?php 
          $images = [
            'https://images.unsplash.com/photo-1494790108377-be9c29b29330?q=80&w=200',
            'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?q=80&w=200',
            'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?q=80&w=200'
          ];
          foreach ($testimonials as $idx => $t): 
            $img = $images[$idx % count($images)];
          ?>
            <div class="col-lg-4 col-md-6">
              <div class="testimonial-item h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="testimonial-header">
                    <img src="<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($t['name']); ?>">
                    <div class="rating">
                      <?php for ($star = 1; $star <= 5; $star++): ?>
                        <i class="bi bi-star-fill <?php echo ($star <= $t['rating']) ? '' : 'text-muted-custom'; ?>" style="<?php echo ($star <= $t['rating']) ? '' : 'opacity: 0.3;'; ?>"></i>
                      <?php endfor; ?>
                    </div>
                  </div>
                  <div class="testimonial-body">
                    <p>"<?php echo htmlspecialchars($t['message']); ?>"</p>
                  </div>
                </div>
                <div class="testimonial-footer">
                  <div>
                    <h5 class="m-0 text-white"><?php echo htmlspecialchars($t['name']); ?></h5>
                    <span><?php echo htmlspecialchars($t['role']); ?></span>
                  </div>
                  <div class="quote-icon"><i class="bi bi-chat-quote-fill"></i></div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>

      </div>
    </section>

    <!-- ==========================================
         OFFERS & SPECIAL DEALS (Flash countdown)
         ========================================== -->
    <section id="offer-cards" class="offer-cards">
      <div class="container">

        <div class="section-title">
          <h2><?php echo htmlspecialchars($packages_title); ?></h2>
          <p><?php echo htmlspecialchars($packages_subtitle); ?></p>
        </div>

        <div class="row g-4 justify-content-center">
          <!-- Card 1 -->
          <div class="col-lg-6">
            <div class="offer-card horizontal-card">
              <div class="offer-image">
                <img src="https://images.unsplash.com/photo-1568495248636-6432b97bd949?q=80&w=500"
                  alt="Suite Weekend Package">
                <div class="image-overlay">
                  <div class="offer-badge">30% DISCOUNT</div>
                </div>
              </div>
              <div class="offer-content">
                <div class="content-header">
                  <h3 class="text-white">Luxury Suite Weekend</h3>
                  <div class="price-section">
                    <span class="offer-price">₹4599</span>
                    <span class="original-price">₹6999</span>
                  </div>
                </div>
                <p>Indulge in our premium suite experience with panoramic city views, complimentary spa access, and
                  gourmet dining credits included.</p>
                <div class="offer-features">
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Free sunset spa access</span></div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Late checkout until 3:00 PM</span>
                  </div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>$50 dining voucher included</span>
                  </div>
                </div>
                <div class="card-footer">
                  <div class="validity-info"><i class="bi bi-clock"></i> <span>Valid through July 2026</span></div>
                  <a href="contact.php" class="btn-reserve" id="promo-reserve-btn-1">Book Weekend Deal</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 2 -->
          <div class="col-lg-6">
            <div class="offer-card horizontal-card premium">
              <div class="offer-image">
                <img src="https://images.unsplash.com/photo-1517840901100-8179e982acb7?q=80&w=500"
                  alt="Executive Package VIP">
                <div class="image-overlay">
                  <div class="offer-badge premium-badge">VIP EXPERIENCE</div>
                </div>
              </div>
              <div class="offer-content">
                <div class="content-header">
                  <h3 class="text-white">Executive Business Deal</h3>
                  <div class="price-section">
                    <span class="offer-price">₹5999</span>
                    <span class="original-price">₹8999</span>
                  </div>
                </div>
                <p>Perfect for corporate travelers seeking absolute convenience. Includes private airport transfer,
                  premium business lounge access, and dry cleaning service.</p>
                <div class="offer-features">
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Private luxury car pickup</span>
                  </div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Unlimited lounge access</span>
                  </div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Meeting room priority
                      booking</span></div>
                </div>
                <div class="card-footer">
                  <div class="validity-info"><i class="bi bi-clock"></i> <span>Valid through July 2026</span></div>
                  <a href="contact.php" class="btn-reserve" id="promo-reserve-btn-2">Book VIP Deal</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 3 -->
          <div class="col-lg-6">
            <div class="offer-card horizontal-card">
              <div class="offer-image">
                <img src="https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=500"
                  alt="Family Escape Package">
                <div class="image-overlay">
                  <div class="offer-badge">FAMILY ESCAPE</div>
                </div>
              </div>
              <div class="offer-content">
                <div class="content-header">
                  <h3 class="text-white">Family Summer Escape</h3>
                  <div class="price-section">
                    <span class="offer-price">₹6999</span>
                    <span class="original-price">₹9599</span>
                  </div>
                </div>
                <p>Create unforgettable memories with your kids. Packages feature spacious connected rooms, free kids
                  meals, and complimentary playroom passes.</p>
                <div class="offer-features">
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Kids under 12 stay free</span>
                  </div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Complimentary breakfast
                      buffet</span></div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>All-day game console rentals</span>
                  </div>
                </div>
                <div class="card-footer">
                  <div class="validity-info"><i class="bi bi-clock"></i> <span>Available Year-Round</span></div>
                  <a href="contact.php" class="btn-reserve" id="promo-reserve-btn-3">Book Family Deal</a>
                </div>
              </div>
            </div>
          </div>

          <!-- Card 4 -->
          <div class="col-lg-6">
            <div class="offer-card horizontal-card">
              <div class="offer-image">
                <img src="https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=500"
                  alt="Romantic Honeymoon Suite">
                <div class="image-overlay">
                  <div class="offer-badge">ROMANCE PACK</div>
                </div>
              </div>
              <div class="offer-content">
                <div class="content-header">
                  <h3 class="text-white">Romantic Honeymoon Retreat</h3>
                  <div class="price-section">
                    <span class="offer-price">₹6999</span>
                    <span class="original-price">₹11999</span>
                  </div>
                </div>
                <p>Celebrate your love in style. Includes premium champagne, a couples aromatherapy massage, and a
                  candlelit dinner served in your room.</p>
                <div class="offer-features">
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Welcome champagne bottle</span>
                  </div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>60-minute couples massage</span>
                  </div>
                  <div class="feature-item"><i class="bi bi-check-circle"></i> <span>Candlelit gourmet room
                      service</span></div>
                </div>
                <div class="card-footer">
                  <div class="validity-info"><i class="bi bi-clock"></i> <span>Perfect for couples</span></div>
                  <a href="contact.php" class="btn-reserve" id="promo-reserve-btn-4">Book Romantic Deal</a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Promo Flash Sale banner -->
        <div class="row mt-5">
          <div class="col-12">
            <div class="special-promotion">
              <div class="promotion-background">
                <img src="https://images.unsplash.com/photo-1455587734955-081b22074882?q=80&w=800"
                  alt="Flash Sale Promo Banner">
                <div class="promotion-overlay"></div>
              </div>
              <div class="promotion-content d-flex flex-column justify-content-center">
                <div class="row align-items-center">
                  <div class="col-lg-7">
                    <div class="promo-text">
                      <h2><?php echo htmlspecialchars($flash_title); ?></h2>
                      <p><?php echo htmlspecialchars($flash_subtitle); ?></p>
                      <ul class="promo-highlights">
                        <li><i class="bi bi-star-fill"></i> Complete premium amenities access included</li>
                        <li><i class="bi bi-star-fill"></i> Free cancel protection up to 48 hours</li>
                        <li><i class="bi bi-star-fill"></i> Complimentary airport luxury sedan transfers</li>
                      </ul>
                    </div>
                  </div>
                  <div class="col-lg-5 text-center">
                    <div class="promo-action">
                      <div class="countdown-timer" id="countdown-timer">
                        <div class="timer-item">
                          <span id="timer-days">02</span>
                          <label>Days</label>
                        </div>
                        <div class="timer-item">
                          <span id="timer-hours">14</span>
                          <label>Hours</label>
                        </div>
                        <div class="timer-item">
                          <span id="timer-mins">45</span>
                          <label>Minutes</label>
                        </div>
                        <div class="timer-item">
                          <span id="timer-secs">08</span>
                          <label>Seconds</label>
                        </div>
                      </div>
                      <a href="<?php echo htmlspecialchars($flash_btn_url); ?>" class="btn-flash-sale" id="grab-flash-deal-btn"><?php echo htmlspecialchars($flash_btn_text); ?></a>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </main>

  <!-- ==========================================
       FOOTER SECTION
       ========================================== -->
  <footer id="footer" class="footer">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">

          <div class="col-lg-4 col-md-6 footer-about">
            <a href="index.php" class="logo d-flex align-items-center">
              <span>Hotel <span>Homely</span></span>
            </a>
            <p><?php echo htmlspecialchars($footer_about); ?></p>
            <div class="footer-contact pt-2 text-white-50">
              <p><?php echo nl2br(htmlspecialchars($footer_address)); ?></p>
              <p class="mt-3"><strong>Phone:</strong> <span><?php echo htmlspecialchars($footer_phone); ?></span></p>
              <p><strong>Email:</strong> <span><?php echo htmlspecialchars($footer_email); ?></span></p>
            </div>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Quick Links</h4>
            <ul>
              <?php foreach ($quick_links as $item): ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Our Venues</h4>
            <ul>
              <?php foreach ($venues_links as $item): ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Help & Policies</h4>
            <ul>
              <?php foreach ($policies_links as $item): ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4>Neighborhood</h4>
            <ul>
              <?php 
              $neighborhood_links = json_decode(getHomepageSetting('neighborhood_links_json', '[]'), true);
              if (empty($neighborhood_links)) {
                  $neighborhood_links = [
                      ['label' => 'Modern Art Museum', 'url' => '#about-home'],
                      ['label' => 'Michelin Diners', 'url' => '#about-home'],
                      ['label' => 'Botanical Gardens', 'url' => '#about-home'],
                      ['label' => 'Shopping Avenues', 'url' => '#about-home'],
                      ['label' => 'Old Town Landmarks', 'url' => '#about-home']
                  ];
              }
              foreach ($neighborhood_links as $item): 
              ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

        </div>
      </div>
    </div>

    <!-- Copyright -->
    <div class="copyright py-4">
      <div class="container d-flex flex-column flex-lg-row justify-content-between align-items-center gap-3">
        <div class="text-center text-lg-start">
          <p class="m-0">© Copyright <strong><span>Hotel Homely</span></strong>. All Rights Reserved</p>
          <small class="text-white-50">Designed with Bootstrap 5 CSS layout frameworks.</small>
        </div>
        <div class="social-links d-flex gap-3">
          <a href="<?php echo htmlspecialchars($social_tw); ?>" id="foot-tw"><i class="bi bi-twitter-x"></i></a>
          <a href="<?php echo htmlspecialchars($social_fb); ?>" id="foot-fb"><i class="bi bi-facebook"></i></a>
          <a href="<?php echo htmlspecialchars($social_ig); ?>" id="foot-ig"><i class="bi bi-instagram"></i></a>
          <a href="<?php echo htmlspecialchars($social_li); ?>" id="foot-li"><i class="bi bi-linkedin"></i></a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Offcanvas Navigation Menu (Drawer) -->
  <div class="offcanvas offcanvas-start luxury-nav-drawer" tabindex="-1" id="navDrawer"
    aria-labelledby="navDrawerLabel">
    <div class="offcanvas-header justify-content-end pb-0">
      <button type="button" class="btn-close btn-close-white btn-close-drawer fs-5" data-bs-dismiss="offcanvas"
        aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column justify-content-between p-4 p-md-5">
      <div class="row g-4 h-100 align-items-center">
        <!-- Left Side Column: Large Links -->
        <div class="col-lg-6 col-md-7 border-end-custom h-100 d-flex flex-column justify-content-center">
          <ul class="drawer-nav-links text-start">
            <li><a href="#hotel-hero" class="drawer-nav-item active">Home Gateway</a></li>
            <li><a href="#about-home" class="drawer-nav-item">About Story</a></li>
            <li><a href="#rooms-showcase" class="drawer-nav-item">Suites and Rooms</a></li>
            <li><a href="#resort-tour-video" class="drawer-nav-item">Virtual Tour</a></li>
            <li><a href="#amenities-cards" class="drawer-nav-item">World Amenities</a></li>
            <li><a href="#testimonials" class="drawer-nav-item">Testimonials</a></li>
            <li><a href="#offer-cards" class="drawer-nav-item">Seasonal Deals</a></li>
            <li><a href="contact.php" class="drawer-nav-item">Contact Us</a></li>
          </ul>
        </div>

        <!-- Right Side Column: Detailed Info / Highlights -->
        <div class="col-lg-6 col-md-5 d-none d-md-block ps-lg-5 text-start">
          <div class="drawer-details-panel">
            <h4 class="drawer-panel-title">Signature Collections</h4>
            <ul class="drawer-panel-list">
              <li>
                <a href="#rooms-showcase">
                  <span class="d-block name">Royal Ocean Penthouse</span>
                  <span class="d-block desc text-muted-custom">Panoramic skyline views & private butler</span>
                </a>
              </li>
              <li>
                <a href="#rooms-showcase">
                  <span class="d-block name">Deluxe Garden Suite</span>
                  <span class="d-block desc text-muted-custom">Private balcony facing lush gardens</span>
                </a>
              </li>
              <li>
                <a href="#rooms-showcase">
                  <span class="d-block name">Executive Business Suite</span>
                  <span class="d-block desc text-muted-custom">Working desk & high city views</span>
                </a>
              </li>
              <li>
                <a href="#rooms-showcase">
                  <span class="d-block name">Wellness Spa Suite</span>
                  <span class="d-block desc text-muted-custom">In-room tub & wellness spa therapies</span>
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>

      <!-- Drawer Footer -->
      <div class="drawer-footer border-top-custom pt-4 mt-auto text-start">
        <div class="row align-items-center">
          <div class="col-sm-6">
            <span class="d-block text-muted-custom small">Direct Reservations:</span>
            <span class="d-block text-accent fw-bold"><?php echo htmlspecialchars($footer_phone); ?></span>
          </div>
          <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
            <a href="mailto:<?php echo htmlspecialchars($footer_email); ?>" class="text-white-50 small"><?php echo htmlspecialchars($footer_email); ?></a>
          </div>
        </div>
      </div>
    </div>
  </div>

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
                  <label for="login-email" class="form-label modal-label">Email Address or Mobile</label>
                  <div class="input-group-custom">
                    <i class="bi bi-envelope icon-input"></i>
                    <input type="text" class="form-control modal-input" id="login-email" placeholder="name@example.com or mobile no."
                      required>
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <div class="d-flex justify-content-between align-items-center">
                    <label for="login-password" class="form-label modal-label">Password</label>
                    <a href="#" class="forgot-pass-link small">Forgot?</a>
                  </div>
                  <div class="input-group-custom">
                    <i class="bi bi-lock icon-input"></i>
                    <input type="password" class="form-control modal-input password-input" id="login-password"
                      placeholder="Enter password" required>
                    <i class="bi bi-eye toggle-password"></i>
                  </div>
                </div>
                <div class="mb-4 d-flex justify-content-between align-items-center form-check-custom text-start">
                  <div class="form-check m-0">
                    <input class="form-check-input custom-checkbox" type="checkbox" id="remember-me">
                    <label class="form-check-label text-muted-custom small" for="remember-me">
                      Remember me
                    </label>
                  </div>
                </div>
                <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-3" id="modal-login-submit">Sign
                  In</button>
              </form>
              <div class="social-login-separator text-center my-4">
                <span>Or sign in with</span>
              </div>
              <div class="social-login-buttons d-flex gap-3 justify-content-center">
                <a href="#" class="btn btn-social"><i class="bi bi-google"></i> Google</a>
                <a href="#" class="btn btn-social"><i class="bi bi-facebook"></i> Facebook</a>
              </div>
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
                  <label for="register-phone" class="form-label modal-label">Mobile Number</label>
                  <div class="input-group-custom">
                    <i class="bi bi-phone icon-input"></i>
                    <input type="tel" class="form-control modal-input" id="register-phone"
                      placeholder="Enter mobile number" required>
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <label for="register-password" class="form-label modal-label">Password</label>
                  <div class="input-group-custom">
                    <i class="bi bi-lock icon-input"></i>
                    <input type="password" class="form-control modal-input password-input" id="register-password"
                      placeholder="Create strong password" required>
                    <i class="bi bi-eye toggle-password"></i>
                  </div>
                </div>
                <div class="mb-4 text-start">
                  <div class="form-check">
                    <input class="form-check-input custom-checkbox" type="checkbox" id="terms-agree" required>
                    <label class="form-check-label text-muted-custom small" for="terms-agree">
                      I agree to the <a href="#" class="terms-link">Terms of Service</a> & <a href="#"
                        class="terms-link">Privacy Policy</a>
                    </label>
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

  <!-- Interactive JavaScript logic -->
  <script>
    // 1. Sticky Header scroll effect with scroll up direction hiding
    let lastScrollY = window.scrollY;
    window.addEventListener('scroll', function () {
      const body = document.querySelector('body');
      const headerEl = document.querySelector('.header');
      const currentScrollY = window.scrollY;

      if (currentScrollY > 50) {
        body.classList.add('scrolled');
      } else {
        body.classList.remove('scrolled');
      }

      // Hide header when scrolling up, show when scrolling down (or at the top)
      if (currentScrollY > lastScrollY && currentScrollY > 150) {
        // Scrolling down -> show header
        headerEl.classList.remove('header-hidden');
      } else if (currentScrollY < lastScrollY && currentScrollY > 50) {
        // Scrolling up -> hide header
        headerEl.classList.add('header-hidden');
      } else if (currentScrollY <= 50) {
        // At the top -> show header transparent
        headerEl.classList.remove('header-hidden');
      }

      lastScrollY = currentScrollY;
    });

    // 2. Submenu Toggle inside Hamburger Menu (Click toggle for mobile, desktop hover supported in CSS)
    const submenuToggles = document.querySelectorAll('.dropdown-submenu > a');
    submenuToggles.forEach(toggle => {
      toggle.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const parent = this.parentElement;
        parent.classList.toggle('show-submenu');
      });
    });

    // 4. Flash Sale Promo Countdown script
    const targetDate = new Date();
    targetDate.setDate(targetDate.getDate() + 3); // Countdown set to 3 days from current time

    function updateCountdown() {
      const now = new Date().getTime();
      const difference = targetDate - now;

      const d = Math.floor(difference / (1000 * 60 * 60 * 24));
      const h = Math.floor((difference % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
      const m = Math.floor((difference % (1000 * 60 * 60)) / (1000 * 60));
      const s = Math.floor((difference % (1000 * 60)) / 1000);

      document.getElementById('timer-days').innerText = d.toString().padStart(2, '0');
      document.getElementById('timer-hours').innerText = h.toString().padStart(2, '0');
      document.getElementById('timer-mins').innerText = m.toString().padStart(2, '0');
      document.getElementById('timer-secs').innerText = s.toString().padStart(2, '0');
    }

    updateCountdown();
    setInterval(updateCountdown, 1000);

    // 5. Booking engine date validation and min date setup
    const checkinInput = document.getElementById('checkin');
    const checkoutInput = document.getElementById('checkout');
    if (checkinInput && checkoutInput) {
      const today = new Date();
      const tzOffset = today.getTimezoneOffset() * 60000; // offset in milliseconds
      const localISODate = (new Date(today - tzOffset)).toISOString().split('T')[0];
      
      checkinInput.setAttribute('min', localISODate);
      checkoutInput.setAttribute('min', localISODate);

      checkinInput.addEventListener('change', function () {
        if (this.value) {
          checkoutInput.setAttribute('min', this.value);
          if (checkoutInput.value && checkoutInput.value <= this.value) {
            const nextDay = new Date(this.value);
            nextDay.setDate(nextDay.getDate() + 1);
            const tzOffsetNext = nextDay.getTimezoneOffset() * 60000;
            checkoutInput.value = (new Date(nextDay - tzOffsetNext)).toISOString().split('T')[0];
          }
        }
      });
    }

    document.getElementById('booking-engine-form').addEventListener('submit', function (e) {
      const checkinVal = new Date(document.getElementById('checkin').value);
      const checkoutVal = new Date(document.getElementById('checkout').value);
      const today = new Date();
      today.setHours(0,0,0,0);

      if (checkinVal < today) {
        e.preventDefault();
        alert("Check-in date cannot be in the past.");
        return;
      }
      if (checkoutVal <= checkinVal) {
        e.preventDefault();
        alert("Check-out date must be after check-in date.");
        return;
      }
    });



    // 7. Auth Modal handling: switch tab based on which button was clicked
    const authModal = document.getElementById('authModal');
    if (authModal) {
      authModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget; // Button that triggered the modal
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

    // 8. Auth Form submissions via AJAX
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
        const phone = document.getElementById('register-phone').value;
        const password = document.getElementById('register-password').value;

        const formData = new FormData();
        formData.append('name', name);
        formData.append('email', email);
        formData.append('phone', phone);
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

    // 9. About Home Gallery Slider Logic
    const galleryItems = [
      {
        image: "https://images.unsplash.com/photo-1519741497674-611481863552?q=80&w=600",
        location: "Lakeside Lawns",
        title: "Grand Weddings"
      },
      {
        image: "https://images.unsplash.com/photo-1511578314322-379afb476865?q=80&w=600",
        location: "Executive Wing",
        title: "Summits & Boardrooms"
      },
      {
        image: "https://images.unsplash.com/photo-1511795409834-ef04bbd61622?q=80&w=600",
        location: "Crystal Ballroom",
        title: "Social Banquets & Galas"
      },
      {
        image: "https://images.unsplash.com/photo-1469371670807-013ccf25f16a?q=80&w=600",
        location: "Signature Cellar",
        title: "Exclusive Dinners & Tastings"
      },
      {
        image: "https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?q=80&w=600",
        location: "Rooftop Pool Deck",
        title: "Sunset Infinity Pool"
      },
      {
        image: "https://images.unsplash.com/photo-1540555700478-4be289fbecef?q=80&w=600",
        location: "Zen Garden Spa",
        title: "Aromatherapy Massage"
      }
    ];

    let currentStartIndex = 0;
    const itemsPerPage = 4; // Show 4 aesthetic images

    function renderAboutGallery() {
      const track = document.getElementById('about-gallery-track');
      if (!track) return;

      track.innerHTML = '';

      let limit = itemsPerPage;
      if (window.innerWidth < 576) {
        limit = 1;
      } else if (window.innerWidth < 992) {
        limit = 2;
      } else if (window.innerWidth < 1200) {
        limit = 3;
      }

      for (let i = 0; i < limit; i++) {
        const itemIndex = (currentStartIndex + i) % galleryItems.length;
        const item = galleryItems[itemIndex];

        const card = document.createElement('div');
        card.className = 'about-gallery-card';
        card.innerHTML = `
          <div class="about-gallery-image-wrapper">
            <img src="${item.image}" alt="${item.title}">
          </div>
          <div class="about-gallery-card-details">
            <span class="location">${item.location}</span>
            <h5>${item.title}</h5>
            <a href="contact.php" class="details-link">See Details</a>
          </div>
        `;
        track.appendChild(card);
      }
    }

    function navigateGallery() {
      const track = document.getElementById('about-gallery-track');
      if (!track) return;

      track.style.pointerEvents = 'none';
      track.classList.add('fade-out');

      setTimeout(() => {
        currentStartIndex = (currentStartIndex + 1) % galleryItems.length;
        renderAboutGallery();
        track.classList.remove('fade-out');
        track.style.pointerEvents = 'auto';
      }, 500); // 0.5s wait/transition duration
    }

    document.getElementById('about-gallery-next')?.addEventListener('click', navigateGallery);

    // 10. Resort Tour Video Tab and Play/Pause Controller Logic
    const tourTabBtns = document.querySelectorAll('.tour-tab-btn');
    tourTabBtns.forEach(btn => {
      btn.addEventListener('click', function () {
        tourTabBtns.forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-pane-custom').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        const targetTab = this.getAttribute('data-tab');
        const targetPane = document.getElementById(`pane-${targetTab}`);
        if (targetPane) {
          targetPane.classList.add('active');
        }
      });
    });

    const btnToggleVideo = document.getElementById('btn-toggle-video');
    const tourBgVideo = document.getElementById('tour-bg-video');
    const btnVideoIcon = document.getElementById('btn-video-icon');
    const btnVideoText = document.getElementById('btn-video-text');

    if (btnToggleVideo && tourBgVideo) {
      btnToggleVideo.addEventListener('click', function () {
        if (tourBgVideo.paused) {
          tourBgVideo.play();
          btnVideoIcon.className = 'bi bi-pause-fill';
          btnVideoText.innerText = 'Pause Tour';
        } else {
          tourBgVideo.pause();
          btnVideoIcon.className = 'bi bi-play-fill';
          btnVideoText.innerText = 'Resume Tour';
        }
      });
    }

    window.addEventListener('resize', renderAboutGallery);
    renderAboutGallery();
  </script>
</body>

</html>
