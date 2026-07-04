<?php
// admin/dashboard.php
require_once 'header.php';
require_once 'sidebar.php';

$is_admin = ($_SESSION['staff_role'] === 'Admin');
$branch_id = $_SESSION['staff_branch_id'] ?? null;

// Fetch stats for the 4 overview cards
try {
    // 1. Monthly Earnings (last 30 days)
    if ($is_admin) {
        $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out') AND check_in_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
        $monthly_earnings = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(b.total_price), 0) FROM bookings b JOIN rooms r ON b.room_id = r.room_id WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out') AND b.check_in_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) AND r.branch_id = ?");
        $stmt->execute([$branch_id]);
        $monthly_earnings = $stmt->fetchColumn();
    }

    // 2. Annual Earnings (current year)
    if ($is_admin) {
        $stmt = $pdo->query("SELECT COALESCE(SUM(total_price), 0) FROM bookings WHERE booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out') AND YEAR(check_in_date) = YEAR(CURDATE())");
        $annual_earnings = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(b.total_price), 0) FROM bookings b JOIN rooms r ON b.room_id = r.room_id WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out') AND YEAR(b.check_in_date) = YEAR(CURDATE()) AND r.branch_id = ?");
        $stmt->execute([$branch_id]);
        $annual_earnings = $stmt->fetchColumn();
    }

    // 3. Branches count
    if ($is_admin) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM branches");
        $branches_count = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM branches WHERE branch_id = ?");
        $stmt->execute([$branch_id]);
        $branches_count = $stmt->fetchColumn();
    }

    // 4. Rooms count
    if ($is_admin) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM rooms");
        $rooms_count = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE branch_id = ?");
        $stmt->execute([$branch_id]);
        $rooms_count = $stmt->fetchColumn();
    }

    // Query A: Total financial revenue by branch
    if ($is_admin) {
        $sql_branch_revenue = "SELECT br.branch_name, br.city, COALESCE(SUM(b.total_price), 0) AS rev
                               FROM bookings b
                               JOIN rooms r ON b.room_id = r.room_id
                               JOIN branches br ON r.branch_id = br.branch_id
                               WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out')
                               GROUP BY br.branch_id";
        $branch_revs = $pdo->query($sql_branch_revenue)->fetchAll();
    } else {
        $sql_branch_revenue = "SELECT br.branch_name, br.city, COALESCE(SUM(b.total_price), 0) AS rev
                               FROM bookings b
                               JOIN rooms r ON b.room_id = r.room_id
                               JOIN branches br ON r.branch_id = br.branch_id
                               WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out') AND br.branch_id = ?
                               GROUP BY br.branch_id";
        $stmt = $pdo->prepare($sql_branch_revenue);
        $stmt->execute([$branch_id]);
        $branch_revs = $stmt->fetchAll();
    }

    // Query B: Monthly Revenue trends (Last 6 Months)
    if ($is_admin) {
        $sql_monthly = "SELECT DATE_FORMAT(b.created_at, '%Y-%m') AS month_label, COALESCE(SUM(b.total_price), 0) AS rev
                        FROM bookings b
                        WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out')
                          AND b.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                        GROUP BY month_label
                        ORDER BY month_label ASC";
        $monthly_revs = $pdo->query($sql_monthly)->fetchAll();
    } else {
        $sql_monthly = "SELECT DATE_FORMAT(b.created_at, '%Y-%m') AS month_label, COALESCE(SUM(b.total_price), 0) AS rev
                        FROM bookings b
                        JOIN rooms r ON b.room_id = r.room_id
                        WHERE b.booking_status IN ('Confirmed', 'Checked_In', 'Checked_Out')
                          AND b.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                          AND r.branch_id = ?
                        GROUP BY month_label
                        ORDER BY month_label ASC";
        $stmt = $pdo->prepare($sql_monthly);
        $stmt->execute([$branch_id]);
        $monthly_revs = $stmt->fetchAll();
    }

    // Query C: Occupancy Rate comparisons by Branch
    if ($is_admin) {
        $sql_occupancy = "SELECT br.branch_name, br.city, COUNT(r.room_id) AS tot, SUM(CASE WHEN r.status = 'Occupied' THEN 1 ELSE 0 END) AS occ
                          FROM rooms r
                          JOIN branches br ON r.branch_id = br.branch_id
                          GROUP BY br.branch_id";
        $occupancies = $pdo->query($sql_occupancy)->fetchAll();
    } else {
        $sql_occupancy = "SELECT br.branch_name, br.city, COUNT(r.room_id) AS tot, SUM(CASE WHEN r.status = 'Occupied' THEN 1 ELSE 0 END) AS occ
                          FROM rooms r
                          JOIN branches br ON r.branch_id = br.branch_id
                          WHERE br.branch_id = ?
                          GROUP BY br.branch_id";
        $stmt = $pdo->prepare($sql_occupancy);
        $stmt->execute([$branch_id]);
        $occupancies = $stmt->fetchAll();
    }

} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error loading analytics data: " . htmlspecialchars($e->getMessage()) . "</div>";
    $monthly_earnings = 0;
    $annual_earnings = 0;
    $branches_count = 0;
    $rooms_count = 0;
    $branch_revs = [];
    $monthly_revs = [];
    $occupancies = [];
}

$branch_name = '';
if (!$is_admin && $branch_id) {
    try {
        $stmt = $pdo->prepare("SELECT branch_name, city FROM branches WHERE branch_id = ?");
        $stmt->execute([$branch_id]);
        $branch_row = $stmt->fetch();
        if ($branch_row) {
            $branch_name = $branch_row['branch_name'] . ' (' . $branch_row['city'] . ')';
        }
    } catch (Exception $e) {
        // ignore
    }
}

// Map PHP data for ChartJS injection
$labelsA = array_column($branch_revs, 'branch_name');
$dataA = array_column($branch_revs, 'rev');

// Process month labels for nice rendering (e.g. 2026-06 to Jun 2026)
$labelsB = [];
$dataB = [];
foreach ($monthly_revs as $m) {
    $dateObj = DateTime::createFromFormat('Y-m-d', $m['month_label'] . '-01');
    $labelsB[] = $dateObj ? $dateObj->format('M Y') : $m['month_label'];
    $dataB[] = (float)$m['rev'];
}

$labelsC = array_column($occupancies, 'branch_name');
$dataC = [];
foreach ($occupancies as $occ) {
    $pct = $occ['tot'] > 0 ? round(($occ['occ'] / $occ['tot']) * 100, 2) : 0;
    $dataC[] = $pct;
}
?>

<!-- Content Wrapper -->
<div id="content-wrapper" class="d-flex flex-column">

    <!-- Main Content -->
    <div id="content">

        <!-- Topbar -->
        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">

            <!-- Sidebar Toggle (Topbar) -->
            <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                <i class="fa fa-bars"></i>
            </button>

            <!-- Topbar Title -->
            <div class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100">
                <h5 class="m-0 font-weight-bold text-gray-800"><?php echo $is_admin ? 'System Analytics Dashboard' : htmlspecialchars($branch_name) . ' Analytics Dashboard'; ?></h5>
            </div>

            <!-- Topbar Navbar -->
            <ul class="navbar-nav ml-auto">

                <!-- Nav Item - Alerts -->
                <li class="nav-item dropdown no-arrow mx-1">
                    <a class="nav-link dropdown-toggle" href="#" id="alertsDropdown" role="button"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-bell fa-fw"></i>
                        <span class="badge badge-danger badge-counter">3</span>
                    </a>
                    <div class="dropdown-list dropdown-menu dropdown-menu-right shadow animated--grow-in"
                        aria-labelledby="alertsDropdown">
                        <h6 class="dropdown-header">Alerts Center</h6>
                        <a class="dropdown-item d-flex align-items-center" href="#">
                            <div class="mr-3">
                                <div class="icon-circle bg-primary">
                                    <i class="fas fa-file-alt text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="small text-gray-500">June 24, 2026</div>
                                <span class="font-weight-bold">Financial report for this month is ready to download!</span>
                            </div>
                        </a>
                        <a class="dropdown-item d-flex align-items-center" href="#">
                            <div class="mr-3">
                                <div class="icon-circle bg-success">
                                    <i class="fas fa-donate text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="small text-gray-500">June 23, 2026</div>
                                New room booking recorded at Delhi Diplomatic Enclave.
                            </div>
                        </a>
                        <a class="dropdown-item d-flex align-items-center" href="#">
                            <div class="mr-3">
                                <div class="icon-circle bg-warning">
                                    <i class="fas fa-exclamation-triangle text-white"></i>
                                </div>
                            </div>
                            <div>
                                <div class="small text-gray-500">June 20, 2026</div>
                                Goa Candolim Beach Room G102 requires maintenance check.
                            </div>
                        </a>
                    </div>
                </li>

                <div class="topbar-divider d-none d-sm-block"></div>

                <!-- Nav Item - User Information -->
                <li class="nav-item dropdown no-arrow">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo htmlspecialchars($_SESSION['staff_name']); ?></span>
                        <div class="small d-none d-lg-block text-gray-500 text-right"><?php echo htmlspecialchars($_SESSION['staff_role']); ?></div>
                        <img class="img-profile rounded-circle ml-2" src="img/undraw_profile.svg" width="32" height="32" alt="User avatar">
                    </a>
                    <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                        aria-labelledby="userDropdown">
                        <a class="dropdown-item" href="#">
                            <i class="fas fa-user fa-sm fa-fw mr-2 text-gray-400"></i> Profile
                        </a>
                        <a class="dropdown-item" href="#">
                            <i class="fas fa-cogs fa-sm fa-fw mr-2 text-gray-400"></i> Settings
                        </a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                            <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i> Logout
                        </a>
                    </div>
                </li>

            </ul>

        </nav>
        <!-- End of Topbar -->

        <!-- Begin Page Content -->
        <div class="container-fluid">

            <!-- Page Heading -->
            <div class="d-sm-flex align-items-center justify-content-between mb-4">
                <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
                <a href="#" onclick="window.print(); return false;" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
                    <i class="fas fa-download fa-sm text-white-50"></i> Generate Report
                </a>
            </div>

            <!-- Content Row (Stat Cards) -->
            <div class="row">

                <!-- Earnings (Monthly) Card -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Earnings (Monthly - Last 30 Days)</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($monthly_earnings, 2); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Earnings (Annual) Card -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Earnings (Annual - Current Year)</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($annual_earnings, 2); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Branches Count Card -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Branches
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo htmlspecialchars($branches_count); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-hotel fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Active Rooms Count Card -->
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Active Managed Rooms</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo htmlspecialchars($rooms_count); ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-bed fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Row (Charts Grid) -->
            <div class="row">

                <!-- Line Chart: Monthly Revenue Trends (Query B) -->
                <div class="col-xl-8 col-lg-7">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">Multi-Month Income Trends (Last 6 Months)</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-area" style="position: relative; height: 320px;">
                                <canvas id="revenueTrendChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Doughnut Chart: Revenue share by branch (Query A) -->
                <div class="col-xl-4 col-lg-5">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">Revenue by Branch</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-pie pt-4 pb-2" style="position: relative; height: 260px;">
                                <canvas id="revenueShareChart"></canvas>
                            </div>
                            <div class="mt-4 text-center small" id="revenueShareLegend">
                                <!-- Dynamic Legend -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Row (Occupancy Comparisons & Details Table) -->
            <div class="row">

                <!-- Bar Chart: Occupancy Rate comparisons by Branch (Query C) -->
                <div class="col-xl-7 col-lg-6">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-primary">Branch Occupancy Comparison (%)</h6>
                        </div>
                        <div class="card-body">
                            <div class="chart-bar" style="position: relative; height: 320px;">
                                <canvas id="occupancyComparisonChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Branch Metrics Quick Info Panel -->
                <div class="col-xl-5 col-lg-6">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">Branch Analytics Summary</h6>
                        </div>
                        <div class="card-body" style="min-height: 320px;">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Branch</th>
                                            <th>City</th>
                                            <th class="text-right">Revenue</th>
                                            <th class="text-right">Occupancy</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        // Merge Branch Revenue and Occupancy for listing
                                        $summary_map = [];
                                        foreach ($occupancies as $occ) {
                                            $name = $occ['branch_name'];
                                            $summary_map[$name] = [
                                                'city' => $occ['city'],
                                                'tot' => $occ['tot'],
                                                'occ' => $occ['occ'],
                                                'rev' => 0.00
                                            ];
                                        }
                                        foreach ($branch_revs as $br_rev) {
                                            $name = $br_rev['branch_name'];
                                            if (isset($summary_map[$name])) {
                                                $summary_map[$name]['rev'] = (float)$br_rev['rev'];
                                            }
                                        }

                                        if (empty($summary_map)): 
                                        ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">No branch statistics available.</td>
                                            </tr>
                                        <?php 
                                        else:
                                            foreach ($summary_map as $branch_name => $data):
                                                $occ_rate = $data['tot'] > 0 ? round(($data['occ'] / $data['tot']) * 100, 1) : 0;
                                                $badge_class = 'danger';
                                                if ($occ_rate >= 75) {
                                                    $badge_class = 'success';
                                                } elseif ($occ_rate >= 40) {
                                                    $badge_class = 'warning';
                                                }
                                        ?>
                                            <tr>
                                                <td class="font-weight-bold text-gray-800"><?php echo htmlspecialchars($branch_name); ?></td>
                                                <td><?php echo htmlspecialchars($data['city']); ?></td>
                                                <td class="text-right font-weight-bold">₹<?php echo number_format($data['rev'], 2); ?></td>
                                                <td class="text-right">
                                                    <span class="badge-status <?php echo $badge_class; ?>">
                                                        <?php echo $occ_rate; ?>%
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php 
                                            endforeach;
                                        endif; 
                                        ?>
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

<?php require_once 'footer.php'; ?>

<!-- ChartJS Configuration Injections -->
<script>
// Styling Defaults to match custom theme
Chart.defaults.global.defaultFontFamily = 'Outfit', '-apple-system,system-ui,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif';
Chart.defaults.global.defaultFontColor = '#858796';

function number_format(number, decimals, dec_point, thousands_sep) {
    number = (number + '').replace(',', '').replace(' ', '');
    var n = !isFinite(+number) ? 0 : +number,
        prec = !isFinite(+decimals) ? 0 : Math.abs(decimals),
        sep = (typeof thousands_sep === 'undefined') ? ',' : thousands_sep,
        dec = (typeof dec_point === 'undefined') ? '.' : dec_point,
        s = '',
        toFixedFix = function(n, prec) {
            var k = Math.pow(10, prec);
            return '' + Math.round(n * k) / k;
        };
    s = (prec ? toFixedFix(n, prec) : '' + Math.round(n)).split('.');
    if (s[0].length > 3) {
        s[0] = s[0].replace(/\B(?=(?:\d{3})+(?!\d))/g, sep);
    }
    if ((s[1] || '').length < prec) {
        s[1] = s[1] || '';
        s[1] += new Array(prec - s[1].length + 1).join('0');
    }
    return s.join(dec);
}

// 1. Query B: Line Chart (Monthly Income Trends)
var ctxB = document.getElementById("revenueTrendChart");
var labelsB = <?php echo json_encode($labelsB); ?>;
var dataB = <?php echo json_encode($dataB); ?>;

if (labelsB.length === 0) {
    labelsB = ["No Data"];
    dataB = [0];
}

var lineChart = new Chart(ctxB, {
    type: 'line',
    data: {
        labels: labelsB,
        datasets: [{
            label: "Monthly Revenue",
            lineTension: 0.3,
            backgroundColor: "rgba(79, 70, 229, 0.05)",
            borderColor: "rgba(79, 70, 229, 1)",
            pointRadius: 4,
            pointBackgroundColor: "rgba(79, 70, 229, 1)",
            pointBorderColor: "rgba(79, 70, 229, 1)",
            pointHoverRadius: 4,
            pointHoverBackgroundColor: "rgba(79, 70, 229, 1)",
            pointHoverBorderColor: "rgba(79, 70, 229, 1)",
            pointHitRadius: 10,
            pointBorderWidth: 2,
            data: dataB,
        }],
    },
    options: {
        maintainAspectRatio: false,
        layout: {
            padding: { left: 10, right: 25, top: 15, bottom: 0 }
        },
        scales: {
            xAxes: [{
                gridLines: { display: false, drawBorder: false },
                ticks: { maxTicksLimit: 7 }
            }],
            yAxes: [{
                ticks: {
                    maxTicksLimit: 5,
                    padding: 10,
                    callback: function(value) { return '₹' + number_format(value); }
                },
                gridLines: {
                    color: "rgb(234, 236, 244)",
                    zeroLineColor: "rgb(234, 236, 244)",
                    drawBorder: false,
                    borderDash: [2],
                    zeroLineBorderDash: [2]
                }
            }],
        },
        legend: { display: false },
        tooltips: {
            backgroundColor: "rgb(255,255,255)",
            bodyFontColor: "#858796",
            titleMarginBottom: 10,
            titleFontColor: '#6e707e',
            titleFontSize: 14,
            borderColor: '#dddfeb',
            borderWidth: 1,
            xPadding: 15,
            yPadding: 15,
            displayColors: false,
            intersect: false,
            mode: 'index',
            caretPadding: 10,
            callbacks: {
                label: function(tooltipItem, chart) {
                    var datasetLabel = chart.datasets[tooltipItem.datasetIndex].label || '';
                    return datasetLabel + ': ₹' + number_format(tooltipItem.yLabel);
                }
            }
        }
    }
});

// 2. Query A: Doughnut Chart (Revenue by Branch)
var ctxA = document.getElementById("revenueShareChart");
var labelsA = <?php echo json_encode($labelsA); ?>;
var dataA = <?php echo json_encode($dataA); ?>;

// Vibrant HSL Palette mapped to colors
var paletteColors = ['#4f46e5', '#10b981', '#f59e0b', '#ec4899', '#06b6d4', '#8b5cf6'];
var hoverColors = ['#4338ca', '#059669', '#d97706', '#db2777', '#0891b2', '#7c3aed'];

if (labelsA.length === 0) {
    labelsA = ["No Data"];
    dataA = [0];
}

var doughnutChart = new Chart(ctxA, {
    type: 'doughnut',
    data: {
        labels: labelsA,
        datasets: [{
            data: dataA,
            backgroundColor: paletteColors.slice(0, labelsA.length),
            hoverBackgroundColor: hoverColors.slice(0, labelsA.length),
            hoverBorderColor: "rgba(234, 236, 244, 1)",
        }],
    },
    options: {
        maintainAspectRatio: false,
        tooltips: {
            backgroundColor: "rgb(255,255,255)",
            bodyFontColor: "#858796",
            borderColor: '#dddfeb',
            borderWidth: 1,
            xPadding: 15,
            yPadding: 15,
            displayColors: false,
            caretPadding: 10,
            callbacks: {
                label: function(tooltipItem, data) {
                    var label = data.labels[tooltipItem.index] || '';
                    var val = data.datasets[tooltipItem.datasetIndex].data[tooltipItem.index];
                    return label + ': ₹' + number_format(val);
                }
            }
        },
        legend: { display: false },
        cutoutPercentage: 75,
    },
});

// Generate Custom Legend
var legendContainer = document.getElementById("revenueShareLegend");
var legendHtml = '';
for (var i = 0; i < labelsA.length; i++) {
    legendHtml += '<span class="mr-2 d-inline-block"><i class="fas fa-circle" style="color:' + paletteColors[i % paletteColors.length] + '"></i> ' + labelsA[i] + '</span>';
}
legendContainer.innerHTML = legendHtml;

// 3. Query C: Bar Chart (Occupancy Rate Comparison)
var ctxC = document.getElementById("occupancyComparisonChart");
var labelsC = <?php echo json_encode($labelsC); ?>;
var dataC = <?php echo json_encode($dataC); ?>;

if (labelsC.length === 0) {
    labelsC = ["No Data"];
    dataC = [0];
}

var barChart = new Chart(ctxC, {
    type: 'bar',
    data: {
        labels: labelsC,
        datasets: [{
            label: "Occupancy Rate (%)",
            backgroundColor: "#7c3aed",
            hoverBackgroundColor: "#6d28d9",
            borderColor: "#7c3aed",
            data: dataC,
        }],
    },
    options: {
        maintainAspectRatio: false,
        layout: {
            padding: { left: 10, right: 25, top: 15, bottom: 0 }
        },
        scales: {
            xAxes: [{
                gridLines: { display: false, drawBorder: false },
                maxBarThickness: 40,
            }],
            yAxes: [{
                ticks: {
                    min: 0,
                    max: 100,
                    maxTicksLimit: 6,
                    padding: 10,
                    callback: function(value) { return value + '%'; }
                },
                gridLines: {
                    color: "rgb(234, 236, 244)",
                    zeroLineColor: "rgb(234, 236, 244)",
                    drawBorder: false,
                    borderDash: [2],
                    zeroLineBorderDash: [2]
                }
            }],
        },
        legend: { display: false },
        tooltips: {
            backgroundColor: "rgb(255,255,255)",
            bodyFontColor: "#858796",
            borderColor: '#dddfeb',
            borderWidth: 1,
            xPadding: 15,
            yPadding: 15,
            displayColors: false,
            caretPadding: 10,
            callbacks: {
                label: function(tooltipItem, chart) {
                    return tooltipItem.yLabel + '% Occupancy';
                }
            }
        },
    }
});
</script>
