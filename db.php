<?php
// db.php
// Database connection configuration

// Prevent session conflicts: automatic destruction on page load is disabled.
// Sessions will only be destroyed upon a successful login in either portal.

$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'homely';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';
$port = getenv('DB_PORT') ?: '3306';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
     
     // 1. Initialize hotels table
     $pdo->exec("CREATE TABLE IF NOT EXISTS hotels (
         hotel_id INT AUTO_INCREMENT PRIMARY KEY,
         name VARCHAR(255) NOT NULL,
         description TEXT NOT NULL
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

     // 2. Initialize branches table
     $pdo->exec("CREATE TABLE IF NOT EXISTS branches (
         branch_id INT AUTO_INCREMENT PRIMARY KEY,
         hotel_id INT NOT NULL,
         branch_name VARCHAR(255) NOT NULL,
         city VARCHAR(100) NOT NULL,
         address TEXT NOT NULL,
         latitude DECIMAL(10,8) NULL DEFAULT NULL,
         longitude DECIMAL(11,8) NULL DEFAULT NULL,
         upi_id VARCHAR(100) NULL DEFAULT NULL,
         qr_code_url VARCHAR(255) NULL DEFAULT NULL,
         FOREIGN KEY (hotel_id) REFERENCES hotels(hotel_id) ON DELETE CASCADE
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

     // 3. Initialize rooms table
     $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
         room_id INT AUTO_INCREMENT PRIMARY KEY,
         branch_id INT NOT NULL,
         room_number VARCHAR(50) NOT NULL,
         room_type VARCHAR(100) NOT NULL,
         price_per_night DECIMAL(10,2) NOT NULL,
         status ENUM('Available','Maintenance','Occupied') DEFAULT 'Available',
         image_url VARCHAR(500) NULL DEFAULT NULL,
         description TEXT NULL DEFAULT NULL,
         bed_type VARCHAR(255) NULL DEFAULT NULL,
         view_type VARCHAR(255) NULL DEFAULT NULL,
         room_size VARCHAR(255) NULL DEFAULT NULL,
         max_guests VARCHAR(255) NULL DEFAULT NULL,
         images_json TEXT NULL DEFAULT NULL,
         amenities_json TEXT NULL DEFAULT NULL,
         FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE CASCADE
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

     // 4. Initialize users table
     $pdo->exec("CREATE TABLE IF NOT EXISTS users (
         user_id INT AUTO_INCREMENT PRIMARY KEY,
         first_name VARCHAR(100) NOT NULL,
         last_name VARCHAR(100) NOT NULL,
         email VARCHAR(150) NOT NULL UNIQUE,
         role_type ENUM('super_admin','branch_admin','receptionist','attendant (housekeeping/etc)','other_staff','user') DEFAULT 'user',
         password VARCHAR(255) NOT NULL,
         phone VARCHAR(20) NULL DEFAULT NULL,
         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
         branch_id INT NULL DEFAULT NULL,
         staff_id VARCHAR(50) NULL DEFAULT NULL,
         branch_name VARCHAR(255) NULL DEFAULT NULL,
         assigned_admin_id INT NULL DEFAULT NULL,
         FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE SET NULL,
         FOREIGN KEY (assigned_admin_id) REFERENCES users(user_id) ON DELETE SET NULL
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

     // 5. Initialize bookings table
     $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
         booking_id INT AUTO_INCREMENT PRIMARY KEY,
         user_id INT NOT NULL,
         room_id INT NOT NULL,
         check_in_date DATE NOT NULL,
         check_out_date DATE NOT NULL,
         total_price DECIMAL(10,2) NOT NULL,
         booking_status ENUM('Confirmed','Pending','Cancelled','Checked_In','Checked_Out') DEFAULT 'Pending',
         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
         guest_name VARCHAR(255) NULL DEFAULT NULL,
         guest_email VARCHAR(255) NULL DEFAULT NULL,
         guest_phone VARCHAR(50) NULL DEFAULT NULL,
         special_requests TEXT NULL DEFAULT NULL,
         payment_method VARCHAR(50) DEFAULT 'Card',
         payment_status VARCHAR(50) DEFAULT 'Pending',
         FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
         FOREIGN KEY (room_id) REFERENCES rooms(room_id) ON DELETE CASCADE
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

     // 6. Initialize inquiries table
     $pdo->exec("CREATE TABLE IF NOT EXISTS inquiries (
         inquiry_id INT AUTO_INCREMENT PRIMARY KEY,
         user_id INT NULL,
         branch_id INT NOT NULL,
         subject VARCHAR(255),
         message TEXT,
         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
         FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
         FOREIGN KEY (branch_id) REFERENCES branches(branch_id) ON DELETE CASCADE
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// Room specification and image helpers
function getRoomImages($room_type) {
    $type = strtolower($room_type);
    
    $penthouse = [
        'https://images.unsplash.com/photo-1582719508461-905c673771fd?q=80&w=800',
        'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?q=80&w=800',
        'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?q=80&w=800',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?q=80&w=800'
    ];
    
    $spa = [
        'https://images.unsplash.com/photo-1591088398332-8a7791972843?q=80&w=800',
        'https://images.unsplash.com/photo-1540555700478-4be289fbecef?q=80&w=800',
        'https://images.unsplash.com/photo-1600334129128-685c5582fd35?q=80&w=800',
        'https://images.unsplash.com/photo-1512290923902-8a9f81dc236c?q=80&w=800'
    ];
    
    $family = [
        'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?q=80&w=800',
        'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?q=80&w=800',
        'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800',
        'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?q=80&w=800'
    ];
    
    $business = [
        'https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=800',
        'https://images.unsplash.com/photo-1596394516093-501ba68a0ba6?q=80&w=800',
        'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800',
        'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800'
    ];
    
    $garden = [
        'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800',
        'https://images.unsplash.com/photo-1611891404724-5f9924f3cd78?q=80&w=800',
        'https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?q=80&w=800'
    ];

    $superior = [
        'https://images.unsplash.com/photo-1596394516093-501ba68a0ba6?q=80&w=800',
        'https://images.unsplash.com/photo-1505691938895-1758d7feb511?q=80&w=800',
        'https://images.unsplash.com/photo-1618773928121-c32242e63f39?q=80&w=800',
        'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?q=80&w=800'
    ];

    $junior = [
        'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?q=80&w=800',
        'https://images.unsplash.com/photo-1590490360182-c33d57733427?q=80&w=800',
        'https://images.unsplash.com/photo-1611891404724-5f9924f3cd78?q=80&w=800',
        'https://images.unsplash.com/photo-1566665797739-1674de7a421a?q=80&w=800'
    ];

    $presidential = [
        'https://images.unsplash.com/photo-1590490359683-658d3d23f972?q=80&w=800',
        'https://images.unsplash.com/photo-1582719508461-905c673771fd?q=80&w=800',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?q=80&w=800',
        'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?q=80&w=800'
    ];

    if (strpos($type, 'penthouse') !== false) {
        return $penthouse;
    } elseif (strpos($type, 'spa') !== false) {
        return $spa;
    } elseif (strpos($type, 'family') !== false) {
        return $family;
    } elseif (strpos($type, 'business') !== false || strpos($type, 'executive') !== false) {
        return $business;
    } elseif (strpos($type, 'garden') !== false || strpos($type, 'deluxe') !== false) {
        return $garden;
    } elseif (strpos($type, 'superior') !== false) {
        return $superior;
    } elseif (strpos($type, 'junior') !== false) {
        return $junior;
    } elseif (strpos($type, 'presidential') !== false) {
        return $presidential;
    }
    
    // Default fallback
    return $superior;
}

function getRoomFeatures($room_type) {
    $type = strtolower($room_type);
    
    $features = [
        'bed' => '1 King Size Bed',
        'view' => 'City View',
        'size' => '350 sq ft',
        'max_guests' => '2 Adults',
        'description' => 'A comfortable and stylish space designed for relaxation and peaceful stays.'
    ];

    if (strpos($type, 'penthouse') !== false) {
        $features['bed'] = '2 Presidential King Beds';
        $features['view'] = 'Panoramic Ocean & Skyline View';
        $features['size'] = '1,500 sq ft';
        $features['max_guests'] = '6 Guests';
        $features['description'] = 'Indulge in ultimate luxury with our signature Penthouse suite, featuring private terrace access, towering floor-to-ceiling windows, and customized bespoke dining services.';
    } elseif (strpos($type, 'spa') !== false) {
        $features['bed'] = '1 Custom Spa King Bed';
        $features['view'] = 'Tranquil Lotus Garden View';
        $features['size'] = '650 sq ft';
        $features['max_guests'] = '2 Adults';
        $features['description'] = 'Unwind in a wellness-focused oasis equipped with an in-suite aromatherapy Jacuzzi, rainfall showers, wellness teas, and priority spa booking privileges.';
    } elseif (strpos($type, 'family') !== false) {
        $features['bed'] = '2 Queen Beds & 1 Sofa Bed';
        $features['view'] = 'Poolside & Garden View';
        $features['size'] = '800 sq ft';
        $features['max_guests'] = '4 Adults, 2 Children';
        $features['description'] = 'Perfectly designed for family comfort, offering interconnected living areas, a dedicated kid-friendly dynamic media hub, and direct access to resort gardens.';
    } elseif (strpos($type, 'business') !== false || strpos($type, 'executive') !== false) {
        $features['bed'] = '1 Ergonomic King Bed';
        $features['view'] = 'High-rise Executive Business View';
        $features['size'] = '550 sq ft';
        $features['max_guests'] = '2 Adults';
        $features['description'] = 'Specially tailored for business professionals, presenting a dedicated workstation, high-speed secure Wi-Fi, executive lounge entry, and complimentary meeting spaces.';
    } elseif (strpos($type, 'garden') !== false || strpos($type, 'deluxe') !== false) {
        $features['bed'] = '1 Luxury King Bed';
        $features['view'] = 'Lush Botanical Garden View';
        $features['size'] = '450 sq ft';
        $features['max_guests'] = '2 Adults';
        $features['description'] = 'Enjoy standard luxury with a private garden veranda, premium bedding, and a calming interior color palette tailored for serene retreats.';
    } elseif (strpos($type, 'superior') !== false) {
        $features['bed'] = '1 Superior King Bed';
        $features['view'] = 'Scenic Courtyard View';
        $features['size'] = '400 sq ft';
        $features['max_guests'] = '2 Adults';
        $features['description'] = 'A refined room presenting modern custom fittings, premium sheets, and custom smart ambient lighting setups.';
    } elseif (strpos($type, 'junior') !== false) {
        $features['bed'] = '1 King Bed & 1 Daybed';
        $features['view'] = 'Partial Sea / Skyline View';
        $features['size'] = '500 sq ft';
        $features['max_guests'] = '3 Guests';
        $features['description'] = 'Combining studio comfort with hotel utility, featuring a cozy seating corner, stylish daybed, and personalized dynamic minibar options.';
    } elseif (strpos($type, 'presidential') !== false) {
        $features['bed'] = '1 Royal King Bed';
        $features['view'] = 'Exclusive Waterfront / City View';
        $features['size'] = '1,200 sq ft';
        $features['max_guests'] = '4 Guests';
        $features['description'] = 'Live like royalty. Our Presidential Suite is designed with custom Italian marble floors, formal living and dining salons, and 24/7 dedicated private butler support.';
    }

    return $features;
}

function getRoomAmenitiesDetails($room_type) {
    $type = strtolower($room_type);
    
    // Core baseline amenities
    $amenities = [
        ['icon' => 'bi-wifi', 'label' => 'Complimentary High-speed Wi-Fi'],
        ['icon' => 'bi-wind', 'label' => 'Climate Control AC'],
        ['icon' => 'bi-tv', 'label' => '55" 4K Smart TV with Streaming Support'],
        ['icon' => 'bi-safe', 'label' => 'In-room Security Safe'],
        ['icon' => 'bi-cup-hot', 'label' => 'Espresso Machine & Premium Tea set']
    ];

    if (strpos($type, 'penthouse') !== false || strpos($type, 'presidential') !== false) {
        $amenities[] = ['icon' => 'bi-bell', 'label' => '24/7 Dedicated Butler Service'];
        $amenities[] = ['icon' => 'bi-briefcase', 'label' => 'Luxury Bathrobe & Designer Slippers'];
        $amenities[] = ['icon' => 'bi-water', 'label' => 'Private Heated Terrace Pool'];
        $amenities[] = ['icon' => 'bi-shield-check', 'label' => 'VIP Airport Concierge Pick-up'];
    } elseif (strpos($type, 'spa') !== false) {
        $amenities[] = ['icon' => 'bi-flower1', 'label' => 'In-room Aromatherapy Jacuzzi Bath'];
        $amenities[] = ['icon' => 'bi-heart', 'label' => 'Complimentary Resort Spa Entrance Passes'];
        $amenities[] = ['icon' => 'bi-emoji-smile', 'label' => 'Selected Essential Oil Diffusers'];
    } elseif (strpos($type, 'business') !== false || strpos($type, 'executive') !== false) {
        $amenities[] = ['icon' => 'bi-journal-check', 'label' => 'Executive Lounge Access (Happy Hours)'];
        $amenities[] = ['icon' => 'bi-printer', 'label' => 'Wireless Print & Business Desk Hub'];
        $amenities[] = ['icon' => 'bi-suit-spade', 'label' => 'Complimentary Suit Pressing Service'];
    } else {
        $amenities[] = ['icon' => 'bi-cup', 'label' => 'Stocked Refreshment Minibar'];
        $amenities[] = ['icon' => 'bi-headset', 'label' => '24/7 Room Service & Reception Help'];
    }

    return $amenities;
}

// Run Rooms table schema migration and populate existing rooms with default helper data
try {
    $check_col = $pdo->query("SHOW COLUMNS FROM rooms LIKE 'description'")->fetch();
    if (!$check_col) {
        $pdo->exec("ALTER TABLE rooms ADD COLUMN description TEXT NULL;");
        $pdo->exec("ALTER TABLE rooms ADD COLUMN bed_type VARCHAR(255) NULL;");
        $pdo->exec("ALTER TABLE rooms ADD COLUMN view_type VARCHAR(255) NULL;");
        $pdo->exec("ALTER TABLE rooms ADD COLUMN room_size VARCHAR(255) NULL;");
        $pdo->exec("ALTER TABLE rooms ADD COLUMN max_guests VARCHAR(255) NULL;");
        $pdo->exec("ALTER TABLE rooms ADD COLUMN images_json TEXT NULL;");
        $pdo->exec("ALTER TABLE rooms ADD COLUMN amenities_json TEXT NULL;");
        
        $all_rooms = $pdo->query("SELECT * FROM rooms")->fetchAll();
        foreach ($all_rooms as $r) {
            $features = getRoomFeatures($r['room_type']);
            $images = getRoomImages($r['room_type']);
            $amenities = getRoomAmenitiesDetails($r['room_type']);
            
            $up_stmt = $pdo->prepare("UPDATE rooms SET 
                description = ?, 
                bed_type = ?, 
                view_type = ?, 
                room_size = ?, 
                max_guests = ?, 
                images_json = ?, 
                amenities_json = ? 
                WHERE room_id = ?");
            $up_stmt->execute([
                $features['description'],
                $features['bed'],
                $features['view'],
                $features['size'],
                $features['max_guests'],
                json_encode($images),
                json_encode($amenities),
                $r['room_id']
            ]);
        }
    }
} catch (Exception $e) {
    error_log("Rooms table migration failed: " . $e->getMessage());
}

// Run Homepage settings table migration and default seeding
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS homepage_settings (
        setting_key VARCHAR(255) PRIMARY KEY,
        setting_value TEXT NULL
    );");
    
    $check_settings = $pdo->query("SELECT COUNT(*) FROM homepage_settings")->fetchColumn();
    if ($check_settings == 0) {
        $defaults = [
            'search_bar_title' => 'Find Your Sanctuary',
            'search_bar_subtitle' => 'Experience Luxury Redefined Boutique Hotel & Suites',
            'about_title' => 'Our Story: A Sanctuary of Tailored Hospitality',
            'about_subtitle' => 'Unmatched Boutique Experience',
            'about_content' => 'For over two decades, Hotel Homely has defined central metropolitan luxury. Combining regional architectural styles with bespoke client-care services, we cater to guests seeking absolute peace and personalized premium hospitality.',
            'about_button_text' => 'Inquire Details',
            'about_button_url' => 'contact.php',
            'rooms_title' => 'Luxury Suites & Rooms',
            'rooms_subtitle' => 'Handpicked premium accommodations across our premier branches.',
            'virtual_tour_title' => 'All Around Virtual Tour',
            'virtual_tour_subtitle' => 'Experience our premium suites and world-class lounges virtually.',
            'virtual_tour_video_url' => 'https://vjs.zencdn.net/v/oceans.mp4',
            'amenities_title' => 'World Class Amenities',
            'amenities_subtitle' => 'Curated custom services and facilities to elevate your luxury stay.',
            'testimonials_title' => 'Client Testimonials',
            'testimonials_subtitle' => 'Hear feedback from our satisfied guests across destinations.',
            'packages_title' => 'Special Packages & Offers',
            'packages_subtitle' => 'Exclusive hand-tailored deals curated for your perfect getaway.',
            'flash_sale_title' => 'Claim Your Limited Time Flash Deal',
            'flash_sale_subtitle' => 'Enjoy 40% exclusive booking discounts on select family and spa penthouses if booked within the next 48 hours.',
            'flash_sale_button_text' => 'Claim Flash Deal',
            'flash_sale_button_url' => 'contact.php',
            'footer_about_text' => 'Providing custom, boutique hospitality experiences in elegant modern settings. 24/7 client care, private spaces, and world-class dining choices.',
            'footer_address' => 'A108 Luxury Avenue, Sector 4, New Delhi, DL 110021',
            'footer_phone' => '+91 98625 48565',
            'footer_email' => 'reservations@hotelhomely.com',
            'social_twitter' => '#',
            'social_facebook' => '#',
            'social_instagram' => '#',
            'social_linkedin' => '#',
            'testimonials_json' => json_encode([
                ['name' => 'Aravind Swamy', 'role' => 'Executive Traveler', 'message' => 'The Business Suite in Mumbai was pristine. Fast internet, secure workspaces, and excellent service.', 'rating' => 5],
                ['name' => 'Meera Nair', 'role' => 'Family Vacationer', 'message' => 'The Family Suite in Delhi was wonderful for our kids. Very spacious and immediate garden access.', 'rating' => 5],
                ['name' => 'Kabir Sen', 'role' => 'Wellness Guest', 'message' => 'Goa Wellness Spa Suite was absolute heaven. Loved the in-room jacuzzi and aromatherapy.', 'rating' => 5]
            ]),
            'menu_links_json' => json_encode([
                ['label' => 'Home Gateway', 'url' => '#hotel-hero'],
                ['label' => 'About Story', 'url' => '#about-home'],
                ['label' => 'Suites and Rooms', 'url' => '#rooms-showcase'],
                ['label' => 'Virtual Tour', 'url' => '#resort-tour-video'],
                ['label' => 'World Amenities', 'url' => '#amenities-cards'],
                ['label' => 'Testimonials', 'url' => '#testimonials'],
                ['label' => 'Seasonal Deals', 'url' => '#offer-cards']
            ]),
            'quick_links_json' => json_encode([
                ['label' => 'Home Gateway', 'url' => '#hotel-hero'],
                ['label' => 'About Story', 'url' => '#about-home'],
                ['label' => 'Suites & Rooms', 'url' => '#rooms-showcase'],
                ['label' => 'World Amenities', 'url' => '#amenities-cards'],
                ['label' => 'Seasonal Deals', 'url' => '#offer-cards']
            ]),
            'venues_links_json' => json_encode([
                ['label' => 'Crystal Ballroom', 'url' => '#about-home'],
                ['label' => 'Lakeside Weddings', 'url' => '#about-home'],
                ['label' => 'VIP Boardrooms', 'url' => '#about-home'],
                ['label' => 'Wine Cellar Tasting', 'url' => '#about-home'],
                ['label' => 'Rooftop Infinity Deck', 'url' => '#amenities-cards']
            ]),
            'policies_links_json' => json_encode([
                ['label' => 'Help & Support FAQs', 'url' => '#'],
                ['label' => 'Cancellation Policies', 'url' => '#'],
                ['label' => 'Check-in Guides', 'url' => '#'],
                ['label' => 'Privacy Standard', 'url' => '#'],
                ['label' => 'Local Branch Map', 'url' => '#']
            ])
        ];
        
        $ins_stmt = $pdo->prepare("INSERT INTO homepage_settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($defaults as $k => $v) {
            $ins_stmt->execute([$k, $v]);
        }
    }
} catch (Exception $e) {
    error_log("Homepage settings migration failed: " . $e->getMessage());
}

// Helper to fetch homepage settings
function getHomepageSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM homepage_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}
?>
