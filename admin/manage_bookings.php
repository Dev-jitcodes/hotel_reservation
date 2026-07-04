<?php
// admin/manage_bookings.php
require_once 'header.php';
require_once 'sidebar.php';

$message = '';
$error = '';

$is_admin = ($_SESSION['staff_role'] === 'Admin');
$branch_id = $_SESSION['staff_branch_id'] ?? null;

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $valid_statuses = ['Confirmed', 'Checked_In', 'Checked_Out', 'Cancelled'];
    if ($booking_id <= 0 || !in_repeatable_check($status, $valid_statuses)) {
        $error = 'Invalid parameters.';
    } else {
        try {
            // Verify receptionist branch access
            $authorized = true;
            if (!$is_admin && $branch_id) {
                $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN rooms r ON b.room_id = r.room_id WHERE b.booking_id = ? AND r.branch_id = ?");
                $check_stmt->execute([$booking_id, $branch_id]);
                if ($check_stmt->fetchColumn() == 0) {
                    $authorized = false;
                    $error = 'Access denied: You do not have permission to manage this booking.';
                }
            }

            if ($authorized) {
                // Update booking status
                $stmt = $pdo->prepare("UPDATE bookings SET booking_status = ? WHERE booking_id = ?");
                $stmt->execute([$status, $booking_id]);

                // If checked out or cancelled, free up the room
                if ($status === 'Checked_Out' || $status === 'Cancelled') {
                    // Find the room_id
                    $room_stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE booking_id = ?");
                    $room_stmt->execute([$booking_id]);
                    $room_id = $room_stmt->fetchColumn();
                    if ($room_id) {
                        $up_room = $pdo->prepare("UPDATE rooms SET status = 'Available' WHERE room_id = ?");
                        $up_room->execute([$room_id]);
                    }
                } elseif ($status === 'Checked_In') {
                    // Mark room as occupied
                    $room_stmt = $pdo->prepare("SELECT room_id FROM bookings WHERE booking_id = ?");
                    $room_stmt->execute([$booking_id]);
                    $room_id = $room_stmt->fetchColumn();
                    if ($room_id) {
                        $up_room = $pdo->prepare("UPDATE rooms SET status = 'Occupied' WHERE room_id = ?");
                        $up_room->execute([$room_id]);
                    }
                }

                $message = 'Booking status updated successfully!';
            }
        } catch (Exception $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// Helper functions (or standard in-array check)
function in_repeatable_check($val, $arr) {
    return in_array($val, $arr, true);
}

// Fetch bookings
try {
    if ($is_admin) {
        // Super Admin fetches current month bookings for analytics & reporting
        $sql = "SELECT b.*, u.first_name, u.last_name, u.email, r.room_number, r.room_type, br.branch_name, br.city, br.branch_id, h.name as hotel_name
                FROM bookings b
                JOIN users u ON b.user_id = u.user_id
                JOIN rooms r ON b.room_id = r.room_id
                JOIN branches br ON r.branch_id = br.branch_id
                JOIN hotels h ON br.hotel_id = h.hotel_id
                WHERE YEAR(b.check_in_date) = YEAR(CURDATE()) AND MONTH(b.check_in_date) = MONTH(CURDATE())
                ORDER BY b.booking_id DESC";
        $bookings_this_month = $pdo->query($sql)->fetchAll();
        
        $total_bookings_this_month = count($bookings_this_month);
        $total_revenue_this_month = 0.0;
        foreach ($bookings_this_month as $bm) {
            if ($bm['booking_status'] !== 'Cancelled') {
                $total_revenue_this_month += (float)$bm['total_price'];
            }
        }
        
        // Fetch branches for filtering dropdown
        $branches = $pdo->query("SELECT branch_id, branch_name, city FROM branches ORDER BY branch_name ASC")->fetchAll();
    } else {
        // Staff/Branch Admin fetches normal bookings for their branch
        $sql = "SELECT b.*, u.first_name, u.last_name, u.email, r.room_number, r.room_type, br.branch_name, br.city
                FROM bookings b
                JOIN users u ON b.user_id = u.user_id
                JOIN rooms r ON b.room_id = r.room_id
                JOIN branches br ON r.branch_id = br.branch_id
                WHERE r.branch_id = ?
                ORDER BY b.booking_id DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$branch_id]);
        $bookings = $stmt->fetchAll();
        
        $upcoming_bookings = [];
        $active_bookings = [];
        $historical_bookings = [];
        
        foreach ($bookings as $b) {
            if ($b['booking_status'] === 'Confirmed' || $b['booking_status'] === 'Pending') {
                $upcoming_bookings[] = $b;
            } elseif ($b['booking_status'] === 'Checked_In') {
                $active_bookings[] = $b;
            } else {
                $historical_bookings[] = $b;
            }
        }
    }
} catch (Exception $e) {
    $bookings_this_month = [];
    $bookings = [];
    $upcoming_bookings = [];
    $active_bookings = [];
    $historical_bookings = [];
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
                <h5 class="m-0 font-weight-bold text-gray-800">Manage Bookings</h5>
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

            <?php if ($_SESSION['staff_role'] === 'Admin'): ?>
            <!-- Analytics View for Super Admin -->
            <div class="row">
                <!-- Bookings Card -->
                <div class="col-xl-6 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Bookings This Month</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="stat-bookings-count"><?php echo $total_bookings_this_month; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gross Revenue Card -->
                <div class="col-xl-6 col-md-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Gross Revenue This Month</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800" id="stat-revenue-sum">$<?php echo number_format($total_revenue_this_month, 2); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter and Sort Panel -->
            <div class="card shadow mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label for="hotel_filter" class="form-label font-weight-bold text-gray-700">Filter by Destination Hotel / Branch:</label>
                            <select class="form-control" id="hotel_filter" onchange="filterAnalyticsBookings()">
                                <option value="all">All Destination Hotels</option>
                                <?php foreach ($branches as $branch): ?>
                                    <option value="<?php echo htmlspecialchars($branch['branch_id']); ?>"><?php echo htmlspecialchars($branch['branch_name'] . ' (' . $branch['city'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 text-md-right">
                            <span class="text-muted small">Click table headers to sort records dynamically</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bookings List Table -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Monthly Revenue & Bookings Report</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive text-nowrap">
                        <table class="table table-hover table-bordered" id="analyticsTable">
                            <thead class="bg-light">
                                <tr style="cursor: pointer;">
                                    <th onclick="sortTable(0)">Booking ID <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(1)">Customer <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(2)">Destination Hotel <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(3)">Room Info <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(4)">Check-In <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(5)">Check-Out <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(6)">Revenue ($) <i class="fas fa-sort ml-1 text-muted"></i></th>
                                    <th onclick="sortTable(7)">Status <i class="fas fa-sort ml-1 text-muted"></i></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($bookings_this_month)): ?>
                                    <tr class="no-data-row">
                                        <td colspan="8" class="text-center text-muted py-4">No bookings found for the current month.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($bookings_this_month as $b): ?>
                                        <tr class="booking-row" data-branch-id="<?php echo htmlspecialchars($b['branch_id']); ?>" data-price="<?php echo htmlspecialchars($b['total_price']); ?>" data-status="<?php echo htmlspecialchars($b['booking_status']); ?>">
                                            <td class="font-weight-bold">#HM-<?php echo str_pad($b['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                             <td>
                                                 <?php
                                                 $g_name = !empty($b['guest_name']) ? $b['guest_name'] : ($b['first_name'] . ' ' . $b['last_name']);
                                                 $g_email = !empty($b['guest_email']) ? $b['guest_email'] : $b['email'];
                                                 $g_phone = !empty($b['guest_phone']) ? $b['guest_phone'] : '';
                                                 ?>
                                                 <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($g_name); ?></div>
                                                 <div class="small text-muted"><?php echo htmlspecialchars($g_email); ?><?php echo !empty($g_phone) ? ' &bull; ' . htmlspecialchars($g_phone) : ''; ?></div>
                                                 <?php if (!empty($b['special_requests'])): ?>
                                                     <div class="small text-warning mt-1"><i class="fas fa-comment-dots mr-1"></i>Req: "<?php echo htmlspecialchars($b['special_requests']); ?>"</div>
                                                 <?php endif; ?>
                                             </td>
                                             <td>
                                                 <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($b['hotel_name']); ?></div>
                                                 <div class="small text-muted"><?php echo htmlspecialchars($b['branch_name'] . ' (' . $b['city'] . ')'); ?></div>
                                             </td>
                                             <td>
                                                 <span class="badge badge-info">Room <?php echo htmlspecialchars($b['room_number']); ?></span>
                                                 <div class="small text-muted mt-1"><?php echo htmlspecialchars($b['room_type']); ?></div>
                                                 <div class="small mt-1 text-primary"><i class="fas fa-wallet mr-1"></i><?php echo htmlspecialchars($b['payment_method'] ?? 'Card'); ?>: <?php echo htmlspecialchars($b['payment_status'] ?? 'Pending'); ?></div>
                                             </td>
                                            <td><?php echo date('Y-m-d', strtotime($b['check_in_date'])); ?></td>
                                            <td><?php echo date('Y-m-d', strtotime($b['check_out_date'])); ?></td>
                                            <td class="font-weight-bold text-success" data-val="<?php echo htmlspecialchars($b['total_price']); ?>">₹<?php echo number_format($b['total_price'], 2); ?></td>
                                            <td>
                                                <?php 
                                                $status = $b['booking_status'];
                                                $badge_class = 'secondary';
                                                if ($status === 'Confirmed') $badge_class = 'primary';
                                                elseif ($status === 'Checked_In') $badge_class = 'success';
                                                elseif ($status === 'Checked_Out') $badge_class = 'info';
                                                elseif ($status === 'Cancelled') $badge_class = 'danger';
                                                ?>
                                                <span class="badge-status <?php echo $badge_class; ?>"><?php echo htmlspecialchars($status); ?></span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Client-side Filtering & Sorting Scripts -->
            <script>
                function filterAnalyticsBookings() {
                    const filterVal = document.getElementById('hotel_filter').value;
                    const rows = document.querySelectorAll('#analyticsTable tbody tr.booking-row');
                    let visibleCount = 0;
                    let revenueSum = 0.0;

                    rows.forEach(row => {
                        const branchId = row.getAttribute('data-branch-id');
                        const price = parseFloat(row.getAttribute('data-price')) || 0;
                        const status = row.getAttribute('data-status');

                        if (filterVal === 'all' || branchId === filterVal) {
                            row.style.display = '';
                            visibleCount++;
                            if (status !== 'Cancelled') {
                                revenueSum += price;
                            }
                        } else {
                            row.style.display = 'none';
                        }
                    });

                    // Update summary stats based on current filter view
                    document.getElementById('stat-bookings-count').innerText = visibleCount;
                    document.getElementById('stat-revenue-sum').innerText = '$' + revenueSum.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                    // Show no data placeholder if visible count is 0
                    let noDataRow = document.querySelector('#analyticsTable tbody tr.no-data-placeholder-row');
                    if (visibleCount === 0) {
                        if (!noDataRow) {
                            noDataRow = document.createElement('tr');
                            noDataRow.className = 'no-data-placeholder-row';
                            noDataRow.innerHTML = '<td colspan="8" class="text-center text-muted py-4">No bookings match the selected hotel filter.</td>';
                            document.querySelector('#analyticsTable tbody').appendChild(noDataRow);
                        }
                    } else if (noDataRow) {
                        noDataRow.remove();
                    }
                }

                // Simple table sort function
                let sortDirection = {};
                function sortTable(columnIndex) {
                    const table = document.getElementById("analyticsTable");
                    const tbody = table.querySelector("tbody");
                    const rows = Array.from(tbody.querySelectorAll("tr.booking-row"));

                    if (rows.length === 0) return;

                    // Toggle direction
                    sortDirection[columnIndex] = !sortDirection[columnIndex];
                    const isAscending = sortDirection[columnIndex];

                    rows.sort((rowA, rowB) => {
                        let cellA = rowA.cells[columnIndex].textContent.trim();
                        let cellB = rowB.cells[columnIndex].textContent.trim();

                        // Treat ID and Revenue numerically
                        if (columnIndex === 0) {
                            cellA = parseInt(cellA.replace('#HM-', '')) || 0;
                            cellB = parseInt(cellB.replace('#HM-', '')) || 0;
                        } else if (columnIndex === 6) {
                            cellA = parseFloat(rowA.querySelector('td:nth-child(7)').getAttribute('data-val')) || 0;
                            cellB = parseFloat(rowB.querySelector('td:nth-child(7)').getAttribute('data-val')) || 0;
                        } else if (columnIndex === 4 || columnIndex === 5) {
                            cellA = new Date(cellA);
                            cellB = new Date(cellB);
                        }

                        if (cellA < cellB) return isAscending ? -1 : 1;
                        if (cellA > cellB) return isAscending ? 1 : -1;
                        return 0;
                    });

                    // Re-append sorted rows
                    rows.forEach(row => tbody.appendChild(row));

                    const noDataRow = tbody.querySelector('.no-data-placeholder-row');
                    if (noDataRow) {
                        tbody.appendChild(noDataRow);
                    }
                }
            </script>

            <?php else: ?>
            <!-- Tab Headers -->
            <ul class="nav nav-tabs mb-4" id="bookingTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active font-weight-bold" id="upcoming-tab" data-toggle="tab" href="#upcoming" role="tab" aria-controls="upcoming" aria-selected="true">
                        <i class="fas fa-clock mr-1 text-primary"></i> Upcoming Check-Ins
                        <span class="badge badge-primary ml-1"><?php echo count($upcoming_bookings); ?></span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link font-weight-bold" id="active-tab" data-toggle="tab" href="#active" role="tab" aria-controls="active" aria-selected="false">
                        <i class="fas fa-door-open mr-1 text-success"></i> Active Guests (Checked-In)
                        <span class="badge badge-success ml-1"><?php echo count($active_bookings); ?></span>
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link font-weight-bold" id="history-tab" data-toggle="tab" href="#history" role="tab" aria-controls="history" aria-selected="false">
                        <i class="fas fa-history mr-1 text-secondary"></i> Historical & Cancelled
                        <span class="badge badge-secondary ml-1"><?php echo count($historical_bookings); ?></span>
                    </a>
                </li>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content" id="bookingTabContent">
                
                <!-- Tab 1: Upcoming Check-Ins -->
                <div class="tab-pane fade show active" id="upcoming" role="tabpanel" aria-labelledby="upcoming-tab">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Upcoming Bookings & Reservations</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive text-nowrap">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Customer</th>
                                            <th>Branch / Room</th>
                                            <th>Check-In</th>
                                            <th>Check-Out</th>
                                            <th>Total Price</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($upcoming_bookings)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">No upcoming reservations found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($upcoming_bookings as $b): ?>
                                                <?php 
                                                $status = $b['booking_status'];
                                                $badge_class = ($status === 'Confirmed') ? 'primary' : 'warning';
                                                ?>
                                                <tr>
                                                    <td>#HM-<?php echo str_pad($b['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                                    <td>
                                                        <?php
                                                        $g_name = !empty($b['guest_name']) ? $b['guest_name'] : ($b['first_name'] . ' ' . $b['last_name']);
                                                        $g_email = !empty($b['guest_email']) ? $b['guest_email'] : $b['email'];
                                                        $g_phone = !empty($b['guest_phone']) ? $b['guest_phone'] : '';
                                                        ?>
                                                        <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($g_name); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($g_email); ?><?php echo !empty($g_phone) ? ' &bull; ' . htmlspecialchars($g_phone) : ''; ?></div>
                                                        <?php if (!empty($b['special_requests'])): ?>
                                                            <div class="small text-warning mt-1"><i class="fas fa-comment-dots mr-1"></i>Req: "<?php echo htmlspecialchars($b['special_requests']); ?>"</div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($b['branch_name']); ?></div>
                                                        <div class="small text-info">Room <?php echo htmlspecialchars($b['room_number']); ?> (<?php echo htmlspecialchars($b['room_type']); ?>)</div>
                                                        <div class="small mt-1 text-primary"><i class="fas fa-wallet mr-1"></i><?php echo htmlspecialchars($b['payment_method'] ?? 'Card'); ?>: <?php echo htmlspecialchars($b['payment_status'] ?? 'Pending'); ?></div>
                                                    </td>
                                                    <td class="small"><?php echo date('Y-m-d', strtotime($b['check_in_date'])); ?></td>
                                                    <td class="small"><?php echo date('Y-m-d', strtotime($b['check_out_date'])); ?></td>
                                                    <td class="font-weight-bold">₹<?php echo number_format($b['total_price'], 2); ?></td>
                                                    <td>
                                                        <span class="badge-status <?php echo $badge_class; ?>">
                                                            <?php echo htmlspecialchars($status); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <form method="POST" action="manage_bookings.php" class="d-inline mr-1" onsubmit="return confirm('Are you sure you want to execute a live Check-In for this guest?');">
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($b['booking_id']); ?>">
                                                            <input type="hidden" name="status" value="Checked_In">
                                                            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-sign-in-alt mr-1"></i> Check In</button>
                                                        </form>
                                                        <form method="POST" action="manage_bookings.php" class="d-inline" onsubmit="return confirm('Are you sure you want to cancel this booking reservation?');">
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($b['booking_id']); ?>">
                                                            <input type="hidden" name="status" value="Cancelled">
                                                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-times-circle mr-1"></i> Cancel</button>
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

                <!-- Tab 2: Active Guests -->
                <div class="tab-pane fade" id="active" role="tabpanel" aria-labelledby="active-tab">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-success">Active Guests (Currently Checked In)</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive text-nowrap">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Customer</th>
                                            <th>Branch / Room</th>
                                            <th>Check-In</th>
                                            <th>Check-Out</th>
                                            <th>Total Price</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($active_bookings)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">No active guests checked-in.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($active_bookings as $b): ?>
                                                <tr>
                                                    <td>#HM-<?php echo str_pad($b['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                                    <td>
                                                        <?php
                                                        $g_name = !empty($b['guest_name']) ? $b['guest_name'] : ($b['first_name'] . ' ' . $b['last_name']);
                                                        $g_email = !empty($b['guest_email']) ? $b['guest_email'] : $b['email'];
                                                        $g_phone = !empty($b['guest_phone']) ? $b['guest_phone'] : '';
                                                        ?>
                                                        <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($g_name); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($g_email); ?><?php echo !empty($g_phone) ? ' &bull; ' . htmlspecialchars($g_phone) : ''; ?></div>
                                                        <?php if (!empty($b['special_requests'])): ?>
                                                            <div class="small text-warning mt-1"><i class="fas fa-comment-dots mr-1"></i>Req: "<?php echo htmlspecialchars($b['special_requests']); ?>"</div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($b['branch_name']); ?></div>
                                                        <div class="small text-info">Room <?php echo htmlspecialchars($b['room_number']); ?> (<?php echo htmlspecialchars($b['room_type']); ?>)</div>
                                                        <div class="small mt-1 text-primary"><i class="fas fa-wallet mr-1"></i><?php echo htmlspecialchars($b['payment_method'] ?? 'Card'); ?>: <?php echo htmlspecialchars($b['payment_status'] ?? 'Pending'); ?></div>
                                                    </td>
                                                    <td class="small"><?php echo date('Y-m-d', strtotime($b['check_in_date'])); ?></td>
                                                    <td class="small"><?php echo date('Y-m-d', strtotime($b['check_out_date'])); ?></td>
                                                    <td class="font-weight-bold">₹<?php echo number_format($b['total_price'], 2); ?></td>
                                                    <td>
                                                        <span class="badge-status success">
                                                            Checked In
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <form method="POST" action="manage_bookings.php" class="d-inline" onsubmit="return confirm('Are you sure you want to execute a live Check-Out for this guest?');">
                                                            <input type="hidden" name="action" value="update_status">
                                                            <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($b['booking_id']); ?>">
                                                            <input type="hidden" name="status" value="Checked_Out">
                                                            <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-sign-out-alt mr-1"></i> Check Out</button>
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

                <!-- Tab 3: Historical & Cancelled -->
                <div class="tab-pane fade" id="history" role="tabpanel" aria-labelledby="history-tab">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-secondary">Historical Reservations & Cancellations</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive text-nowrap">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Booking ID</th>
                                            <th>Customer</th>
                                            <th>Branch / Room</th>
                                            <th>Check-In</th>
                                            <th>Check-Out</th>
                                            <th>Total Price</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($historical_bookings)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">No historical records found.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($historical_bookings as $b): ?>
                                                <?php 
                                                $status = $b['booking_status'];
                                                $badge_class = ($status === 'Checked_Out') ? 'info' : 'danger';
                                                ?>
                                                <tr>
                                                    <td>#HM-<?php echo str_pad($b['booking_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                                    <td>
                                                        <?php
                                                        $g_name = !empty($b['guest_name']) ? $b['guest_name'] : ($b['first_name'] . ' ' . $b['last_name']);
                                                        $g_email = !empty($b['guest_email']) ? $b['guest_email'] : $b['email'];
                                                        $g_phone = !empty($b['guest_phone']) ? $b['guest_phone'] : '';
                                                        ?>
                                                        <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($g_name); ?></div>
                                                        <div class="small text-muted"><?php echo htmlspecialchars($g_email); ?><?php echo !empty($g_phone) ? ' &bull; ' . htmlspecialchars($g_phone) : ''; ?></div>
                                                        <?php if (!empty($b['special_requests'])): ?>
                                                            <div class="small text-warning mt-1"><i class="fas fa-comment-dots mr-1"></i>Req: "<?php echo htmlspecialchars($b['special_requests']); ?>"</div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($b['branch_name']); ?></div>
                                                        <div class="small text-info">Room <?php echo htmlspecialchars($b['room_number']); ?> (<?php echo htmlspecialchars($b['room_type']); ?>)</div>
                                                        <div class="small mt-1 text-primary"><i class="fas fa-wallet mr-1"></i><?php echo htmlspecialchars($b['payment_method'] ?? 'Card'); ?>: <?php echo htmlspecialchars($b['payment_status'] ?? 'Pending'); ?></div>
                                                    </td>
                                                    <td class="small"><?php echo date('Y-m-d', strtotime($b['check_in_date'])); ?></td>
                                                    <td class="small"><?php echo date('Y-m-d', strtotime($b['check_out_date'])); ?></td>
                                                    <td class="font-weight-bold">₹<?php echo number_format($b['total_price'], 2); ?></td>
                                                    <td>
                                                        <span class="badge-status <?php echo $badge_class; ?>">
                                                            <?php echo htmlspecialchars($status === 'Checked_Out' ? 'Checked Out' : $status); ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-center text-muted small">-</td>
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
            <?php endif; ?>

        </div>
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<?php require_once 'footer.php'; ?>
