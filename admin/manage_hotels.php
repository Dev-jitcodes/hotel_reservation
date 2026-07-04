<?php
// admin/manage_hotels.php
require_once 'header.php';
if ($_SESSION['staff_role'] !== 'Admin') {
    header("Location: manage_bookings.php");
    exit;
}
require_once 'sidebar.php';

$message = '';
$error = '';

// Handle add hotel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name) || empty($description)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO hotels (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $description]);
            $message = 'Hotel added successfully!';
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle edit hotel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $hotel_id = intval($_POST['hotel_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($hotel_id <= 0 || empty($name) || empty($description)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE hotels SET name = ?, description = ? WHERE hotel_id = ?");
            $stmt->execute([$name, $description, $hotel_id]);
            $message = 'Hotel updated successfully!';
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete hotel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $hotel_id = intval($_POST['hotel_id'] ?? 0);

    if ($hotel_id <= 0) {
        $error = 'Invalid hotel ID.';
    } else {
        try {
            // Check if there are branches associated with this hotel
            $check = $pdo->prepare("SELECT COUNT(*) FROM branches WHERE hotel_id = ?");
            $check->execute([$hotel_id]);
            if ($check->fetchColumn() > 0) {
                $error = 'Cannot delete hotel: It has active branches registered. Please delete or reassign those branches first.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM hotels WHERE hotel_id = ?");
                $stmt->execute([$hotel_id]);
                $message = 'Hotel deleted successfully!';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch hotels
try {
    $hotels = $pdo->query("SELECT * FROM hotels ORDER BY hotel_id ASC")->fetchAll();
} catch (Exception $e) {
    $hotels = [];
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
                <h5 class="m-0 font-weight-bold text-gray-800">Manage Hotels</h5>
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
                <!-- Add Hotel Form -->
                <div class="col-xl-4 col-lg-5 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Add New Hotel</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="manage_hotels.php">
                                <input type="hidden" name="action" value="add">
                                <div class="form-group mb-3">
                                    <label for="name" class="form-label font-weight-bold">Hotel Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Homely Suites">
                                </div>
                                <div class="form-group mb-3">
                                    <label for="description" class="form-label font-weight-bold">Description</label>
                                    <textarea class="form-control" id="description" name="description" rows="4" required placeholder="Describe hotel amenities and location..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-plus mr-2"></i> Add Hotel
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Hotels List -->
                <div class="col-xl-8 col-lg-7 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Registered Hotels</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($hotels)): ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No hotels registered.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($hotels as $hotel): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($hotel['hotel_id']); ?></td>
                                                    <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($hotel['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($hotel['description']); ?></td>
                                                    <td class="text-center text-nowrap">
                                                        <button type="button" class="btn btn-sm btn-primary edit-hotel-btn" 
                                                                data-id="<?php echo htmlspecialchars($hotel['hotel_id']); ?>"
                                                                data-name="<?php echo htmlspecialchars($hotel['name']); ?>"
                                                                data-description="<?php echo htmlspecialchars($hotel['description']); ?>"
                                                                data-toggle="modal" data-target="#editHotelModal">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        <form method="POST" action="manage_hotels.php" class="d-inline ml-1" onsubmit="return confirm('Are you sure you want to delete this hotel?');">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="hotel_id" value="<?php echo htmlspecialchars($hotel['hotel_id']); ?>">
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

<!-- Edit Hotel Modal -->
<div class="modal fade" id="editHotelModal" tabindex="-1" role="dialog" aria-labelledby="editHotelModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-primary" id="editHotelModalLabel">Edit Hotel Details</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form method="POST" action="manage_hotels.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_hotel_id" name="hotel_id">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="edit_name" class="form-label font-weight-bold">Hotel Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required placeholder="e.g. Homely Suites">
                    </div>
                    <div class="form-group mb-3">
                        <label for="edit_description" class="form-label font-weight-bold">Description</label>
                        <textarea class="form-control" id="edit_description" name="description" rows="4" required placeholder="Describe hotel amenities and location..."></textarea>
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
    // Populate Edit Hotel Modal
    $('.edit-hotel-btn').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var description = $(this).data('description');
        
        $('#edit_hotel_id').val(id);
        $('#edit_name').val(name);
        $('#edit_description').val(description);
    });
});
</script>
