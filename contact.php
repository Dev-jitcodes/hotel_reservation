<?php
// contact.php
// Public Portal Contact Us Page with inquiry handling
session_start();
require_once 'db.php';

// Handle AJAX Inquiry Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_inquiry') {
    header('Content-Type: application/json');
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Please sign in to submit an inquiry.']);
        exit;
    }
    
    $branch_id = intval($_POST['branch_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $user_id = $_SESSION['user_id'];
    
    if ($branch_id <= 0 || empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO inquiries (user_id, branch_id, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $branch_id, $subject, $message]);
        echo json_encode(['success' => true, 'message' => 'Your inquiry has been logged successfully! The concierge team at the selected branch will contact you.']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        exit;
    }
}

// Fetch all branches for dropdown list
try {
    $branches = $pdo->query("SELECT branch_id, branch_name, city, address FROM branches ORDER BY branch_id ASC")->fetchAll();
} catch (Exception $e) {
    $branches = [];
}

// Fetch homepage settings for footer and socials
$footer_about = getHomepageSetting('footer_about_text', 'Providing custom, boutique hospitality experiences in elegant modern settings. 24/7 client care, private spaces, and world-class dining choices.');
$footer_address = getHomepageSetting('footer_address', 'A108 Luxury Avenue, Sector 4, New Delhi, DL 110021');
$footer_phone = getHomepageSetting('footer_phone', '+91 98625 48565');
$footer_email = getHomepageSetting('footer_email', 'reservations@hotelhomely.com');
$social_tw = getHomepageSetting('social_twitter', '#');
$social_fb = getHomepageSetting('social_facebook', '#');
$social_ig = getHomepageSetting('social_instagram', '#');
$social_li = getHomepageSetting('social_linkedin', '#');

$quick_links = json_decode(getHomepageSetting('quick_links_json', '[]'), true);
$venues_links = json_decode(getHomepageSetting('venues_links_json', '[]'), true);
$policies_links = json_decode(getHomepageSetting('policies_links_json', '[]'), true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <title>Contact Us - Hotel Homely</title>
  <meta content="Get in touch with Hotel Homely branches. Inquire about rooms, bookings, and venues at Delhi, Mumbai, Goa, and Bangalore." name="description">
  
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
  
  <!-- Bootstrap 5 CSS & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  
  <!-- Custom stylesheet -->
  <link href="style.css" rel="stylesheet">
  <!-- Global settings script -->
  <script src="site_settings.js" defer></script>

  <style>
    /* Contact Page Styling */
    .contact-hero {
      background-image: url('https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?q=80&w=1920');
      background-size: cover;
      background-position: center;
      padding: 140px 0 80px 0;
      position: relative;
      text-align: center;
    }
    .contact-hero::before {
      content: "";
      position: absolute;
      top: 0; left: 0; right: 0; bottom: 0;
      background: rgba(15, 17, 21, 0.85);
      z-index: 1;
    }
    .contact-hero-content {
      position: relative;
      z-index: 2;
      color: #fff;
    }
    .contact-hero h1 {
      font-family: 'Playfair Display', serif;
      font-weight: 700;
      font-size: 3rem;
      letter-spacing: 1px;
    }
    .contact-hero p {
      font-size: 1.1rem;
      color: var(--accent-color);
    }

    .main-branch-card {
      background: rgba(30, 32, 35, 0.6);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      padding: 30px;
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      color: #e5e5e5;
    }

    .branch-accordion-item {
      background: rgba(30, 32, 35, 0.4);
      border: 1px solid rgba(255, 255, 255, 0.06);
      border-radius: 12px;
      margin-bottom: 12px;
      overflow: hidden;
      transition: all 0.3s ease;
    }
    .branch-accordion-header {
      padding: 18px 24px;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-weight: 600;
      color: #fff;
      font-size: 1.1rem;
      user-select: none;
      transition: background 0.3s ease;
    }
    .branch-accordion-header:hover {
      background: rgba(255, 255, 255, 0.03);
    }
    .branch-accordion-icon {
      font-size: 1.2rem;
      color: var(--accent-color);
      transition: transform 0.3s ease;
    }
    .branch-accordion-content {
      max-height: 0;
      overflow: hidden;
      padding: 0 24px;
      transition: max-height 0.3s ease, padding 0.3s ease;
      color: #c8c8c8;
      border-top: 1px solid transparent;
    }
    .branch-accordion-item.active {
      border-color: var(--accent-color);
    }
    .branch-accordion-item.active .branch-accordion-content {
      max-height: 300px;
      padding: 20px 24px;
      border-top-color: rgba(255, 255, 255, 0.05);
    }

    .inquiry-form-card {
      background: rgba(30, 32, 35, 0.6);
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 16px;
      padding: 30px;
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      color: #fff;
    }

    .inquiry-signin-callout {
      border: 1px dashed rgba(255, 255, 255, 0.15);
      border-radius: 12px;
      padding: 30px;
      text-align: center;
      background: rgba(255, 255, 255, 0.02);
    }
  </style>
</head>
<body class="index-page">

  <!-- HEADER & NAVIGATION -->
  <header id="header" class="header">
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

    <div class="branding">
      <div class="container d-flex align-items-center justify-content-between header-row">
        <!-- LEFT: Hamburger menu -->
        <div class="header-left d-flex align-items-center">
          <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <i class="bi bi-arrow-left fs-5"></i>
            <span>Back Home</span>
          </a>
        </div>

        <!-- MIDDLE: Logo -->
        <div class="header-middle">
          <a href="index.php" class="logo d-flex align-items-center text-decoration-none">
            <h1 class="sitename m-0">Hotel <span>Homely</span></h1>
          </a>
        </div>

        <!-- RIGHT: Profile/Login -->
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

          <a href="contact.php" class="contact-link active d-none d-sm-inline-block me-2">Contact Us</a>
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

  <!-- HERO SECTION -->
  <section class="contact-hero">
    <div class="contact-hero-content">
      <div class="container">
        <h1>Contact Homely Hotel</h1>
        <p>Get in Touch with Our Global Destinations & Boutiques</p>
      </div>
    </div>
  </section>

  <!-- CONTACT LAYOUT CONTAINER -->
  <main class="py-5" style="background-color: #0f1115; min-height: 50vh;">
    <div class="container py-3">
      <div class="row g-5">
        
        <!-- Left: Main Delhi Branch details & Other Branches Accordion -->
        <div class="col-lg-7">
          
          <!-- Delhi Main Branch Card -->
          <div class="main-branch-card mb-5">
            <div class="d-flex align-items-center gap-2 mb-3">
              <span class="badge bg-danger">Main Branch</span>
              <h3 class="m-0 text-white fw-bold">Hotel Homely New Delhi</h3>
            </div>
            <p class="text-white-50">Our signature boutique headquarters, delivering premium custom hospitality in the heart of Delhi's diplomatic enclave.</p>
            
            <hr class="border-secondary my-4">
            
            <div class="row g-3">
              <div class="col-sm-6">
                <h6 class="text-white fw-bold mb-1"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Location Address</h6>
                <p class="text-white-50 small">A108 Luxury Avenue, Sector 4,<br>New Delhi, DL 110021</p>
              </div>
              <div class="col-sm-6">
                <h6 class="text-white fw-bold mb-1"><i class="bi bi-telephone-fill text-danger me-2"></i>Direct Line</h6>
                <p class="text-white-50 small">+91 98625 48565<br>+91 11 4859 6200</p>
              </div>
              <div class="col-sm-6">
                <h6 class="text-white fw-bold mb-1"><i class="bi bi-envelope-fill text-danger me-2"></i>Email Support</h6>
                <p class="text-white-50 small">delhi@hotelhomely.com<br>reservations@hotelhomely.com</p>
              </div>
              <div class="col-sm-6">
                <h6 class="text-white fw-bold mb-1"><i class="bi bi-clock-fill text-danger me-2"></i>Checkin / Checkout</h6>
                <p class="text-white-50 small">Check-In: 2:00 PM<br>Check-Out: 11:00 AM</p>
              </div>
            </div>
          </div>

          <!-- Other Branches Header -->
          <h4 class="text-white fw-bold mb-3">Other Luxury Destinations</h4>
          
          <!-- Accordion Branches list -->
          <div class="accordion-container">
            
            <!-- Branch: Mumbai -->
            <div class="branch-accordion-item">
              <div class="branch-accordion-header" onclick="toggleAccordion(this)">
                <span>Mumbai Marine Drive</span>
                <i class="bi bi-plus-lg branch-accordion-icon"></i>
              </div>
              <div class="branch-accordion-content">
                <div class="row g-2">
                  <div class="col-md-6">
                    <p class="m-0 text-white-50 small"><strong>Address:</strong> Plot 42, Marine Drive, Mumbai, MH 400020</p>
                  </div>
                  <div class="col-md-6">
                    <p class="m-0 text-white-50 small"><strong>Phone:</strong> +91 99999 22222</p>
                    <p class="m-0 text-white-50 small"><strong>Email:</strong> mumbai@hotelhomely.com</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Branch: Goa -->
            <div class="branch-accordion-item">
              <div class="branch-accordion-header" onclick="toggleAccordion(this)">
                <span>Goa Candolim Beach</span>
                <i class="bi bi-plus-lg branch-accordion-icon"></i>
              </div>
              <div class="branch-accordion-content">
                <div class="row g-2">
                  <div class="col-md-6">
                    <p class="m-0 text-white-50 small"><strong>Address:</strong> Candolim Beach Road, Candolim, Goa, GA 403515</p>
                  </div>
                  <div class="col-md-6">
                    <p class="m-0 text-white-50 small"><strong>Phone:</strong> +91 99999 22222</p>
                    <p class="m-0 text-white-50 small"><strong>Email:</strong> goa@hotelhomely.com</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Branch: Bangalore -->
            <div class="branch-accordion-item">
              <div class="branch-accordion-header" onclick="toggleAccordion(this)">
                <span>Bangalore Palace Gardens</span>
                <i class="bi bi-plus-lg branch-accordion-icon"></i>
              </div>
              <div class="branch-accordion-content">
                <div class="row g-2">
                  <div class="col-md-6">
                    <p class="m-0 text-white-50 small"><strong>Address:</strong> Vasanth Nagar, Bengaluru, KA 560052</p>
                  </div>
                  <div class="col-md-6">
                    <p class="m-0 text-white-50 small"><strong>Phone:</strong> +91 99999 22222</p>
                    <p class="m-0 text-white-50 small"><strong>Email:</strong> bangalore@hotelhomely.com</p>
                  </div>
                </div>
              </div>
            </div>

          </div>

        </div>

        <!-- Right: Map embed & Inquiry form -->
        <div class="col-lg-5">
          
          <!-- Map Embed Card -->
          <div class="mb-4">
            <h5 class="text-white fw-bold mb-3"><i class="bi bi-map me-2 text-danger"></i>Delhi Main Office Map</h5>
            <!-- Responsive Map frame -->
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d28019.231267426894!2d77.1631525!3d28.59153!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390cfd280c43093b%3A0x633517c5f87b8b20!2sDiplomatic%20Enclave%2C%20Chanakyapuri%2C%20New%20Delhi%2C%20Delhi!5e0!3m2!1sen!2sin!4v1719901234567!5m2!1sen!2sin" width="100%" height="320" style="border:0; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>

          <!-- Inquiry Form Card -->
          <div class="inquiry-form-card">
            <h4 class="text-white fw-bold mb-1">Send Booking Inquiry</h4>
            <p class="text-white-50 small mb-4">Have questions about suites, custom experiences, or reservations? Message our local concierges directly.</p>

            <?php if (isset($_SESSION['user_id'])): ?>
              <!-- Logged In Form -->
              <form id="inquiryForm">
                <input type="hidden" name="action" value="submit_inquiry">
                
                <div class="mb-3">
                  <label for="branch_id" class="form-label text-white-50 small">Target Branch Destination</label>
                  <select class="form-select bg-dark text-white border-secondary py-2" id="branch_id" name="branch_id" required>
                    <option value="" disabled selected>Select branch location...</option>
                    <?php foreach ($branches as $br): ?>
                      <option value="<?php echo htmlspecialchars($br['branch_id']); ?>"><?php echo htmlspecialchars($br['branch_name'] . ' (' . $br['city'] . ')'); ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="mb-3">
                  <label for="subject" class="form-label text-white-50 small">Inquiry Subject</label>
                  <input type="text" class="form-control bg-dark text-white border-secondary py-2" id="subject" name="subject" required placeholder="e.g. Honeymoon Suite query / Room pricing">
                </div>

                <div class="mb-3">
                  <label for="message" class="form-label text-white-50 small">Message / Inquiry Details</label>
                  <textarea class="form-control bg-dark text-white border-secondary" id="message" name="message" rows="4" required placeholder="Describe your questions or specialized request details here..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary-custom w-100 py-2.5 rounded-3 fw-bold mt-2" id="inquirySubmitBtn">Submit Inquiry</button>
              </form>
            <?php else: ?>
              <!-- Not Logged In Callout -->
              <div class="inquiry-signin-callout">
                <i class="bi bi-lock-fill text-danger fs-2 d-block mb-2"></i>
                <h5 class="text-white fw-bold">Inquiries Locked</h5>
                <p class="text-white-50 small mb-3">Please sign up or log in to submit a customized concierge inquiry. This will let you track concierge replies.</p>
                <button type="button" class="btn btn-primary-custom w-100 py-2.5 rounded-3 fw-bold" data-bs-toggle="modal" data-bs-target="#authModal" data-auth-tab="login">Sign In / Register</button>
              </div>
            <?php endif; ?>
          </div>

        </div>

      </div>
    </div>
  </main>

  <!-- FOOTER -->
  <footer id="footer" class="footer border-top border-white-10">
    <div class="footer-top">
      <div class="container">
        <div class="row gy-4">

          <div class="col-lg-4 col-md-6 footer-about">
            <a href="index.php" class="logo d-flex align-items-center text-decoration-none">
              <span class="text-white fw-bold">Hotel <span class="text-danger">Homely</span></span>
            </a>
            <p class="mt-2 text-white-50"><?php echo htmlspecialchars($footer_about); ?></p>
            <div class="footer-contact pt-2 text-white-50">
              <p class="m-0"><?php echo nl2br(htmlspecialchars($footer_address)); ?></p>
              <p class="mt-2 mb-0"><strong>Phone:</strong> <span><?php echo htmlspecialchars($footer_phone); ?></span></p>
              <p class="m-0"><strong>Email:</strong> <span><?php echo htmlspecialchars($footer_email); ?></span></p>
            </div>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4 class="text-white fw-bold mb-3">Quick Links</h4>
            <ul class="list-unstyled d-flex flex-column gap-2 text-white-50 small">
              <?php foreach ($quick_links as $item): ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>" class="text-decoration-none text-white-50"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4 class="text-white fw-bold mb-3">Our Venues</h4>
            <ul class="list-unstyled d-flex flex-column gap-2 text-white-50 small">
              <?php foreach ($venues_links as $item): ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>" class="text-decoration-none text-white-50"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <div class="col-lg-2 col-md-3 footer-links">
            <h4 class="text-white fw-bold mb-3">Help & Policies</h4>
            <ul class="list-unstyled d-flex flex-column gap-2 text-white-50 small">
              <?php foreach ($policies_links as $item): ?>
                <li><a href="<?php echo htmlspecialchars($item['url']); ?>" class="text-decoration-none text-white-50"><?php echo htmlspecialchars($item['label']); ?></a></li>
              <?php endforeach; ?>
            </ul>
          </div>

        </div>
      </div>
    </div>

    <div class="copyright py-4 text-center border-top border-white-10 text-white-50 small">
      <div class="container">
        <p class="m-0">© Copyright <strong><span>Hotel Homely</span></strong>. All Rights Reserved</p>
      </div>
    </div>
  </footer>

  <!-- AUTH MODAL -->
  <div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content auth-modal-content">
        <div class="modal-header border-0 pb-0">
          <ul class="nav nav-pills w-100 justify-content-center gap-2" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
              <button class="nav-link active py-2.5 px-4 rounded-3" id="login-tab" data-bs-toggle="pill"
                data-bs-target="#pills-login" type="button" role="tab" aria-controls="pills-login"
                aria-selected="true">Login</button>
            </li>
            <li class="nav-item" role="presentation">
              <button class="nav-link py-2.5 px-4 rounded-3" id="register-tab" data-bs-toggle="pill"
                data-bs-target="#pills-register" type="button" role="tab" aria-controls="pills-register"
                aria-selected="false">Register</button>
            </li>
          </ul>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body p-4">
          <div class="tab-content" id="pills-tabContent">
            <!-- Login pane -->
            <div class="tab-pane fade show active" id="pills-login" role="tabpanel" aria-labelledby="login-tab"
              tabindex="0">
              <form id="modal-login-form">
                <div class="mb-3 text-start">
                  <label for="login-email" class="form-label modal-label">Email Address</label>
                  <div class="input-group-custom">
                    <i class="bi bi-envelope icon-input"></i>
                    <input type="email" class="form-control modal-input" id="login-email"
                      placeholder="name@example.com" required autocomplete="email">
                  </div>
                </div>
                <div class="mb-4 text-start">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="login-password" class="form-label modal-label mb-0">Password</label>
                  </div>
                  <div class="input-group-custom">
                    <i class="bi bi-lock icon-input"></i>
                    <input type="password" class="form-control modal-input" id="login-password"
                      placeholder="Enter password" required autocomplete="current-password">
                  </div>
                </div>
                <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-3"
                  id="modal-login-submit">Sign In</button>
              </form>
            </div>
            
            <!-- Register pane -->
            <div class="tab-pane fade" id="pills-register" role="tabpanel" aria-labelledby="register-tab" tabindex="0">
              <form id="modal-register-form">
                <div class="mb-3 text-start">
                  <label for="register-name" class="form-label modal-label">Full Name</label>
                  <div class="input-group-custom">
                    <i class="bi bi-person icon-input"></i>
                    <input type="text" class="form-control modal-input" id="register-name"
                      placeholder="e.g. John Doe" required autocomplete="name">
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <label for="register-email" class="form-label modal-label">Email Address</label>
                  <div class="input-group-custom">
                    <i class="bi bi-envelope icon-input"></i>
                    <input type="email" class="form-control modal-input" id="register-email"
                      placeholder="name@example.com" required autocomplete="email">
                  </div>
                </div>
                <div class="mb-3 text-start">
                  <label for="register-password" class="form-label modal-label">Password</label>
                  <div class="input-group-custom">
                    <i class="bi bi-lock icon-input"></i>
                    <input type="password" class="form-control modal-input" id="register-password"
                      placeholder="Create strong password" required autocomplete="new-password">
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

  <!-- Bootstrap 5 Bundle JS & Auth Modal scripts -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
    integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
    crossorigin="anonymous"></script>

  <script>
    // Header scrolled effect
    window.addEventListener('scroll', function () {
      const body = document.querySelector('body');
      if (window.scrollY > 20) {
        body.classList.add('scrolled');
      } else {
        body.classList.remove('scrolled');
      }
    });

    // Toggle Accordion function
    function toggleAccordion(headerEl) {
      const itemEl = headerEl.parentElement;
      const iconEl = headerEl.querySelector('.branch-accordion-icon');
      const allItems = document.querySelectorAll('.branch-accordion-item');
      
      const isActive = itemEl.classList.contains('active');
      
      // Close all accordion items
      allItems.forEach(item => {
        item.classList.remove('active');
        const icon = item.querySelector('.branch-accordion-icon');
        if (icon) {
          icon.classList.remove('bi-dash-lg');
          icon.classList.add('bi-plus-lg');
        }
      });
      
      // If clicked item wasn't active, open it
      if (!isActive) {
        itemEl.classList.add('active');
        iconEl.classList.remove('bi-plus-lg');
        iconEl.classList.add('bi-dash-lg');
      }
    }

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

    // AJAX Inquiry submission handling
    const inquiryForm = document.getElementById('inquiryForm');
    if (inquiryForm) {
      inquiryForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const branchId = document.getElementById('branch_id').value;
        const subject = document.getElementById('subject').value;
        const message = document.getElementById('message').value;
        const submitBtn = document.getElementById('inquirySubmitBtn');

        submitBtn.disabled = true;
        submitBtn.innerText = "Sending Inquiry...";

        const formData = new FormData();
        formData.append('action', 'submit_inquiry');
        formData.append('branch_id', branchId);
        formData.append('subject', subject);
        formData.append('message', message);

        fetch('contact.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          alert(data.message);
          if (data.success) {
            inquiryForm.reset();
          }
        })
        .catch(err => {
          console.error(err);
          alert('An error occurred while submitting your inquiry.');
        })
        .finally(() => {
          submitBtn.disabled = false;
          submitBtn.innerText = "Submit Inquiry";
        });
      });
    }
  </script>
</body>
</html>
