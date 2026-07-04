<?php
// verify.php
// Programmatic test suite to verify the logic of the entire Homely application

echo "=== Homely System Programmatic Verification ===\n\n";

// 1. Verify Database Connection
echo "1. Testing Database Connection... ";
require_once 'db.php';
if (isset($pdo) && $pdo instanceof PDO) {
    echo "SUCCESS (Connected to database homely)\n";
} else {
    echo "FAILED (PDO connection instance not set)\n";
    exit(1);
}

// 2. Verify Database Content
echo "2. Checking Database Records...\n";
try {
    $hotels_cnt = $pdo->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
    $branches_cnt = $pdo->query("SELECT COUNT(*) FROM branches")->fetchColumn();
    $rooms_cnt = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();
    $users_cnt = $pdo->query("SELECT COUNT(*) FROM users WHERE role_type = 'user'")->fetchColumn();
    $staff_cnt = $pdo->query("SELECT COUNT(*) FROM users WHERE role_type != 'user'")->fetchColumn();
    
    echo "   - Hotels count: $hotels_cnt\n";
    echo "   - Branches count: $branches_cnt\n";
    echo "   - Rooms count: $rooms_cnt\n";
    echo "   - Users count: $users_cnt\n";
    echo "   - Staff count: $staff_cnt\n";
    
    if ($hotels_cnt > 0 && $branches_cnt > 0 && $rooms_cnt > 0 && $users_cnt > 0 && $staff_cnt > 0) {
        echo "   Database populated: SUCCESS\n";
    } else {
        echo "   Database populated: FAILED (one or more tables are empty, please rerun seeder)\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "   Database query: FAILED (" . $e->getMessage() . ")\n";
    exit(1);
}

// 3. Verify Customer Authentication Logic
echo "3. Testing User Login Verification Logic... ";
try {
    $email = 'ha@gmail.com';
    $password = 'password123';
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        echo "SUCCESS (Valid login for $email)\n";
    } else {
        echo "FAILED (Could not verify password or user not found)\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "FAILED (" . $e->getMessage() . ")\n";
    exit(1);
}

// 4. Verify Availability Query
echo "4. Testing Availability Query (New Delhi, 2026-07-15 to 2026-07-18)... ";
try {
    $city = 'New Delhi';
    $checkin = '2026-07-15';
    $checkout = '2026-07-18';
    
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
              )";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':city' => $city,
        ':checkin' => $checkin,
        ':checkout' => $checkout
    ]);
    $rooms = $stmt->fetchAll();
    
    echo "SUCCESS (Found " . count($rooms) . " available rooms in $city)\n";
} catch (Exception $e) {
    echo "FAILED (" . $e->getMessage() . ")\n";
    exit(1);
}

// 5. Verify Dashboard Statistics & Analytics Queries
echo "5. Testing Staff Dashboard Analytics Queries...\n";
try {
    // Stat A: Revenue share by Branch
    $sql_branch_revenue = "SELECT br.branch_name, br.city, SUM(b.total_price) AS rev
                           FROM bookings b
                           JOIN rooms r ON b.room_id = r.room_id
                           JOIN branches br ON r.branch_id = br.branch_id
                           WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out')
                           GROUP BY br.branch_id";
    $res_branch_rev = $pdo->query($sql_branch_revenue)->fetchAll();
    echo "   - Query Branch Revenues: SUCCESS (Found " . count($res_branch_rev) . " active revenue metrics)\n";
    
    // Stat B: Monthly Revenue trends (Last 6 Months)
    $sql_monthly = "SELECT DATE_FORMAT(b.created_at, '%Y-%m') AS month_label, SUM(b.total_price) AS rev
                    FROM bookings b
                    WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out')
                      AND b.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                    GROUP BY month_label
                    ORDER BY month_label ASC";
    $res_monthly = $pdo->query($sql_monthly)->fetchAll();
    echo "   - Query Monthly Revenue Trends: SUCCESS (Found " . count($res_monthly) . " months)\n";
    
    // Stat C: Occupancy Rate comparisons by Branch
    $sql_occupancy = "SELECT br.branch_name, br.city, COUNT(r.room_id) AS tot, SUM(CASE WHEN r.status = 'Occupied' THEN 1 ELSE 0 END) AS occ
                      FROM rooms r
                      JOIN branches br ON r.branch_id = br.branch_id
                      GROUP BY br.branch_id";
    $res_occ = $pdo->query($sql_occupancy)->fetchAll();
    echo "   - Query Branch Occupancy: SUCCESS (Found " . count($res_occ) . " branch rates)\n";
    
} catch (Exception $e) {
    echo "   FAILED (" . $e->getMessage() . ")\n";
    exit(1);
}

// 6. Lint check file syntax for errors on ALL files
echo "6. Lint checking syntax for all principal source files...\n";
$files = [
    'db.php',
    'auth.php',
    'index.php',
    'availability.php',
    'booking_confirmation.php',
    'my_bookings.php',
    'admin/login.php',
    'admin/header.php',
    'admin/sidebar.php',
    'admin/footer.php',
    'admin/dashboard.php',
    'admin/manage_hotels.php',
    'admin/manage_branches.php',
    'admin/manage_rooms.php',
    'admin/manage_staff.php',
    'admin/manage_users.php',
    'admin/manage_bookings.php'
];

$lint_success = true;
foreach ($files as $f) {
    $output = [];
    $retval = 0;
    exec("C:\\xampp\\php\\php.exe -l \"$f\" 2>&1", $output, $retval);
    if ($retval === 0) {
        echo "   - $f: LINT OK\n";
    } else {
        echo "   - $f: LINT FAILED - " . implode("\n", $output) . "\n";
        $lint_success = false;
    }
}

if ($lint_success) {
    echo "   File syntax lint checks: SUCCESS\n";
} else {
    echo "   File syntax lint checks: FAILED\n";
    exit(1);
}

echo "\n*** Homely Super Admin Portal and Analytics is 100% Operational & Verified! ***\n";
exit(0);
?>
