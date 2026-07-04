<?php
// db_seed.php
// Script to seed the homely database with sample data

require_once 'db.php';

try {
    // Clear existing data to ensure a clean seed (since they are currently empty, or for resetting)
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $pdo->exec("TRUNCATE TABLE bookings;");
    $pdo->exec("TRUNCATE TABLE staff;");
    $pdo->exec("TRUNCATE TABLE users;");
    $pdo->exec("TRUNCATE TABLE rooms;");
    $pdo->exec("TRUNCATE TABLE branches;");
    $pdo->exec("TRUNCATE TABLE hotels;");
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Existing tables cleared successfully.<br>";

    // 1. Seed Hotels
    $stmt = $pdo->prepare("INSERT INTO hotels (hotel_id, name, description) VALUES (?, ?, ?)");
    $stmt->execute([1, "Hotel Homely", "Luxury Redefined Boutique Hotel & Suites offering custom hospitality experiences in central metropolitan areas."]);
    $stmt->execute([2, "Homely Resort", "Premium wellness resort by nature's finest landscapes, featuring custom treatments and oceanfront views."]);
    echo "Hotels seeded successfully.<br>";

    // 2. Seed Branches
    $stmt = $pdo->prepare("INSERT INTO branches (branch_id, hotel_id, branch_name, city, address, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?)");
    // Delhi
    $stmt->execute([1, 1, "New Delhi Diplomatic Enclave", "New Delhi", "A108 Luxury Avenue, Sector 4, New Delhi, DL 110021", 28.59000000, 77.20000000]);
    // Mumbai
    $stmt->execute([2, 1, "Mumbai Marine Drive", "Mumbai", "Plot 42, Marine Drive, Mumbai, MH 400020", 18.94000000, 72.82000000]);
    // Bangalore
    $stmt->execute([3, 2, "Bangalore Palace Gardens", "Bangalore", "Vasanth Nagar, Bengaluru, KA 560052", 12.99000000, 77.59000000]);
    // Goa
    $stmt->execute([4, 2, "Goa Candolim Beach", "Goa", "Candolim Beach Road, Candolim, Goa, GA 403515", 15.52000000, 73.76000000]);
    echo "Branches seeded successfully.<br>";

    // 3. Seed Rooms
    $stmt = $pdo->prepare("INSERT INTO rooms (branch_id, room_number, room_type, price_per_night, status) VALUES (?, ?, ?, ?, ?)");
    
    // Branch 1 (New Delhi) Rooms
    $rooms = [
        [1, "101", "Deluxe Garden Suite", 199.00, "Available"],
        [1, "201", "Executive Business Suite", 379.00, "Available"],
        [1, "301", "Family Connected Suite", 459.00, "Available"],
        [1, "401", "Wellness Spa Suite", 529.00, "Available"],
        [1, "P01", "Royal Ocean Penthouse", 899.00, "Available"],
        [1, "102", "Standard Room", 149.00, "Available"],
        [1, "103", "Superior King", 219.00, "Available"],
        [1, "202", "Junior Suite", 299.00, "Available"],
        [1, "302", "Premium Suite", 429.00, "Available"],
        [1, "P02", "Presidential King", 799.00, "Available"],
        [1, "104", "Standard Room", 149.00, "Maintenance"]
    ];

    // Branch 2 (Mumbai) Rooms
    $rooms = array_merge($rooms, [
        [2, "M101", "Deluxe Garden Suite", 229.00, "Available"],
        [2, "M201", "Executive Business Suite", 399.00, "Available"],
        [2, "M501", "Royal Ocean Penthouse", 999.00, "Available"],
        [2, "M102", "Standard Room", 169.00, "Available"],
        [2, "M103", "Superior King", 249.00, "Available"]
    ]);

    // Branch 3 (Bangalore) Rooms
    $rooms = array_merge($rooms, [
        [3, "B101", "Deluxe Garden Suite", 189.00, "Available"],
        [3, "B201", "Executive Business Suite", 359.00, "Available"],
        [3, "B102", "Standard Room", 139.00, "Available"],
        [3, "B103", "Superior King", 209.00, "Available"],
        [3, "B301", "Premium Suite", 409.00, "Available"]
    ]);

    // Branch 4 (Goa) Rooms
    $rooms = array_merge($rooms, [
        [4, "G101", "Deluxe Garden Suite", 249.00, "Available"],
        [4, "G201", "Wellness Spa Suite", 589.00, "Available"],
        [4, "G301", "Family Connected Suite", 499.00, "Available"],
        [4, "G102", "Standard Room", 179.00, "Available"],
        [4, "G401", "Royal Ocean Penthouse", 1099.00, "Available"]
    ]);

    foreach ($rooms as $room) {
        $stmt->execute($room);
    }
    echo "Rooms seeded successfully.<br>";

    // 4. Seed Users & staff into the users table
    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, role_type, password, phone, branch_id, staff_id, branch_name, assigned_admin_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    // Seed Customers (Users)
    $stmt->execute([
        "Hriday", 
        "Adhikari", 
        "ha@gmail.com",
        "user", 
        password_hash("password123", PASSWORD_BCRYPT), 
        "+91 9876543210",
        null, null, null, null
    ]);
    $stmt->execute([
        "Samrat", 
        "Chowdhury", 
        "sc@example.com", 
        "user",
        password_hash("password123", PASSWORD_BCRYPT), 
        "+91 9999988888",
        null, null, null, null
    ]);
    
    // Seed Super Admin
    $stmt->execute([
        "Admin",
        "Director2",
        "admin@hh.com",
        "super_admin",
        password_hash("123456", PASSWORD_BCRYPT),
        "+91 1111111111",
        null,
        "STF001",
        null,
        null
    ]);

    // Seed Delhi Branch Admin - Plaintext Password
    $stmt->execute([
        "Delhi",
        "Branch Admin",
        "delhi_admin@hh.com",
        "branch_admin",
        "branch123",
        "+91 9999911111",
        1,
        "STF002",
        "New Delhi Diplomatic Enclave",
        null
    ]);
    $delhi_admin_id = $pdo->lastInsertId();

    // Seed Mumbai Branch Admin - Plaintext Password
    $stmt->execute([
        "Mumbai",
        "Branch Admin",
        "mumbai_admin@hh.com",
        "branch_admin",
        "branch123",
        "+91 9999922222",
        2,
        "STF003",
        "Mumbai Marine Drive",
        null
    ]);
    $mumbai_admin_id = $pdo->lastInsertId();

    // Seed Bengaluru Branch Admin - Plaintext Password
    $stmt->execute([
        "Bengaluru",
        "Branch Admin",
        "bengaluru_admin@hh.com",
        "branch_admin",
        "branch123",
        "+91 9999922222",
        3,
        "STF004",
        "Bengaluru Palace Gardens",
        null
    ]);
    $bengaluru_admin_id = $pdo->lastInsertId();

    // Seed Goa Branch Admin - Plaintext Password
    $stmt->execute([
        "Goa",
        "Branch Admin",
        "goa_admin@hh.com",
        "branch_admin",
        "branch123",
        "+91 9999922222",
        4,
        "STF005",
        "Goa Candolim Beach",
        null
    ]);
    $goa_admin_id = $pdo->lastInsertId();

    // Seed Receptionist at New Delhi branch (assigned under Delhi Branch Admin)
    $stmt->execute([
        "Delhi",
        "Receptionist",
        "receptionist@hotelhomely.com",
        "receptionist",
        password_hash("staff123", PASSWORD_BCRYPT),
        "+91 9999933333",
        1,
        "STF006",
        "New Delhi Diplomatic Enclave",
        $delhi_admin_id
    ]);

    // Seed Receptionist at Mumbai branch (assigned under Mumbai Branch Admin)
    $stmt->execute([
        "Mumbai",
        "Receptionist",
        "mumbai_receptionist@hotelhomely.com",
        "receptionist",
        password_hash("staff123", PASSWORD_BCRYPT),
        "+91 9999944444",
        2,
        "STF007",
        "Mumbai Marine Drive",
        $mumbai_admin_id
    ]);

    // Seed Receptionist at Bengaluru branch (assigned under Bengaluru Branch Admin)
    $stmt->execute([
        "Bengaluru",
        "Receptionist",
        "bengaluru_receptionist@hh.com",
        "receptionist",
        password_hash("staff123", PASSWORD_BCRYPT),
        "+91 9999944444",
        3,
        "STF008",
        "Bengaluru Palace Gardens",
        $bengaluru_admin_id
    ]);

    // Seed Receptionist at Goa branch (assigned under Goa Branch Admin)
    $stmt->execute([
        "Goa",
        "Receptionist",
        "goa_receptionist@hh.com",
        "receptionist",
        password_hash("staff123", PASSWORD_BCRYPT),
        "+91 9999944444",
        4,
        "STF009",
        "Goa Candolim Beach",
        $goa_admin_id
    ]);

    // Seed Attendant at Delhi branch (assigned under Delhi Branch Admin)
    $stmt->execute([
        "Delhi",
        "Attendant",
        "attendant@hotelhomely.com",
        "attendant (housekeeping/etc)",
        password_hash("staff123", PASSWORD_BCRYPT),
        "+91 9999955555",
        1,
        "STF010",
        "New Delhi Diplomatic Enclave",
        $delhi_admin_id
    ]);

    // Seed Other Staff at Delhi branch (assigned under Delhi Branch Admin)
    $stmt->execute([
        "Delhi",
        "Gardener",
        "gardener@hotelhomely.com",
        "other_staff",
        password_hash("staff123", PASSWORD_BCRYPT),
        "+91 9999966666",
        1,
        "STF011",
        "New Delhi Diplomatic Enclave",
        $delhi_admin_id
    ]);

    echo "Customers, Admins, and Staff seeded successfully in users table.<br>";
    echo "<strong>Database successfully seeded!</strong>";

} catch (Exception $e) {
    echo "Error during database seeding: " . $e->getMessage();
}
?>
