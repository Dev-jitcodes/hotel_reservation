<?php
// admin/manage_rooms.php
require_once 'header.php';
require_once 'sidebar.php';

$message = '';
$error = '';

// Handle room modifications
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['staff_role'] === 'Admin') {
        $error = 'Access denied: Super Admin is in view-only mode and cannot add, edit, or delete rooms.';
    } else {
        // Handle add room
        if (isset($_POST['action']) && $_POST['action'] === 'add') {
            $branch_id = intval($_POST['branch_id'] ?? 0);
            if ($_SESSION['staff_role'] === 'Receptionist') {
                $branch_id = $_SESSION['staff_branch_id'];
            }
            $room_number = trim($_POST['room_number'] ?? '');
            $room_type = trim($_POST['room_type'] ?? '');
            $price_per_night = floatval($_POST['price_per_night'] ?? 0.0);
            $status = $_POST['status'] ?? 'Available';

            if ($branch_id <= 0 || empty($room_number) || empty($room_type) || $price_per_night <= 0) {
                $error = 'Please fill in all required fields.';
            } else {
                try {
                    $image_url = null;
                    if ($_SESSION['staff_role'] === 'Branch Admin') {
                        $image_url = trim($_POST['image_url'] ?? '');
                        if (empty($image_url)) {
                            $image_url = null;
                        }

                        // Handle file upload
                        if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
                            $file_tmp = $_FILES['room_image']['tmp_name'];
                            $file_name = basename($_FILES['room_image']['name']);
                            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                            if (in_array($file_ext, $allowed)) {
                                $target_dir = __DIR__ . '/../uploads/';
                                if (!file_exists($target_dir)) {
                                    mkdir($target_dir, 0777, true);
                                }
                                $new_filename = uniqid('room_', true) . '.' . $file_ext;
                                $target_file = $target_dir . $new_filename;
                                if (move_uploaded_file($file_tmp, $target_file)) {
                                    $image_url = 'uploads/' . $new_filename;
                                }
                            }
                        }
                    }

                    $description = trim($_POST['description'] ?? '');
                    $bed_type = trim($_POST['bed_type'] ?? '');
                    $view_type = trim($_POST['view_type'] ?? '');
                    $room_size = trim($_POST['room_size'] ?? '');
                    $max_guests = trim($_POST['max_guests'] ?? '');
                    
                    $images_raw = trim($_POST['carousel_images'] ?? '');
                    $images_arr = array_filter(array_map('trim', explode("\n", $images_raw)));
                    $images_json = json_encode(array_values($images_arr));

                    $amenities_raw = trim($_POST['room_amenities'] ?? '');
                    $amenities_lines = array_filter(array_map('trim', explode("\n", $amenities_raw)));
                    $amenities_arr = [];
                    foreach ($amenities_lines as $line) {
                        if (empty($line)) continue;
                        $lower = strtolower($line);
                        $icon = 'bi-check-circle';
                        if (strpos($lower, 'wifi') !== false || strpos($lower, 'internet') !== false || strpos($lower, 'wireless') !== false) {
                            $icon = 'bi-wifi';
                        } elseif (strpos($lower, 'ac') !== false || strpos($lower, 'air') !== false || strpos($lower, 'wind') !== false || strpos($lower, 'climate') !== false) {
                            $icon = 'bi-wind';
                        } elseif (strpos($lower, 'tv') !== false || strpos($lower, 'television') !== false || strpos($lower, 'screen') !== false) {
                            $icon = 'bi-tv';
                        } elseif (strpos($lower, 'safe') !== false || strpos($lower, 'security') !== false) {
                            $icon = 'bi-safe';
                        } elseif (strpos($lower, 'coffee') !== false || strpos($lower, 'tea') !== false || strpos($lower, 'espresso') !== false) {
                            $icon = 'bi-cup-hot';
                        } elseif (strpos($lower, 'butler') !== false || strpos($lower, 'bell') !== false) {
                            $icon = 'bi-bell';
                        } elseif (strpos($lower, 'pool') !== false || strpos($lower, 'jacuzzi') !== false || strpos($lower, 'water') !== false || strpos($lower, 'bath') !== false) {
                            $icon = 'bi-water';
                        } elseif (strpos($lower, 'robe') !== false || strpos($lower, 'slipper') !== false || strpos($lower, 'briefcase') !== false) {
                            $icon = 'bi-briefcase';
                        } elseif (strpos($lower, 'concierge') !== false || strpos($lower, 'airport') !== false || strpos($lower, 'pickup') !== false || strpos($lower, 'shield') !== false) {
                            $icon = 'bi-shield-check';
                        } elseif (strpos($lower, 'minibar') !== false || strpos($lower, 'refreshment') !== false) {
                            $icon = 'bi-cup';
                        } elseif (strpos($lower, 'room service') !== false || strpos($lower, 'reception') !== false || strpos($lower, 'headset') !== false) {
                            $icon = 'bi-headset';
                        } elseif (strpos($lower, 'phone') !== false || strpos($lower, 'telephone') !== false) {
                            $icon = 'bi-telephone';
                        } elseif (strpos($lower, 'spa') !== false || strpos($lower, 'flower') !== false) {
                            $icon = 'bi-flower1';
                        } elseif (strpos($lower, 'food') !== false || strpos($lower, 'breakfast') !== false || strpos($lower, 'dining') !== false || strpos($lower, 'restaurant') !== false) {
                            $icon = 'bi-egg-fried';
                        }
                        $amenities_arr[] = ['icon' => $icon, 'label' => $line];
                    }
                    $amenities_json = json_encode($amenities_arr);

                    $stmt = $pdo->prepare("INSERT INTO rooms (branch_id, room_number, room_type, price_per_night, status, image_url, description, bed_type, view_type, room_size, max_guests, images_json, amenities_json) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$branch_id, $room_number, $room_type, $price_per_night, $status, $image_url, $description, $bed_type, $view_type, $room_size, $max_guests, $images_json, $amenities_json]);
                    $message = 'Room added successfully!';
                } catch (Exception $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }

        // Handle edit room
        if (isset($_POST['action']) && $_POST['action'] === 'edit') {
            $room_id = intval($_POST['room_id'] ?? 0);
            $branch_id = intval($_POST['branch_id'] ?? 0);
            if ($_SESSION['staff_role'] === 'Receptionist') {
                $branch_id = $_SESSION['staff_branch_id'];
            }
            $room_number = trim($_POST['room_number'] ?? '');
            $room_type = trim($_POST['room_type'] ?? '');
            $price_per_night = floatval($_POST['price_per_night'] ?? 0.0);
            $status = $_POST['status'] ?? 'Available';

            if ($room_id <= 0 || $branch_id <= 0 || empty($room_number) || empty($room_type) || $price_per_night <= 0) {
                $error = 'Please fill in all required fields.';
            } else {
                try {
                    // Verify receptionist branch access
                    $authorized = true;
                    if ($_SESSION['staff_role'] === 'Receptionist') {
                        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE room_id = ? AND branch_id = ?");
                        $check_stmt->execute([$room_id, $_SESSION['staff_branch_id']]);
                        if ($check_stmt->fetchColumn() == 0) {
                            $authorized = false;
                            $error = 'Access denied: You do not have permission to edit this room.';
                        }
                    }

                    if ($authorized) {
                        if ($_SESSION['staff_role'] === 'Branch Admin') {
                            // Start with what was posted in image_url input
                            $image_url = trim($_POST['image_url'] ?? '');
                            if (empty($image_url)) {
                                $curr_stmt = $pdo->prepare("SELECT image_url FROM rooms WHERE room_id = ?");
                                $curr_stmt->execute([$room_id]);
                                $image_url = $curr_stmt->fetchColumn() ?: null;
                            }

                            // Handle file upload override
                            if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
                                $file_tmp = $_FILES['room_image']['tmp_name'];
                                $file_name = basename($_FILES['room_image']['name']);
                                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                                if (in_array($file_ext, $allowed)) {
                                    $target_dir = __DIR__ . '/../uploads/';
                                    if (!file_exists($target_dir)) {
                                        mkdir($target_dir, 0777, true);
                                    }
                                    $new_filename = uniqid('room_', true) . '.' . $file_ext;
                                    $target_file = $target_dir . $new_filename;
                                    if (move_uploaded_file($file_tmp, $target_file)) {
                                        $image_url = 'uploads/' . $new_filename;
                                    }
                                }
                            } else {
                                if (isset($_POST['image_url']) && trim($_POST['image_url']) === '') {
                                    $image_url = null;
                                }
                            }

                            $description = trim($_POST['description'] ?? '');
                            $bed_type = trim($_POST['bed_type'] ?? '');
                            $view_type = trim($_POST['view_type'] ?? '');
                            $room_size = trim($_POST['room_size'] ?? '');
                            $max_guests = trim($_POST['max_guests'] ?? '');
                            
                            $images_raw = trim($_POST['carousel_images'] ?? '');
                            $images_arr = array_filter(array_map('trim', explode("\n", $images_raw)));
                            $images_json = json_encode(array_values($images_arr));

                            $amenities_raw = trim($_POST['room_amenities'] ?? '');
                            $amenities_lines = array_filter(array_map('trim', explode("\n", $amenities_raw)));
                            $amenities_arr = [];
                            foreach ($amenities_lines as $line) {
                                if (empty($line)) continue;
                                $lower = strtolower($line);
                                $icon = 'bi-check-circle';
                                if (strpos($lower, 'wifi') !== false || strpos($lower, 'internet') !== false || strpos($lower, 'wireless') !== false) {
                                    $icon = 'bi-wifi';
                                } elseif (strpos($lower, 'ac') !== false || strpos($lower, 'air') !== false || strpos($lower, 'wind') !== false || strpos($lower, 'climate') !== false) {
                                    $icon = 'bi-wind';
                                } elseif (strpos($lower, 'tv') !== false || strpos($lower, 'television') !== false || strpos($lower, 'screen') !== false) {
                                    $icon = 'bi-tv';
                                } elseif (strpos($lower, 'safe') !== false || strpos($lower, 'security') !== false) {
                                    $icon = 'bi-safe';
                                } elseif (strpos($lower, 'coffee') !== false || strpos($lower, 'tea') !== false || strpos($lower, 'espresso') !== false) {
                                    $icon = 'bi-cup-hot';
                                } elseif (strpos($lower, 'butler') !== false || strpos($lower, 'bell') !== false) {
                                    $icon = 'bi-bell';
                                } elseif (strpos($lower, 'pool') !== false || strpos($lower, 'jacuzzi') !== false || strpos($lower, 'water') !== false || strpos($lower, 'bath') !== false) {
                                    $icon = 'bi-water';
                                } elseif (strpos($lower, 'robe') !== false || strpos($lower, 'slipper') !== false || strpos($lower, 'briefcase') !== false) {
                                    $icon = 'bi-briefcase';
                                } elseif (strpos($lower, 'concierge') !== false || strpos($lower, 'airport') !== false || strpos($lower, 'pickup') !== false || strpos($lower, 'shield') !== false) {
                                    $icon = 'bi-shield-check';
                                } elseif (strpos($lower, 'minibar') !== false || strpos($lower, 'refreshment') !== false) {
                                    $icon = 'bi-cup';
                                } elseif (strpos($lower, 'room service') !== false || strpos($lower, 'reception') !== false || strpos($lower, 'headset') !== false) {
                                    $icon = 'bi-headset';
                                } elseif (strpos($lower, 'phone') !== false || strpos($lower, 'telephone') !== false) {
                                    $icon = 'bi-telephone';
                                } elseif (strpos($lower, 'spa') !== false || strpos($lower, 'flower') !== false) {
                                    $icon = 'bi-flower1';
                                } elseif (strpos($lower, 'food') !== false || strpos($lower, 'breakfast') !== false || strpos($lower, 'dining') !== false || strpos($lower, 'restaurant') !== false) {
                                    $icon = 'bi-egg-fried';
                                }
                                $amenities_arr[] = ['icon' => $icon, 'label' => $line];
                            }
                            $amenities_json = json_encode($amenities_arr);

                            $stmt = $pdo->prepare("UPDATE rooms SET branch_id = ?, room_number = ?, room_type = ?, price_per_night = ?, status = ?, image_url = ?, description = ?, bed_type = ?, view_type = ?, room_size = ?, max_guests = ?, images_json = ?, amenities_json = ? WHERE room_id = ?");
                            $stmt->execute([$branch_id, $room_number, $room_type, $price_per_night, $status, $image_url, $description, $bed_type, $view_type, $room_size, $max_guests, $images_json, $amenities_json, $room_id]);
                        } else {
                            // Receptionist: do not touch image_url
                            $stmt = $pdo->prepare("UPDATE rooms SET branch_id = ?, room_number = ?, room_type = ?, price_per_night = ?, status = ? WHERE room_id = ?");
                            $stmt->execute([$branch_id, $room_number, $room_type, $price_per_night, $status, $room_id]);
                        }
                        $message = 'Room updated successfully!';
                    }
                } catch (Exception $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }

        // Handle delete room
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $room_id = intval($_POST['room_id'] ?? 0);

            if ($room_id <= 0) {
                $error = 'Invalid room ID.';
            } else {
                try {
                    // Verify receptionist branch access
                    $authorized = true;
                    if ($_SESSION['staff_role'] === 'Receptionist') {
                        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE room_id = ? AND branch_id = ?");
                        $check_stmt->execute([$room_id, $_SESSION['staff_branch_id']]);
                        if ($check_stmt->fetchColumn() == 0) {
                            $authorized = false;
                            $error = 'Access denied: You do not have permission to delete this room.';
                        }
                    }

                    if ($authorized) {
                        // Check if there are active bookings for this room
                        $check = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND booking_status IN ('Confirmed', 'Checked_In')");
                        $check->execute([$room_id]);
                        if ($check->fetchColumn() > 0) {
                            $error = 'Cannot delete room: It has active or upcoming bookings. Please cancel or complete them first.';
                        } else {
                            $stmt = $pdo->prepare("DELETE FROM rooms WHERE room_id = ?");
                            $stmt->execute([$room_id]);
                            $message = 'Room deleted successfully!';
                        }
                    }
                } catch (Exception $e) {
                    $error = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }
}

// Fetch branches for dropdown
try {
    if ($_SESSION['staff_role'] === 'Admin') {
        $branches = $pdo->query("SELECT branch_id, branch_name, city FROM branches ORDER BY branch_name ASC")->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT branch_id, branch_name, city FROM branches WHERE branch_id = ?");
        $stmt->execute([$_SESSION['staff_branch_id']]);
        $branches = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $branches = [];
}

// Fetch rooms
try {
    if ($_SESSION['staff_role'] === 'Admin') {
        $rooms = $pdo->query("SELECT r.*, b.branch_name, b.city FROM rooms r JOIN branches b ON r.branch_id = b.branch_id ORDER BY b.branch_id ASC, r.room_number ASC")->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT r.*, b.branch_name, b.city FROM rooms r JOIN branches b ON r.branch_id = b.branch_id WHERE r.branch_id = ? ORDER BY r.room_number ASC");
        $stmt->execute([$_SESSION['staff_branch_id']]);
        $rooms = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $rooms = [];
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!-- Content Wrapper -->
<div id="content-wrapper" class="d-flex flex-column">
    <!-- Main Content -->
    <div id="content">

        <!-- Topbar -->
        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
            <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                <i class="fa fa-bars"></i>
            </button>
            <div class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100">
                <h5 class="m-0 font-weight-bold text-gray-800">Manage Rooms</h5>
            </div>
        </nav>

        <!-- Begin Page Content -->
        <div class="container-fluid">
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="row">
                <?php if ($_SESSION['staff_role'] !== 'Admin'): ?>
                <!-- Add Room Form -->
                <div class="col-xl-4 col-lg-5 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Add New Room</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="manage_rooms.php" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="form-group mb-3">
                                    <label for="branch_id" class="form-label font-weight-bold">Branch Location</label>
                                    <select class="form-control" id="branch_id" name="branch_id" required>
                                        <?php if ($_SESSION['staff_role'] === 'Admin'): ?>
                                            <option value="" disabled selected>Select Branch</option>
                                        <?php endif; ?>
                                        <?php foreach ($branches as $branch): ?>
                                            <option value="<?php echo htmlspecialchars($branch['branch_id']); ?>" <?php echo ($_SESSION['staff_role'] !== 'Admin') ? 'selected' : ''; ?>><?php echo htmlspecialchars($branch['branch_name'] . ' (' . $branch['city'] . ')'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="room_number" class="form-label font-weight-bold">Room Number</label>
                                    <input type="text" class="form-control" id="room_number" name="room_number" required placeholder="e.g. 104 or G201">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="room_type" class="form-label font-weight-bold">Room Type / Category</label>
                                    <input type="text" class="form-control" id="room_type" name="room_type" required placeholder="e.g. Deluxe Garden Suite">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="price_per_night" class="form-label font-weight-bold">Price per Night (₹)</label>
                                    <input type="number" step="0.01" class="form-control" id="price_per_night" name="price_per_night" required placeholder="199.00">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="status" class="form-label font-weight-bold">Initial Status</label>
                                    <select class="form-control" id="status" name="status" required>
                                        <option value="Available">Available</option>
                                        <option value="Occupied">Occupied</option>
                                        <option value="Maintenance">Maintenance</option>
                                    </select>
                                </div>

                                <?php if ($_SESSION['staff_role'] === 'Admin' || $_SESSION['staff_role'] === 'Branch Admin'): ?>
                                    <div class="form-group mb-3">
                                        <label for="image_url" class="form-label font-weight-bold">Room Image URL (Optional)</label>
                                        <input type="text" class="form-control" id="image_url" name="image_url" placeholder="e.g. https://images.unsplash.com/...">
                                    </div>
                                    <div class="form-group mb-3">
                                        <label for="room_image" class="form-label font-weight-bold">Upload Room Image (Optional)</label>
                                        <input type="file" class="form-control-file" id="room_image" name="room_image" accept="image/*">
                                    </div>
                                    
                                    <div class="form-group mb-3">
                                        <label for="description" class="form-label font-weight-bold">Room Description / Overview</label>
                                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Overview of room features..."></textarea>
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3">
                                            <label for="bed_type" class="form-label font-weight-bold">Bed Config</label>
                                            <input type="text" class="form-control" id="bed_type" name="bed_type" placeholder="e.g. 1 King Bed">
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label for="view_type" class="form-label font-weight-bold">Window View</label>
                                            <input type="text" class="form-control" id="view_type" name="view_type" placeholder="e.g. City View">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-6 mb-3">
                                            <label for="room_size" class="form-label font-weight-bold">Room Size</label>
                                            <input type="text" class="form-control" id="room_size" name="room_size" placeholder="e.g. 350 sq ft">
                                        </div>
                                        <div class="col-6 mb-3">
                                            <label for="max_guests" class="form-label font-weight-bold">Max Occupancy</label>
                                            <input type="text" class="form-control" id="max_guests" name="max_guests" placeholder="e.g. 2 Adults">
                                        </div>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label for="carousel_images" class="form-label font-weight-bold">Carousel Images (One URL per line, min 3)</label>
                                        <textarea class="form-control" id="carousel_images" name="carousel_images" rows="3" placeholder="https://images.unsplash.com/...&#10;https://images.unsplash.com/..."></textarea>
                                    </div>
                                    <div class="form-group mb-3">
                                        <label for="room_amenities" class="form-label font-weight-bold">Premium Amenities (One per line)</label>
                                        <textarea class="form-control" id="room_amenities" name="room_amenities" rows="3" placeholder="Complimentary High-speed Wi-Fi&#10;Climate Control AC"></textarea>
                                    </div>
                                <?php endif; ?>

                                <button type="submit" class="btn btn-primary btn-block mt-4">
                                    <i class="fas fa-plus mr-2"></i> Add Room
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Rooms List -->
                <div class="<?php echo ($_SESSION['staff_role'] === 'Admin') ? 'col-12' : 'col-xl-8 col-lg-7'; ?> mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">All Rooms</h6>
                            <?php if ($_SESSION['staff_role'] === 'Admin'): ?>
                                <div class="form-inline">
                                    <label for="filter_branch_id" class="mr-2 font-weight-bold small text-gray-600">Filter Branch:</label>
                                    <select class="form-control form-control-sm" id="filter_branch_id" onchange="filterBranch(this.value)">
                                        <option value="all">Show All Branches</option>
                                        <?php foreach ($branches as $b): ?>
                                            <option value="<?php echo htmlspecialchars($b['branch_id']); ?>"><?php echo htmlspecialchars($b['branch_name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive text-nowrap">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Preview</th>
                                            <th>Number</th>
                                            <th>Branch</th>
                                            <th>Room Type</th>
                                            <th>Price/Night</th>
                                            <th>Status</th>
                                            <?php if ($_SESSION['staff_role'] !== 'Admin'): ?>
                                            <th class="text-center">Actions</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($rooms)): ?>
                                            <tr>
                                                <td colspan="<?php echo ($_SESSION['staff_role'] === 'Admin') ? '6' : '7'; ?>" class="text-center text-muted">No rooms registered.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($rooms as $room): ?>
                                                <?php 
                                                $status = $room['status'];
                                                $badge_class = 'info';
                                                if ($status === 'Available') {
                                                    $badge_class = 'success';
                                                } elseif ($status === 'Occupied') {
                                                    $badge_class = 'danger';
                                                } elseif ($status === 'Maintenance') {
                                                    $badge_class = 'warning';
                                                }
                                                ?>
                                                <tr class="room-row" data-branch-id="<?php echo htmlspecialchars($room['branch_id']); ?>">
                                                    <td>
                                                        <?php 
                                                        $img = (!empty($room['image_url'])) ? htmlspecialchars($room['image_url']) : '';
                                                        if ($img):
                                                            $src = (strpos($img, 'http') === 0) ? $img : '../' . $img;
                                                        ?>
                                                            <img src="<?php echo $src; ?>" alt="room image" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px;">
                                                        <?php else: ?>
                                                            <span class="text-muted small">No Image</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($room['room_number']); ?></td>
                                                    <td><?php echo htmlspecialchars($room['branch_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($room['room_type']); ?></td>
                                                    <td class="font-weight-bold">₹<?php echo number_format($room['price_per_night'], 2); ?></td>
                                                    <td>
                                                        <span class="badge-status <?php echo $badge_class; ?>">
                                                            <?php echo htmlspecialchars($status); ?>
                                                        </span>
                                                    </td>
                                                    <?php if ($_SESSION['staff_role'] !== 'Admin'): ?>
                                                    <td class="text-center text-nowrap">
                                                        <button type="button" class="btn btn-sm btn-primary edit-room-btn" 
                                                                data-id="<?php echo htmlspecialchars($room['room_id']); ?>"
                                                                data-branch="<?php echo htmlspecialchars($room['branch_id']); ?>"
                                                                data-number="<?php echo htmlspecialchars($room['room_number']); ?>"
                                                                data-type="<?php echo htmlspecialchars($room['room_type']); ?>"
                                                                data-price="<?php echo htmlspecialchars($room['price_per_night']); ?>"
                                                                data-status="<?php echo htmlspecialchars($room['status']); ?>"
                                                                data-image-url="<?php echo htmlspecialchars($room['image_url'] ?? ''); ?>"
                                                                data-description="<?php echo htmlspecialchars($room['description'] ?? ''); ?>"
                                                                data-bed-type="<?php echo htmlspecialchars($room['bed_type'] ?? ''); ?>"
                                                                data-view-type="<?php echo htmlspecialchars($room['view_type'] ?? ''); ?>"
                                                                data-room-size="<?php echo htmlspecialchars($room['room_size'] ?? ''); ?>"
                                                                data-max-guests="<?php echo htmlspecialchars($room['max_guests'] ?? ''); ?>"
                                                                data-carousel-images="<?php 
                                                                    $imgs = json_decode($room['images_json'] ?? '[]', true); 
                                                                    echo htmlspecialchars(implode("\n", $imgs)); 
                                                                ?>"
                                                                data-amenities="<?php 
                                                                    $amens = json_decode($room['amenities_json'] ?? '[]', true); 
                                                                    $amens_labels = array_column($amens, 'label');
                                                                    echo htmlspecialchars(implode("\n", $amens_labels)); 
                                                                ?>"
                                                                data-toggle="modal" data-target="#editRoomModal">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <form method="POST" action="manage_rooms.php" class="d-inline ml-1" onsubmit="return confirm('Are you sure you want to delete this room?');">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="room_id" value="<?php echo htmlspecialchars($room['room_id']); ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                                        </form>
                                                    </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<!-- Edit Room Modal -->
<div class="modal fade" id="editRoomModal" tabindex="-1" role="dialog" aria-labelledby="editRoomModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-primary" id="editRoomModalLabel">Edit Room Details</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form method="POST" action="manage_rooms.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_room_id" name="room_id">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="edit_branch_id" class="form-label font-weight-bold">Branch Location</label>
                        <select class="form-control" id="edit_branch_id" name="branch_id" required <?php echo ($_SESSION['staff_role'] !== 'Admin') ? 'disabled' : ''; ?>>
                            <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo htmlspecialchars($branch['branch_id']); ?>"><?php echo htmlspecialchars($branch['branch_name'] . ' (' . $branch['city'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($_SESSION['staff_role'] !== 'Admin'): ?>
                            <!-- Hidden input to submit branch_id if disabled -->
                            <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars($_SESSION['staff_branch_id']); ?>">
                        <?php endif; ?>
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_room_number" class="form-label font-weight-bold">Room Number</label>
                        <input type="text" class="form-control" id="edit_room_number" name="room_number" required placeholder="e.g. 104 or G201">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_room_type" class="form-label font-weight-bold">Room Type / Category</label>
                        <input type="text" class="form-control" id="edit_room_type" name="room_type" required placeholder="e.g. Deluxe Garden Suite">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_price_per_night" class="form-label font-weight-bold">Price per Night (₹)</label>
                        <input type="number" step="0.01" class="form-control" id="edit_price_per_night" name="price_per_night" required placeholder="199.00">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_status" class="form-label font-weight-bold">Status</label>
                        <select class="form-control" id="edit_status" name="status" required>
                            <option value="Available">Available</option>
                            <option value="Occupied">Occupied</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>

                    <?php if ($_SESSION['staff_role'] === 'Admin' || $_SESSION['staff_role'] === 'Branch Admin'): ?>
                        <div class="form-group mb-3">
                            <label for="edit_image_url" class="form-label font-weight-bold">Room Image URL (Optional)</label>
                            <input type="text" class="form-control" id="edit_image_url" name="image_url" placeholder="e.g. https://images.unsplash.com/...">
                        </div>
                        <div class="form-group mb-3">
                            <label for="edit_room_image" class="form-label font-weight-bold">Upload New Image (Optional)</label>
                            <input type="file" class="form-control-file" id="edit_room_image" name="room_image" accept="image/*">
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="edit_description" class="form-label font-weight-bold">Room Description / Overview</label>
                            <textarea class="form-control" id="edit_description" name="description" rows="3" placeholder="Overview of room features..."></textarea>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label for="edit_bed_type" class="form-label font-weight-bold">Bed Config</label>
                                <input type="text" class="form-control" id="edit_bed_type" name="bed_type" placeholder="e.g. 1 King Bed">
                            </div>
                            <div class="col-6 mb-3">
                                <label for="edit_view_type" class="form-label font-weight-bold">Window View</label>
                                <input type="text" class="form-control" id="edit_view_type" name="view_type" placeholder="e.g. City View">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-6 mb-3">
                                <label for="edit_room_size" class="form-label font-weight-bold">Room Size</label>
                                <input type="text" class="form-control" id="edit_room_size" name="room_size" placeholder="e.g. 350 sq ft">
                            </div>
                            <div class="col-6 mb-3">
                                <label for="edit_max_guests" class="form-label font-weight-bold">Max Occupancy</label>
                                <input type="text" class="form-control" id="edit_max_guests" name="max_guests" placeholder="e.g. 2 Adults">
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label for="edit_carousel_images" class="form-label font-weight-bold">Carousel Images (One URL per line, min 3)</label>
                            <textarea class="form-control" id="edit_carousel_images" name="carousel_images" rows="3" placeholder="https://images.unsplash.com/...&#10;https://images.unsplash.com/..."></textarea>
                        </div>
                        <div class="form-group mb-3">
                            <label for="edit_room_amenities" class="form-label font-weight-bold">Premium Amenities (One per line)</label>
                            <textarea class="form-control" id="edit_room_amenities" name="room_amenities" rows="3" placeholder="Complimentary High-speed Wi-Fi&#10;Climate Control AC"></textarea>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<script>
function filterBranch(branchId) {
    if (branchId === 'all') {
        $('.room-row').show();
    } else {
        $('.room-row').hide();
        $('.room-row[data-branch-id="' + branchId + '"]').show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Populate Edit Room Modal
    $('.edit-room-btn').on('click', function() {
        var id = $(this).data('id');
        var branch = $(this).data('branch');
        var number = $(this).data('number');
        var type = $(this).data('type');
        var price = $(this).data('price');
        var status = $(this).data('status');
        var imageUrl = $(this).data('image-url');
        var description = $(this).data('description');
        var bedType = $(this).data('bed-type');
        var viewType = $(this).data('view-type');
        var roomSize = $(this).data('room-size');
        var maxGuests = $(this).data('max-guests');
        var carouselImages = $(this).data('carousel-images');
        var amenities = $(this).data('amenities');
        
        $('#edit_room_id').val(id);
        $('#edit_branch_id').val(branch);
        $('#edit_room_number').val(number);
        $('#edit_room_type').val(type);
        $('#edit_price_per_night').val(price);
        $('#edit_status').val(status);
        $('#edit_image_url').val(imageUrl);
        $('#edit_description').val(description);
        $('#edit_bed_type').val(bedType);
        $('#edit_view_type').val(viewType);
        $('#edit_room_size').val(roomSize);
        $('#edit_max_guests').val(maxGuests);
        $('#edit_carousel_images').val(carouselImages);
        $('#edit_room_amenities').val(amenities);
    });
});
</script>
