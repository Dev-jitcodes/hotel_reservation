<?php
// admin/manage_inquiries.php
// Receptionist and Admin portal for managing customer price quotes and contact inquiries

require_once 'header.php';

// Check roles: Super Admin, Branch Admin, and Receptionists can access
if ($_SESSION['staff_role'] !== 'Admin' && $_SESSION['staff_role'] !== 'Branch Admin' && $_SESSION['staff_role'] !== 'Receptionist') {
    header("Location: dashboard.php");
    exit;
}

require_once 'sidebar.php';

$message = '';
$error = '';

$is_super_admin = ($_SESSION['staff_role'] === 'Admin');
$staff_branch_id = $_SESSION['staff_branch_id'] ?? null;

// Handle Delete Inquiry Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $inquiry_id = intval($_POST['inquiry_id'] ?? 0);
    
    if ($inquiry_id <= 0) {
        $error = 'Invalid inquiry reference.';
    } else {
        try {
            $authorized = true;
            if (!$is_super_admin && $staff_branch_id) {
                // Confirm that the inquiry belongs to the staff's branch
                $chk_stmt = $pdo->prepare("SELECT branch_id FROM inquiries WHERE inquiry_id = ?");
                $chk_stmt->execute([$inquiry_id]);
                $b_id = $chk_stmt->fetchColumn();
                if ($b_id != $staff_branch_id) {
                    $authorized = false;
                    $error = 'Access denied: You cannot delete inquiries from other branches.';
                }
            }
            
            if ($authorized) {
                $del_stmt = $pdo->prepare("DELETE FROM inquiries WHERE inquiry_id = ?");
                $del_stmt->execute([$inquiry_id]);
                $message = 'Inquiry deleted successfully.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch inquiries
$inquiries = [];
try {
    if ($is_super_admin) {
        // Super Admin sees all inquiries
        $sql = "SELECT i.*, u.first_name, u.last_name, u.email as u_email, b.branch_name, b.city
                FROM inquiries i
                LEFT JOIN users u ON i.user_id = u.user_id
                JOIN branches b ON i.branch_id = b.branch_id
                ORDER BY i.inquiry_id DESC";
        $stmt = $pdo->query($sql);
        $inquiries = $stmt->fetchAll();
    } else {
        // Branch Admin / Receptionist sees only inquiries for their branch
        $sql = "SELECT i.*, u.first_name, u.last_name, u.email as u_email, b.branch_name, b.city
                FROM inquiries i
                LEFT JOIN users u ON i.user_id = u.user_id
                JOIN branches b ON i.branch_id = b.branch_id
                WHERE i.branch_id = ?
                ORDER BY i.inquiry_id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$staff_branch_id]);
        $inquiries = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $error = 'Database error loading inquiries: ' . $e->getMessage();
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
                <h5 class="m-0 font-weight-bold text-gray-800">Customer Inquiries Inbox</h5>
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

            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Inquiries received by staff</h6>
                    <span class="badge badge-info p-2">Total: <?php echo count($inquiries); ?></span>
                </div>
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover table-striped">
                            <thead>
                                <tr>
                                    <th>Ref ID</th>
                                    <th>Date</th>
                                    <th>Customer / Sender</th>
                                    <?php if ($is_super_admin): ?>
                                        <th>Branch Location</th>
                                    <?php endif; ?>
                                    <th>Subject & Message Detail</th>
                                    <th class="text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($inquiries)): ?>
                                    <tr>
                                        <td colspan="<?php echo $is_super_admin ? '6' : '5'; ?>" class="text-center text-muted py-4">
                                            <i class="fas fa-envelope-open fa-2x mb-2 text-gray-300 d-block"></i>
                                            No customer inquiries registered for your branch.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($inquiries as $inq): ?>
                                        <tr>
                                            <td class="font-weight-bold">#INQ-<?php echo str_pad($inq['inquiry_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                            <td class="small"><?php echo date('Y-m-d H:i', strtotime($inq['created_at'])); ?></td>
                                            <td>
                                                <?php if ($inq['user_id']): ?>
                                                    <span class="badge badge-primary mb-1">Registered User</span>
                                                    <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($inq['first_name'] . ' ' . $inq['last_name']); ?></div>
                                                    <div class="small text-muted"><?php echo htmlspecialchars($inq['u_email']); ?></div>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary mb-1">Web Guest</span>
                                                    <div class="font-weight-bold text-gray-800">Anonymous Visitor</div>
                                                    <div class="small text-muted">No profile link</div>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($is_super_admin): ?>
                                                <td>
                                                    <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($inq['branch_name']); ?></div>
                                                    <span class="small text-muted"><?php echo htmlspecialchars($inq['city']); ?></span>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <div class="font-weight-bold text-gray-800 mb-1"><?php echo htmlspecialchars($inq['subject']); ?></div>
                                                <pre class="bg-light p-2 rounded small border text-wrap text-dark" style="font-family: inherit; max-width: 450px;"><?php echo htmlspecialchars($inq['message']); ?></pre>
                                            </td>
                                            <td class="text-center">
                                                <form method="POST" action="manage_inquiries.php" onsubmit="return confirm('Are you sure you want to delete this customer inquiry?');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="inquiry_id" value="<?php echo $inq['inquiry_id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash mr-1"></i> Delete
                                                    </button>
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
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<?php require_once 'footer.php'; ?>
