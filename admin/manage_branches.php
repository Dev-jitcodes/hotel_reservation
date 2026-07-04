<?php
// admin/manage_branches.php
require_once 'header.php';
if ($_SESSION['staff_role'] !== 'Admin') {
    header("Location: manage_bookings.php");
    exit;
}
require_once 'sidebar.php';

$message = '';
$error = '';

// Handle add branch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $hotel_id = intval($_POST['hotel_id'] ?? 0);
    $branch_name = trim($_POST['branch_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $latitude = floatval($_POST['latitude'] ?? 0.0);
    $longitude = floatval($_POST['longitude'] ?? 0.0);

    if ($hotel_id <= 0 || empty($branch_name) || empty($city) || empty($address)) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO branches (hotel_id, branch_name, city, address, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$hotel_id, $branch_name, $city, $address, $latitude, $longitude]);
            $message = 'Branch added successfully!';
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle edit branch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $branch_id = intval($_POST['branch_id'] ?? 0);
    $hotel_id = intval($_POST['hotel_id'] ?? 0);
    $branch_name = trim($_POST['branch_name'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $latitude = floatval($_POST['latitude'] ?? 0.0);
    $longitude = floatval($_POST['longitude'] ?? 0.0);

    if ($branch_id <= 0 || $hotel_id <= 0 || empty($branch_name) || empty($city) || empty($address)) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE branches SET hotel_id = ?, branch_name = ?, city = ?, address = ?, latitude = ?, longitude = ? WHERE branch_id = ?");
            $stmt->execute([$hotel_id, $branch_name, $city, $address, $latitude, $longitude, $branch_id]);
            $message = 'Branch updated successfully!';
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete branch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $branch_id = intval($_POST['branch_id'] ?? 0);

    if ($branch_id <= 0) {
        $error = 'Invalid branch ID.';
    } else {
        try {
            // Check if rooms exist for this branch
            $check = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE branch_id = ?");
            $check->execute([$branch_id]);
            if ($check->fetchColumn() > 0) {
                $error = 'Cannot delete branch: There are registered rooms at this branch. Please delete those rooms first.';
            } else {
                // Check if staff are assigned to this branch
                $check_staff = $pdo->prepare("SELECT COUNT(*) FROM users WHERE branch_id = ? AND role_type != 'user'");
                $check_staff->execute([$branch_id]);
                if ($check_staff->fetchColumn() > 0) {
                    $error = 'Cannot delete branch: There is staff assigned to this branch. Please reassign or delete them first.';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM branches WHERE branch_id = ?");
                    $stmt->execute([$branch_id]);
                    $message = 'Branch deleted successfully!';
                }
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch hotels for dropdown
try {
    $hotels = $pdo->query("SELECT hotel_id, name FROM hotels ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    $hotels = [];
}

// Fetch branches
try {
    $branches = $pdo->query("SELECT b.*, h.name AS hotel_name FROM branches b JOIN hotels h ON b.hotel_id = h.hotel_id ORDER BY b.branch_id ASC")->fetchAll();
} catch (Exception $e) {
    $branches = [];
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
                <h5 class="m-0 font-weight-bold text-gray-800">Manage Branches</h5>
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
                <!-- Add Branch Form -->
                <div class="col-xl-4 col-lg-5 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Add New Branch</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="manage_branches.php">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="form-group mb-3">
                                    <label for="hotel_id" class="form-label font-weight-bold">Parent Hotel</label>
                                    <select class="form-control" id="hotel_id" name="hotel_id" required>
                                        <option value="" disabled selected>Select Hotel</option>
                                        <?php foreach ($hotels as $hotel): ?>
                                            <option value="<?php echo htmlspecialchars($hotel['hotel_id']); ?>"><?php echo htmlspecialchars($hotel['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="branch_name" class="form-label font-weight-bold">Branch Name</label>
                                    <input type="text" class="form-control" id="branch_name" name="branch_name" required placeholder="e.g. Marine Drive Executive">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="city" class="form-label font-weight-bold">City</label>
                                    <input type="text" class="form-control" id="city" name="city" required placeholder="e.g. Mumbai">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="address" class="form-label font-weight-bold">Address</label>
                                    <input type="text" class="form-control" id="address" name="address" required placeholder="e.g. 42 Marine Drive Road">
                                </div>

                                <div class="row">
                                    <div class="col-6 form-group mb-3">
                                        <label for="latitude" class="form-label font-weight-bold">Latitude</label>
                                        <input type="number" step="any" class="form-control" id="latitude" name="latitude" placeholder="0.0">
                                    </div>
                                    <div class="col-6 form-group mb-3">
                                        <label for="longitude" class="form-label font-weight-bold">Longitude</label>
                                        <input type="number" step="any" class="form-control" id="longitude" name="longitude" placeholder="0.0">
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-block mt-3">
                                    <i class="fas fa-plus mr-2"></i> Add Branch
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Branches List -->
                <div class="col-xl-8 col-lg-7 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Active Branches</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Hotel</th>
                                            <th>Branch Name</th>
                                            <th>City</th>
                                            <th>Address</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($branches)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center text-muted">No branches registered.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($branches as $branch): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($branch['branch_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($branch['hotel_name']); ?></td>
                                                    <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($branch['branch_name']); ?></td>
                                                    <td><span class="badge badge-secondary"><?php echo htmlspecialchars($branch['city']); ?></span></td>
                                                    <td class="small"><?php echo htmlspecialchars($branch['address']); ?></td>
                                                    <td class="text-center text-nowrap">
                                                        <button type="button" class="btn btn-sm btn-primary edit-branch-btn" 
                                                                data-id="<?php echo htmlspecialchars($branch['branch_id']); ?>"
                                                                data-hotel="<?php echo htmlspecialchars($branch['hotel_id']); ?>"
                                                                data-name="<?php echo htmlspecialchars($branch['branch_name']); ?>"
                                                                data-city="<?php echo htmlspecialchars($branch['city']); ?>"
                                                                data-address="<?php echo htmlspecialchars($branch['address']); ?>"
                                                                data-lat="<?php echo htmlspecialchars($branch['latitude']); ?>"
                                                                data-lng="<?php echo htmlspecialchars($branch['longitude']); ?>"
                                                                data-toggle="modal" data-target="#editBranchModal">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <form method="POST" action="manage_branches.php" class="d-inline ml-1" onsubmit="return confirm('Are you sure you want to delete this branch?');">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars($branch['branch_id']); ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                                        </form>
                                                    </td>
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

<!-- Edit Branch Modal -->
<div class="modal fade" id="editBranchModal" tabindex="-1" role="dialog" aria-labelledby="editBranchModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-primary" id="editBranchModalLabel">Edit Branch Details</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form method="POST" action="manage_branches.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_branch_id" name="branch_id">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="edit_hotel_id" class="form-label font-weight-bold">Parent Hotel</label>
                        <select class="form-control" id="edit_hotel_id" name="hotel_id" required>
                            <option value="" disabled>Select Hotel</option>
                            <?php foreach ($hotels as $hotel): ?>
                                <option value="<?php echo htmlspecialchars($hotel['hotel_id']); ?>"><?php echo htmlspecialchars($hotel['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_branch_name" class="form-label font-weight-bold">Branch Name</label>
                        <input type="text" class="form-control" id="edit_branch_name" name="branch_name" required placeholder="e.g. Marine Drive Executive">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_city" class="form-label font-weight-bold">City</label>
                        <input type="text" class="form-control" id="edit_city" name="city" required placeholder="e.g. Mumbai">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_address" class="form-label font-weight-bold">Address</label>
                        <input type="text" class="form-control" id="edit_address" name="address" required placeholder="e.g. 42 Marine Drive Road">
                    </div>

                    <div class="row">
                        <div class="col-6 form-group mb-3">
                            <label for="edit_latitude" class="form-label font-weight-bold">Latitude</label>
                            <input type="number" step="any" class="form-control" id="edit_latitude" name="latitude" placeholder="0.0">
                        </div>
                        <div class="col-6 form-group mb-3">
                            <label for="edit_longitude" class="form-label font-weight-bold">Longitude</label>
                            <input type="number" step="any" class="form-control" id="edit_longitude" name="longitude" placeholder="0.0">
                        </div>
                    </div>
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
document.addEventListener('DOMContentLoaded', function() {
    // Populate Edit Branch Modal
    $('.edit-branch-btn').on('click', function() {
        var id = $(this).data('id');
        var hotel = $(this).data('hotel');
        var name = $(this).data('name');
        var city = $(this).data('city');
        var address = $(this).data('address');
        var lat = $(this).data('lat');
        var lng = $(this).data('lng');
        
        $('#edit_branch_id').val(id);
        $('#edit_hotel_id').val(hotel);
        $('#edit_branch_name').val(name);
        $('#edit_city').val(city);
        $('#edit_address').val(address);
        $('#edit_latitude').val(lat);
        $('#edit_longitude').val(lng);
    });
});
</script>
