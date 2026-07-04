<?php
// admin/manage_staff.php
require_once 'header.php';
if ($_SESSION['staff_role'] !== 'Admin' && $_SESSION['staff_role'] !== 'Branch Admin') {
    header("Location: manage_bookings.php");
    exit;
}
require_once 'sidebar.php';

$message = '';
$error = '';
$is_super_admin = ($_SESSION['staff_role'] === 'Admin');

// Helper to map DB role_type to UI display
function get_role_label($role_type) {
    if ($role_type === 'super_admin') return 'Admin';
    if ($role_type === 'branch_admin') return 'Branch Admin';
    if ($role_type === 'receptionist') return 'Receptionist';
    if ($role_type === 'attendant (housekeeping/etc)') return 'Attendant';
    return 'Other Staff';
}

// Handle add staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Split full name
    $name_parts = explode(' ', $name, 2);
    $first_name = $name_parts[0];
    $last_name = $name_parts[1] ?? '';

    if ($is_super_admin) {
        $role_type = 'branch_admin';
        $branch_id = isset($_POST['branch_id']) && $_POST['branch_id'] !== 'NULL' ? intval($_POST['branch_id']) : null;
        $assigned_admin_id = null;
    } else {
        $ui_role = $_POST['role'] ?? 'Receptionist';
        if ($ui_role === 'Receptionist') {
            $role_type = 'receptionist';
        } elseif ($ui_role === 'Attendant') {
            $role_type = 'attendant (housekeeping/etc)';
        } else {
            $role_type = 'other_staff';
        }
        $branch_id = $_SESSION['staff_branch_id'];
        $assigned_admin_id = $_SESSION['staff_id']; // Assigned under this branch admin
    }

    if (empty($name) || empty($email) || empty($password) || ($is_super_admin && is_null($branch_id))) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            // Check if email already exists in users table
            $check_email = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $check_email->execute([$email]);
            if ($check_email->fetchColumn() > 0) {
                $error = 'A user or staff member with this email already exists.';
            } else {
                // Fetch branch name
                $branch_name = null;
                if ($branch_id) {
                    $b_stmt = $pdo->prepare("SELECT branch_name FROM branches WHERE branch_id = ?");
                    $b_stmt->execute([$branch_id]);
                    $branch_name = $b_stmt->fetchColumn() ?: null;
                }

                // Format password
                if ($role_type === 'branch_admin') {
                    $pwd = $password; // Plaintext for Branch Admin
                } else {
                    $pwd = password_hash($password, PASSWORD_BCRYPT);
                }

                // Generate unique staff ID
                $staff_id_str = 'STF' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);

                $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, role_type, branch_id, staff_id, branch_name, assigned_admin_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$first_name, $last_name, $email, $pwd, $role_type, $branch_id, $staff_id_str, $branch_name, $assigned_admin_id]);
                
                $message = 'Staff member registered successfully!';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle edit staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $staff_id = intval($_POST['staff_id'] ?? 0); // user_id in users table
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Split full name
    $name_parts = explode(' ', $name, 2);
    $first_name = $name_parts[0];
    $last_name = $name_parts[1] ?? '';

    if ($is_super_admin) {
        $role_type = 'branch_admin';
        $branch_id = isset($_POST['branch_id']) && $_POST['branch_id'] !== 'NULL' ? intval($_POST['branch_id']) : null;
        $assigned_admin_id = null;
    } else {
        $ui_role = $_POST['role'] ?? 'Receptionist';
        if ($ui_role === 'Receptionist') {
            $role_type = 'receptionist';
        } elseif ($ui_role === 'Attendant') {
            $role_type = 'attendant (housekeeping/etc)';
        } else {
            $role_type = 'other_staff';
        }
        $branch_id = $_SESSION['staff_branch_id'];
        $assigned_admin_id = $_SESSION['staff_id'];
    }

    if ($staff_id <= 0 || empty($name) || empty($email) || ($is_super_admin && is_null($branch_id))) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            // Check if email already exists for another user
            $check_email = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND user_id != ?");
            $check_email->execute([$email, $staff_id]);
            if ($check_email->fetchColumn() > 0) {
                $error = 'A user or staff member with this email already exists.';
            } else {
                // Verify authorization
                $authorized = false;
                if ($is_super_admin) {
                    // Super admin can only edit branch_admin accounts
                    $check_auth = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id = ? AND role_type = 'branch_admin'");
                    $check_auth->execute([$staff_id]);
                    if ($check_auth->fetchColumn() > 0) {
                        $authorized = true;
                    }
                } else {
                    // Branch admin can only edit staff assigned under them
                    $check_auth = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id = ? AND assigned_admin_id = ? AND role_type IN ('receptionist', 'attendant (housekeeping/etc)', 'other_staff')");
                    $check_auth->execute([$staff_id, $_SESSION['staff_id']]);
                    if ($check_auth->fetchColumn() > 0) {
                        $authorized = true;
                    }
                }

                if ($authorized) {
                    // Fetch branch name
                    $branch_name = null;
                    if ($branch_id) {
                        $b_stmt = $pdo->prepare("SELECT branch_name FROM branches WHERE branch_id = ?");
                        $b_stmt->execute([$branch_id]);
                        $branch_name = $b_stmt->fetchColumn() ?: null;
                    }

                    if (!empty($password)) {
                        if ($role_type === 'branch_admin') {
                            $pwd = $password; // Plaintext
                        } else {
                            $pwd = password_hash($password, PASSWORD_BCRYPT);
                        }
                        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, password = ?, branch_id = ?, role_type = ?, branch_name = ? WHERE user_id = ?");
                        $stmt->execute([$first_name, $last_name, $email, $pwd, $branch_id, $role_type, $branch_name, $staff_id]);
                    } else {
                        $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, branch_id = ?, role_type = ?, branch_name = ? WHERE user_id = ?");
                        $stmt->execute([$first_name, $last_name, $email, $branch_id, $role_type, $branch_name, $staff_id]);
                    }
                    $message = 'Staff member updated successfully!';
                } else {
                    $error = 'Access denied: You do not have permission to modify this staff member.';
                }
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Handle delete staff
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $staff_id = intval($_POST['staff_id'] ?? 0);
    if ($staff_id <= 0) {
        $error = 'Invalid staff ID.';
    } else {
        try {
            $authorized = false;
            if ($is_super_admin) {
                // Super admin can only delete branch_admin accounts
                $check_auth = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id = ? AND role_type = 'branch_admin'");
                $check_auth->execute([$staff_id]);
                if ($check_auth->fetchColumn() > 0) {
                    $authorized = true;
                }
            } else {
                // Branch admin can only delete staff assigned under them
                $check_auth = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_id = ? AND assigned_admin_id = ? AND role_type IN ('receptionist', 'attendant (housekeeping/etc)', 'other_staff')");
                $check_auth->execute([$staff_id, $_SESSION['staff_id']]);
                if ($check_auth->fetchColumn() > 0) {
                    $authorized = true;
                }
            }

            if ($authorized) {
                $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
                $stmt->execute([$staff_id]);
                $message = 'Staff member deleted successfully!';
            } else {
                $error = 'Access denied: You do not have permission to delete this staff member.';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Fetch branches for dropdown
try {
    if ($is_super_admin) {
        $branches = $pdo->query("SELECT branch_id, branch_name FROM branches ORDER BY branch_name ASC")->fetchAll();
    } else {
        $stmt = $pdo->prepare("SELECT branch_id, branch_name FROM branches WHERE branch_id = ?");
        $stmt->execute([$_SESSION['staff_branch_id']]);
        $branches = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $branches = [];
}

// Fetch staff members
try {
    if ($is_super_admin) {
        // Super admin views only Branch Admins
        $staff_list = $pdo->query("SELECT * FROM users WHERE role_type = 'branch_admin' ORDER BY first_name ASC, last_name ASC")->fetchAll();
    } else {
        // Branch admin views only staff assigned under them
        $stmt = $pdo->prepare("SELECT * FROM users WHERE assigned_admin_id = ? AND role_type IN ('receptionist', 'attendant (housekeeping/etc)', 'other_staff') ORDER BY role_type ASC, first_name ASC, last_name ASC");
        $stmt->execute([$_SESSION['staff_id']]);
        $staff_list = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $staff_list = [];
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
                <h5 class="m-0 font-weight-bold text-gray-800">
                    <?php echo $is_super_admin ? 'Manage Branch Admins' : 'Manage Branch Staff'; ?>
                </h5>
            </div>
        </nav>

        <!-- Begin Page Content -->
        <div class="container-fluid">
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Add Staff Form -->
                <div class="col-xl-4 col-lg-5 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <?php echo $is_super_admin ? 'Add New Branch Admin' : 'Add New Staff Member'; ?>
                            </h6>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="manage_staff.php">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="form-group mb-3">
                                    <label for="name" class="form-label font-weight-bold">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" required placeholder="e.g. Anil Kumar">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="email" class="form-label font-weight-bold">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required placeholder="name@hotelhomely.com">
                                </div>

                                <div class="form-group mb-3">
                                    <label for="password" class="form-label font-weight-bold">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required placeholder="Minimum 6 characters">
                                </div>

                                <?php if ($is_super_admin): ?>
                                    <!-- Super admin implicitly adds Branch Admin -->
                                    <input type="hidden" name="role" value="Branch Admin">
                                    
                                    <div class="form-group mb-3">
                                        <label for="branch_id" class="form-label font-weight-bold">Assigned Branch</label>
                                        <select class="form-control" id="branch_id" name="branch_id" required>
                                            <option value="" disabled selected>Select Branch</option>
                                            <?php foreach ($branches as $branch): ?>
                                                <option value="<?php echo htmlspecialchars($branch['branch_id']); ?>">
                                                    <?php echo htmlspecialchars($branch['branch_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php else: ?>
                                    <!-- Branch admin adds Receptionist, Attendant, or Other Staff -->
                                    <div class="form-group mb-3">
                                        <label for="role" class="form-label font-weight-bold">Role</label>
                                        <select class="form-control" id="role" name="role" required>
                                            <option value="Receptionist">Receptionist</option>
                                            <option value="Attendant">Attendant (Housekeeping/etc)</option>
                                            <option value="Other Staff">Other Staff</option>
                                        </select>
                                    </div>
                                    <!-- Automatically set branch to logged-in Branch Admin's branch -->
                                    <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars($_SESSION['staff_branch_id']); ?>">
                                <?php endif; ?>

                                <button type="submit" class="btn btn-primary btn-block mt-4">
                                    <i class="fas fa-plus mr-2"></i> Register Staff
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Staff List -->
                <div class="col-xl-8 col-lg-7 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <?php echo $is_super_admin ? 'Respective Branch Admins' : 'Respective Branch Staff'; ?>
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Staff ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Branch</th>
                                            <?php if ($is_super_admin): ?>
                                                <th>Password (Plaintext)</th>
                                            <?php endif; ?>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($staff_list)): ?>
                                            <tr>
                                                <td colspan="<?php echo $is_super_admin ? '7' : '6'; ?>" class="text-center text-muted">
                                                    No staff members registered.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($staff_list as $staff): ?>
                                                <?php 
                                                $role_type = $staff['role_type'];
                                                $ui_role = get_role_label($role_type);
                                                
                                                $badge_class = 'info';
                                                if ($role_type === 'super_admin') $badge_class = 'success';
                                                elseif ($role_type === 'branch_admin') $badge_class = 'primary';
                                                elseif ($role_type === 'attendant (housekeeping/etc)') $badge_class = 'warning';
                                                elseif ($role_type === 'other_staff') $badge_class = 'secondary';
                                                
                                                $full_name = trim($staff['first_name'] . ' ' . $staff['last_name']);
                                                ?>
                                                <tr>
                                                    <td><code><?php echo htmlspecialchars($staff['staff_id'] ?? 'N/A'); ?></code></td>
                                                    <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($full_name); ?></td>
                                                    <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                                    <td>
                                                        <span class="badge badge-<?php echo $badge_class; ?> px-2 py-1">
                                                            <?php echo htmlspecialchars($ui_role); ?>
                                                        </span>
                                                    </td>
                                                    <td class="small"><?php echo htmlspecialchars($staff['branch_name'] ?? 'Global'); ?></td>
                                                    <?php if ($is_super_admin): ?>
                                                        <td>
                                                            <code class="text-dark font-weight-bold"><?php echo htmlspecialchars($staff['password']); ?></code>
                                                        </td>
                                                    <?php endif; ?>
                                                    <td class="text-center text-nowrap">
                                                        <button type="button" class="btn btn-sm btn-primary edit-staff-btn"
                                                                data-id="<?php echo htmlspecialchars($staff['user_id']); ?>"
                                                                data-name="<?php echo htmlspecialchars($full_name); ?>"
                                                                data-email="<?php echo htmlspecialchars($staff['email']); ?>"
                                                                data-role="<?php echo htmlspecialchars($ui_role); ?>"
                                                                data-branch="<?php echo htmlspecialchars($staff['branch_id']); ?>"
                                                                data-toggle="modal" data-target="#editStaffModal">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </button>
                                                        
                                                        <form method="POST" action="manage_staff.php" class="d-inline ml-1" onsubmit="return confirm('Are you sure you want to remove this staff member?');">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="staff_id" value="<?php echo htmlspecialchars($staff['user_id']); ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger">
                                                                <i class="fas fa-trash"></i> Delete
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
            </div>

        </div>
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<!-- Edit Staff Modal -->
<div class="modal fade" id="editStaffModal" tabindex="-1" role="dialog" aria-labelledby="editStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold text-primary" id="editStaffModalLabel">Edit Staff Details</h5>
                <button class="close" type="button" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <form method="POST" action="manage_staff.php">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit_staff_id" name="staff_id">
                
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="edit_name" class="form-label font-weight-bold">Full Name</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required placeholder="e.g. Anil Kumar">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_email" class="form-label font-weight-bold">Email Address</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required placeholder="name@hotelhomely.com">
                    </div>

                    <div class="form-group mb-3">
                        <label for="edit_password" class="form-label font-weight-bold">Password</label>
                        <input type="password" class="form-control" id="edit_password" name="password" placeholder="Leave blank to keep current password">
                        <small class="form-text text-muted">Only fill this if you want to update the staff password.</small>
                    </div>

                    <?php if ($is_super_admin): ?>
                        <input type="hidden" name="role" value="Branch Admin">
                        
                        <div class="form-group mb-3">
                            <label for="edit_branch_id" class="form-label font-weight-bold">Assigned Branch</label>
                            <select class="form-control" id="edit_branch_id" name="branch_id" required>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?php echo htmlspecialchars($branch['branch_id']); ?>">
                                        <?php echo htmlspecialchars($branch['branch_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="form-group mb-3">
                            <label for="edit_role" class="form-label font-weight-bold">Role</label>
                            <select class="form-control" id="edit_role" name="role" required>
                                <option value="Receptionist">Receptionist</option>
                                <option value="Attendant">Attendant (Housekeeping/etc)</option>
                                <option value="Other Staff">Other Staff</option>
                            </select>
                        </div>
                        <input type="hidden" name="branch_id" value="<?php echo htmlspecialchars($_SESSION['staff_branch_id']); ?>">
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
document.addEventListener('DOMContentLoaded', function() {
    // Populate Edit Staff Modal
    $('.edit-staff-btn').on('click', function() {
        var id = $(this).data('id');
        var name = $(this).data('name');
        var email = $(this).data('email');
        var role = $(this).data('role');
        var branch = $(this).data('branch');
        
        $('#edit_staff_id').val(id);
        $('#edit_name').val(name);
        $('#edit_email').val(email);
        $('#edit_role').val(role);
        $('#edit_branch_id').val(branch);
        
        // Reset password field
        $('#edit_password').val('');
    });
});
</script>
