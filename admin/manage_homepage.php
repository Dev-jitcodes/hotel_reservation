<?php
// admin/manage_homepage.php
// Superadmin Homepage Content Manager

require_once 'header.php';

// Access Control: Only Superadmin (Admin role) can access
if ($_SESSION['staff_role'] !== 'Admin') {
    header("Location: dashboard.php");
    exit;
}

$message = '';
$error = '';

// Handle Settings Update POST Request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO homepage_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        
        // Loop and process all keys
        foreach ($_POST as $key => $val) {
            if ($key === 'action') continue;
            
            // Format specific list textareas to JSON
            if (in_array($key, ['menu_links', 'quick_links', 'venues_links', 'policies_links', 'neighborhood_links'])) {
                $lines = array_filter(array_map('trim', explode("\n", $val)));
                $arr = [];
                foreach ($lines as $line) {
                    $parts = explode("|", $line, 2);
                    if (count($parts) >= 2) {
                        $arr[] = ['label' => trim($parts[0]), 'url' => trim($parts[1])];
                    }
                }
                $val = json_encode($arr);
                $key = $key . '_json';
            }
            
            // Format testimonials to JSON (we package them when we see the action trigger)
            if ($key === 'testimonials_trigger') {
                $testimonials_arr = [];
                for ($i = 0; $i < 3; $i++) {
                    $name = trim($_POST["test_name_$i"] ?? '');
                    $role = trim($_POST["test_role_$i"] ?? '');
                    $msg = trim($_POST["test_msg_$i"] ?? '');
                    $rating = intval($_POST["test_rating_$i"] ?? 5);
                    if (!empty($name)) {
                        $testimonials_arr[] = [
                            'name' => $name,
                            'role' => $role,
                            'message' => $msg,
                            'rating' => $rating
                        ];
                    }
                }
                $val = json_encode($testimonials_arr);
                $key = 'testimonials_json';
            }
            
            // Skip sub-fields of testimonials and the trigger itself
            if (strpos($key, 'test_name_') === 0 || strpos($key, 'test_role_') === 0 || strpos($key, 'test_msg_') === 0 || strpos($key, 'test_rating_') === 0 || $key === 'testimonials_trigger') {
                continue;
            }
            
            $stmt->execute([$key, $val, $val]);
        }
        
        $pdo->commit();
        $message = 'Homepage settings updated successfully!';
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Database error: ' . $e->getMessage();
    }
}

// Fetch all keys helper for form rendering
function getSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM homepage_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return ($val !== false) ? $val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// Prepare list formats (Label|URL) for textareas
function getListSettingAsText($key_json) {
    $raw = json_decode(getSetting($key_json, '[]'), true);
    if (!is_array($raw)) return '';
    $lines = [];
    foreach ($raw as $item) {
        if (isset($item['label']) && isset($item['url'])) {
            $lines[] = "{$item['label']}|{$item['url']}";
        }
    }
    return implode("\n", $lines);
}

require_once 'sidebar.php';
?>

<!-- Content Wrapper -->
<div id="content-wrapper" class="d-flex flex-column">
    <!-- Main Content -->
    <div id="content">

        <!-- Topbar -->
        <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
            <div class="d-none d-sm-inline-block form-inline mr-auto ml-md-3 my-2 my-md-0 mw-100">
                <h5 class="m-0 font-weight-bold text-gray-800">Manage Homepage Content</h5>
            </div>
        </nav>

        <!-- Begin Page Content -->
        <div class="container-fluid">
            
            <?php if (!empty($message)): ?>
                <div class="alert alert-success shadow"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger shadow"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary"><i class="fas fa-desktop mr-2"></i>Edit Homepage Sections</h6>
                </div>
                <div class="card-body">
                    
                    <form method="POST" action="manage_homepage.php">
                        <input type="hidden" name="testimonials_trigger" value="1">
                        
                        <!-- Nav Tabs -->
                        <ul class="nav nav-tabs mb-4" id="homepageTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active font-weight-bold" id="general-tab" data-toggle="tab" href="#tab-general" role="tab"><i class="fas fa-cog mr-1"></i> General & Socials</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="about-tab" data-toggle="tab" href="#tab-about" role="tab"><i class="fas fa-info-circle mr-1"></i> About Story</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="virtual-tab" data-toggle="tab" href="#tab-virtual" role="tab"><i class="fas fa-video mr-1"></i> Tour & Amenities</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="packages-tab" data-toggle="tab" href="#tab-packages" role="tab"><i class="fas fa-gift mr-1"></i> Offers & Flash Deal</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="testimonials-tab" data-toggle="tab" href="#tab-testimonials" role="tab"><i class="fas fa-comments mr-1"></i> Testimonials</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="footer-tab" data-toggle="tab" href="#tab-footer" role="tab"><i class="fas fa-shoe-prints mr-1"></i> Footer Options</a>
                            </li>
                        </ul>

                        <!-- Tab Content -->
                        <div class="tab-content" id="homepageTabsContent">
                            
                            <!-- TAB 1: GENERAL & SOCIALS -->
                            <div class="tab-pane fade show active" id="tab-general" role="tabpanel">
                                <h5 class="text-primary font-weight-bold mb-3">Homepage Branding & Search Bar</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Hero Search Bar Title</label>
                                    <input type="text" class="form-control" name="search_bar_title" value="<?php echo htmlspecialchars(getSetting('search_bar_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Hero Search Bar Subtitle</label>
                                    <input type="text" class="form-control" name="search_bar_subtitle" value="<?php echo htmlspecialchars(getSetting('search_bar_subtitle')); ?>" required>
                                </div>
                                
                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-3">Social Media Handles (URLs)</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700"><i class="fab fa-twitter-x mr-1"></i> Twitter / X URL</label>
                                        <input type="text" class="form-control" name="social_twitter" value="<?php echo htmlspecialchars(getSetting('social_twitter')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700"><i class="fab fa-facebook mr-1"></i> Facebook URL</label>
                                        <input type="text" class="form-control" name="social_facebook" value="<?php echo htmlspecialchars(getSetting('social_facebook')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700"><i class="fab fa-instagram mr-1"></i> Instagram URL</label>
                                        <input type="text" class="form-control" name="social_instagram" value="<?php echo htmlspecialchars(getSetting('social_instagram')); ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700"><i class="fab fa-linkedin mr-1"></i> LinkedIn URL</label>
                                        <input type="text" class="form-control" name="social_linkedin" value="<?php echo htmlspecialchars(getSetting('social_linkedin')); ?>">
                                    </div>
                                </div>

                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-1">Navigation Menu Links</h5>
                                <p class="text-muted small mb-3">Add links that show up inside the offcanvas sidebar drawer. Format: `Label|URL` (e.g. `Suites & Rooms|#rooms-showcase`), one per line.</p>
                                <div class="form-group mb-3">
                                    <textarea class="form-control font-weight-bold text-gray-800" name="menu_links" rows="6" placeholder="Label|URL"><?php echo htmlspecialchars(getListSettingAsText('menu_links_json')); ?></textarea>
                                </div>
                            </div>

                            <!-- TAB 2: ABOUT STORY -->
                            <div class="tab-pane fade" id="tab-about" role="tabpanel">
                                <h5 class="text-primary font-weight-bold mb-3">About Us Section</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">About Title</label>
                                    <input type="text" class="form-control" name="about_title" value="<?php echo htmlspecialchars(getSetting('about_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">About Subtitle</label>
                                    <input type="text" class="form-control" name="about_subtitle" value="<?php echo htmlspecialchars(getSetting('about_subtitle')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">About Description Content</label>
                                    <textarea class="form-control" name="about_content" rows="5" required><?php echo htmlspecialchars(getSetting('about_content')); ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700">Button Text</label>
                                        <input type="text" class="form-control" name="about_button_text" value="<?php echo htmlspecialchars(getSetting('about_button_text')); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700">Button Link Destination</label>
                                        <input type="text" class="form-control" name="about_button_url" value="<?php echo htmlspecialchars(getSetting('about_button_url')); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: TOUR & AMENITIES -->
                            <div class="tab-pane fade" id="tab-virtual" role="tabpanel">
                                <h5 class="text-primary font-weight-bold mb-3">Virtual Tour Section</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Virtual Tour Title</label>
                                    <input type="text" class="form-control" name="virtual_tour_title" value="<?php echo htmlspecialchars(getSetting('virtual_tour_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Virtual Tour Subtitle</label>
                                    <input type="text" class="form-control" name="virtual_tour_subtitle" value="<?php echo htmlspecialchars(getSetting('virtual_tour_subtitle')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Virtual Tour MP4 Video URL</label>
                                    <input type="text" class="form-control" name="virtual_tour_video_url" value="<?php echo htmlspecialchars(getSetting('virtual_tour_video_url')); ?>" required>
                                </div>
                                
                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-3">Amenities Section Headings</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Amenities Heading</label>
                                    <input type="text" class="form-control" name="amenities_title" value="<?php echo htmlspecialchars(getSetting('amenities_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Amenities Subtitle</label>
                                    <input type="text" class="form-control" name="amenities_subtitle" value="<?php echo htmlspecialchars(getSetting('amenities_subtitle')); ?>" required>
                                </div>
                            </div>

                            <!-- TAB 4: OFFERS & FLASH DEAL -->
                            <div class="tab-pane fade" id="tab-packages" role="tabpanel">
                                <h5 class="text-primary font-weight-bold mb-3">Special Packages Section Headings</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Packages Title</label>
                                    <input type="text" class="form-control" name="packages_title" value="<?php echo htmlspecialchars(getSetting('packages_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Packages Subtitle</label>
                                    <input type="text" class="form-control" name="packages_subtitle" value="<?php echo htmlspecialchars(getSetting('packages_subtitle')); ?>" required>
                                </div>

                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-3">Limited-Time Flash Sale</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Flash Sale Title</label>
                                    <input type="text" class="form-control" name="flash_sale_title" value="<?php echo htmlspecialchars(getSetting('flash_sale_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Flash Sale Subtitle</label>
                                    <textarea class="form-control" name="flash_sale_subtitle" rows="3" required><?php echo htmlspecialchars(getSetting('flash_sale_subtitle')); ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700">Button Text</label>
                                        <input type="text" class="form-control" name="flash_sale_button_text" value="<?php echo htmlspecialchars(getSetting('flash_sale_button_text')); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700">Button Redirect URL</label>
                                        <input type="text" class="form-control" name="flash_sale_button_url" value="<?php echo htmlspecialchars(getSetting('flash_sale_button_url')); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 5: TESTIMONIALS -->
                            <div class="tab-pane fade" id="tab-testimonials" role="tabpanel">
                                <h5 class="text-primary font-weight-bold mb-1">Testimonials Headings</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Testimonials Section Title</label>
                                    <input type="text" class="form-control" name="testimonials_title" value="<?php echo htmlspecialchars(getSetting('testimonials_title')); ?>" required>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Testimonials Section Subtitle</label>
                                    <input type="text" class="form-control" name="testimonials_subtitle" value="<?php echo htmlspecialchars(getSetting('testimonials_subtitle')); ?>" required>
                                </div>

                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-3">Feed Reviews (Testimonials cards)</h5>
                                <?php 
                                $tests = json_decode(getSetting('testimonials_json', '[]'), true);
                                for ($i = 0; $i < 3; $i++): 
                                    $t = $tests[$i] ?? ['name' => '', 'role' => '', 'message' => '', 'rating' => 5];
                                ?>
                                    <div class="card bg-light mb-3 border-left-info shadow-sm">
                                        <div class="card-body">
                                            <h6 class="font-weight-bold text-info">Reviewer Card #<?php echo ($i + 1); ?></h6>
                                            <div class="row">
                                                <div class="col-md-4 mb-2">
                                                    <label class="small font-weight-bold text-gray-700">Full Name</label>
                                                    <input type="text" class="form-control form-control-sm" name="test_name_<?php echo $i; ?>" value="<?php echo htmlspecialchars($t['name']); ?>" required>
                                                </div>
                                                <div class="col-md-5 mb-2">
                                                    <label class="small font-weight-bold text-gray-700">Designation / Role</label>
                                                    <input type="text" class="form-control form-control-sm" name="test_role_<?php echo $i; ?>" value="<?php echo htmlspecialchars($t['role']); ?>">
                                                </div>
                                                <div class="col-md-3 mb-2">
                                                    <label class="small font-weight-bold text-gray-700">Rating Stars</label>
                                                    <select class="form-control form-control-sm" name="test_rating_<?php echo $i; ?>">
                                                        <option value="5" <?php echo ($t['rating'] == 5) ? 'selected' : ''; ?>>5 Stars</option>
                                                        <option value="4" <?php echo ($t['rating'] == 4) ? 'selected' : ''; ?>>4 Stars</option>
                                                        <option value="3" <?php echo ($t['rating'] == 3) ? 'selected' : ''; ?>>3 Stars</option>
                                                        <option value="2" <?php echo ($t['rating'] == 2) ? 'selected' : ''; ?>>2 Stars</option>
                                                        <option value="1" <?php echo ($t['rating'] == 1) ? 'selected' : ''; ?>>1 Star</option>
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label class="small font-weight-bold text-gray-700">Message / Review Content</label>
                                                    <textarea class="form-control form-control-sm" name="test_msg_<?php echo $i; ?>" rows="2" required><?php echo htmlspecialchars($t['message']); ?></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>

                            <!-- TAB 6: FOOTER OPTIONS -->
                            <div class="tab-pane fade" id="tab-footer" role="tabpanel">
                                <h5 class="text-primary font-weight-bold mb-3">Footer Contact & About Info</h5>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">About Homely Footer Text</label>
                                    <textarea class="form-control" name="footer_about_text" rows="3" required><?php echo htmlspecialchars(getSetting('footer_about_text')); ?></textarea>
                                </div>
                                <div class="form-group mb-3">
                                    <label class="font-weight-bold text-gray-700">Main Office Address</label>
                                    <input type="text" class="form-control" name="footer_address" value="<?php echo htmlspecialchars(getSetting('footer_address')); ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700">Support Phone Line</label>
                                        <input type="text" class="form-control" name="footer_phone" value="<?php echo htmlspecialchars(getSetting('footer_phone')); ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="font-weight-bold text-gray-700">Support Email Address</label>
                                        <input type="email" class="form-control" name="footer_email" value="<?php echo htmlspecialchars(getSetting('footer_email')); ?>" required>
                                    </div>
                                </div>

                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-1">Footer Quick Links</h5>
                                <p class="text-muted small mb-2">Format: `Label|URL` (e.g. `Home Gateway|#hotel-hero`), one per line.</p>
                                <div class="form-group mb-3">
                                    <textarea class="form-control font-weight-bold text-gray-800" name="quick_links" rows="4"><?php echo htmlspecialchars(getListSettingAsText('quick_links_json')); ?></textarea>
                                </div>

                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-1">Footer Our Venues</h5>
                                <p class="text-muted small mb-2">Format: `Label|URL` (e.g. `Crystal Ballroom|#about-home`), one per line.</p>
                                <div class="form-group mb-3">
                                    <textarea class="form-control font-weight-bold text-gray-800" name="venues_links" rows="4"><?php echo htmlspecialchars(getListSettingAsText('venues_links_json')); ?></textarea>
                                </div>

                                 <hr class="my-4">
                                 <h5 class="text-primary font-weight-bold mb-1">Footer Neighborhood Links</h5>
                                 <p class="text-muted small mb-2">Format: `Label|URL` (e.g. `Botanical Gardens|#about-home`), one per line.</p>
                                 <div class="form-group mb-3">
                                     <textarea class="form-control font-weight-bold text-gray-800" name="neighborhood_links" rows="4"><?php echo htmlspecialchars(getListSettingAsText('neighborhood_links_json')); ?></textarea>
                                 </div>

                                <hr class="my-4">
                                <h5 class="text-primary font-weight-bold mb-1">Footer Help & Policies</h5>
                                <p class="text-muted small mb-2">Format: `Label|URL` (e.g. `Cancellation Policies|#`), one per line.</p>
                                <div class="form-group mb-3">
                                    <textarea class="form-control font-weight-bold text-gray-800" name="policies_links" rows="4"><?php echo htmlspecialchars(getListSettingAsText('policies_links_json')); ?></textarea>
                                </div>
                            </div>

                        </div>

                        <button type="submit" class="btn btn-success btn-lg btn-block mt-4 shadow-sm font-weight-bold">
                            <i class="fas fa-save mr-2"></i> Save Homepage Settings
                        </button>
                    </form>

                </div>
            </div>

        </div>
        <!-- /.container-fluid -->

    </div>
    <!-- End of Main Content -->

<?php require_once 'footer.php'; ?>
