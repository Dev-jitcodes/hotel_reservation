<?php
// admin/manage_users.php
require_once 'header.php';
if ($_SESSION['staff_role'] !== 'Branch Admin') {
    header("Location: dashboard.php");
    exit;
}
require_once 'sidebar.php';

$error = '';
$branch_id = $_SESSION['staff_branch_id'] ?? null;

// Fetch users
try {
    if ($branch_id) {
        // Branch Admin: view only customers (role_type='user') with bookings or inquiries at their branch
        $sql = "SELECT DISTINCT u.* 
                FROM users u
                WHERE u.role_type = 'user' 
                  AND (
                    EXISTS (
                        SELECT 1 FROM bookings b 
                        JOIN rooms r ON b.room_id = r.room_id 
                        WHERE b.user_id = u.user_id AND r.branch_id = ?
                    )
                    OR EXISTS (
                        SELECT 1 FROM inquiries i 
                        WHERE i.user_id = u.user_id AND i.branch_id = ?
                    )
                  )
                ORDER BY u.user_id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$branch_id, $branch_id]);
        $users = $stmt->fetchAll();
    } else {
        $users = [];
    }
} catch (Exception $e) {
    $users = [];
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
                <h5 class="m-0 font-weight-bold text-gray-800">Manage Customers</h5>
            </div>
        </nav>

        <!-- Begin Page Content -->
        <div class="container-fluid">
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Registered Customers</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Customer ID</th>
                                    <th>First Name</th>
                                    <th>Last Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">No registered customers found.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td>#<?php echo htmlspecialchars($user['user_id']); ?></td>
                                            <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($user['first_name']); ?></td>
                                            <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($user['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : '<span class="text-muted">Not Provided</span>'; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<?php require_once 'footer.php'; ?>
