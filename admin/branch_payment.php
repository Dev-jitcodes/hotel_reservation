<?php
// admin/branch_payment.php
// Configure branch payment credentials (UPI ID & QR Code URL)

require_once 'header.php';

// Check role: Only Super Admin (Admin) and Branch Admin can access
if ($_SESSION['staff_role'] !== 'Admin' && $_SESSION['staff_role'] !== 'Branch Admin') {
    header("Location: dashboard.php");
    exit;
}

require_once 'sidebar.php';

$message = '';
$error = '';

$is_super_admin = ($_SESSION['staff_role'] === 'Admin');
$selected_branch_id = $is_super_admin ? null : $_SESSION['staff_branch_id'];

// Handle Branch Payment Config Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_payment') {
    $branch_id = $is_super_admin ? intval($_POST['branch_id'] ?? 0) : $_SESSION['staff_branch_id'];
    $upi_id = trim($_POST['upi_id'] ?? '');
    $qr_code_url = trim($_POST['qr_code_url'] ?? '');
    
    if ($branch_id <= 0) {
        $error = 'Invalid branch selected.';
    } else {
        try {
            $update_stmt = $pdo->prepare("UPDATE branches SET upi_id = ?, qr_code_url = ? WHERE branch_id = ?");
            $update_stmt->execute([
                empty($upi_id) ? null : $upi_id,
                empty($qr_code_url) ? null : $qr_code_url,
                $branch_id
            ]);
            $message = 'Branch payment configuration saved successfully!';
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch branches
$branches = [];
try {
    if ($is_super_admin) {
        $branches = $pdo->query("SELECT branch_id, branch_name, city, upi_id, qr_code_url FROM branches ORDER BY branch_name ASC")->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT branch_id, branch_name, city, upi_id, qr_code_url FROM branches WHERE branch_id = ?");
        $stmt->execute([$selected_branch_id]);
        $branches = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $error = 'Error loading branches: ' . $e->getMessage();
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
                <h5 class="m-0 font-weight-bold text-gray-800">Branch Payment Gateway Configuration</h5>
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
                <!-- Config Card -->
                <div class="col-xl-6 col-lg-8 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Configure UPI QR Code Details</h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="branch_payment.php">
                                <input type="hidden" name="action" value="save_payment">
                                
                                <?php if ($is_super_admin): ?>
                                    <div class="form-group mb-3">
                                        <label for="branch_id" class="form-label font-weight-bold">Select Branch Location</label>
                                        <select class="form-control" id="branch_id" name="branch_id" onchange="loadBranchDetails(this.value)" required>
                                            <option value="" disabled selected>Select Branch</option>
                                            <?php foreach ($branches as $branch): ?>
                                                <option value="<?php echo $branch['branch_id']; ?>" 
                                                        data-upi="<?php echo htmlspecialchars($branch['upi_id'] ?? ''); ?>"
                                                        data-qr="<?php echo htmlspecialchars($branch['qr_code_url'] ?? ''); ?>">
                                                    <?php echo htmlspecialchars($branch['branch_name'] . ' (' . $branch['city'] . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php else: ?>
                                    <!-- Branch Admin fixed view -->
                                    <div class="form-group mb-3">
                                        <label class="form-label font-weight-bold">My Branch Location</label>
                                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($branches[0]['branch_name'] . ' (' . $branches[0]['city'] . ')'); ?>" readonly>
                                        <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars($branches[0]['branch_id']); ?>">
                                    </div>
                                <?php endif; ?>

                                <div class="form-group mb-3">
                                    <label for="upi_id" class="form-label font-weight-bold">Branch Merchant UPI ID</label>
                                    <input type="text" class="form-control" id="upi_id" name="upi_id" 
                                           placeholder="e.g. homely.delhi@upi or merchant-id@bank"
                                           value="<?php echo !$is_super_admin ? htmlspecialchars($branches[0]['upi_id'] ?? '') : ''; ?>">
                                    <small class="form-text text-muted">UPI payments scanned on reservation.php will route directly to this address.</small>
                                </div>

                                <div class="form-group mb-3">
                                    <label for="qr_code_url" class="form-label font-weight-bold">Custom QR Code Image URL (Optional)</label>
                                    <input type="text" class="form-control" id="qr_code_url" name="qr_code_url" 
                                           placeholder="e.g. https://domain.com/path/to/qrcode.jpg"
                                           value="<?php echo !$is_super_admin ? htmlspecialchars($branches[0]['qr_code_url'] ?? '') : ''; ?>">
                                    <small class="form-text text-muted">Leave empty to auto-generate a dynamic UPI payment QR code based on the grand total.</small>
                                </div>

                                <button type="submit" class="btn btn-primary btn-block mt-4">
                                    <i class="fas fa-save mr-2"></i> Save Configurations
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Preview Info Panel -->
                <div class="col-xl-6 col-lg-4 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Gateway Status & Guidelines</h6>
                        </div>
                        <div class="card-body">
                            <h5>Advance Deposit Rules</h5>
                            <p class="text-muted small">Advance payments are managed at the individual branch level. Each branch admin can supply their local merchant UPI address or upload a custom static payment QR code.</p>
                            
                            <hr>
                            
                            <h5>Online Gateway Integration Status</h5>
                            <span class="badge badge-warning p-2"><i class="fas fa-exclamation-triangle mr-2"></i>Mock Sandboxed Mode</span>
                            <p class="mt-2 text-muted small">The system is operating in mockup mode. Real payment transactions route to sandboxed interfaces, and booking records are set to "Pending Approval" for UPI scans or "Paid" for mock credit cards.</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<?php require_once 'footer.php'; ?>

<?php if ($is_super_admin): ?>
<script>
function loadBranchDetails(branchId) {
    const select = document.getElementById('branch_id');
    const selectedOption = select.options[select.selectedIndex];
    
    const upi = selectedOption.getAttribute('data-upi');
    const qr = selectedOption.getAttribute('data-qr');
    
    document.getElementById('upi_id').value = upi || '';
    document.getElementById('qr_code_url').value = qr || '';
}
</script>
<?php endif; ?>
