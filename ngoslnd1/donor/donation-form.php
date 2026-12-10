<?php
// make_donation.php - FOR NON-MONETARY DONATIONS ONLY

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a donor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    $_SESSION['donation_error'] = 'You must be logged in as a donor to make a donation';
    header("Location: ../login.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_donation'])) {
    require_once '../includes/config.php';
    require_once '../includes/functions.php';

    // Get form data
    $donationType = $_POST['donation_type'] ?? '';
    $quantity = intval($_POST['quantity'] ?? 1);
    $description = $_POST['description'] ?? '';
    $campaignId = !empty($_POST['campaign_id']) ? intval($_POST['campaign_id']) : null;
    $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $isRecurring = isset($_POST['is_recurring']) ? 1 : 0;
    $recurrenceInterval = $isRecurring ? ($_POST['recurrence_interval'] ?? null) : null;
    $isPledge = isset($_POST['is_pledge']) ? 1 : 0;
    $pledgeDueDate = $isPledge ? ($_POST['pledge_due_date'] ?? null) : null;
    
    // Handle image upload - CORRECTED VERSION
    $imagePath = null;
    if (isset($_FILES['donation_image']) && $_FILES['donation_image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../assets/uploads/donations/';
        
        // Create directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                $_SESSION['donation_error'] = 'Failed to create upload directory';
                header("Location: dashboard.php");
                exit();
            }
        }
        
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = $_FILES['donation_image']['type'];
        $fileSize = $_FILES['donation_image']['size'];
        
        // Validate file type
        if (!in_array($fileType, $allowedTypes)) {
            $_SESSION['donation_error'] = 'Invalid file type. Only JPEG, PNG, GIF and WebP are allowed';
            header("Location: dashboard.php");
            exit();
        }
        
        // Validate file size (2MB max)
        if ($fileSize > 2 * 1024 * 1024) {
            $_SESSION['donation_error'] = 'File too large. Maximum size is 2MB';
            header("Location: dashboard.php");
            exit();
        }
        
        // Generate unique filename
        $extension = pathinfo($_FILES['donation_image']['name'], PATHINFO_EXTENSION);
        $filename = 'donation_' . time() . '_' . $_SESSION['user_id'] . '.' . $extension;
        $targetFile = $uploadDir . $filename;
        
        if (move_uploaded_file($_FILES['donation_image']['tmp_name'], $targetFile)) {
            // ✅ CORRECT PATH: assets/uploads/donations/filename.jpg
            $imagePath = 'assets/uploads/donations/' . $filename;
        } else {
            $_SESSION['donation_error'] = 'Failed to upload image';
            header("Location: dashboard.php");
            exit();
        }
    }

    try {
        if ($isRecurring && $recurrenceInterval) {
            // Create recurring series for non-monetary donations
            $nextRun = date('Y-m-d H:i:s');
            createRecurringSeries([
                'donor_id' => $_SESSION['user_id'],
                'donation_type' => $donationType,
                'amount' => 0, // Non-monetary
                'quantity' => $quantity,
                'description' => $description,
                'campaign_id' => $campaignId,
                'is_anonymous' => $isAnonymous,
                'recurrence_interval' => $recurrenceInterval,
                'next_run_at' => $nextRun,
                'image_path' => $imagePath
            ]);
            
            $_SESSION['donation_success'] = 'Recurring donation series created successfully!';
            
        } else {
            // One-time non-monetary donation
            $stmt = $pdo->prepare("INSERT INTO donations 
                                  (donor_id, type, amount, quantity, description, image_path, campaign_id, is_anonymous, is_recurring, recurrence_interval, is_pledge, pledge_due_date, status)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
            
            $result = $stmt->execute([
                $_SESSION['user_id'],
                $donationType,
                0, // Amount is 0 for non-monetary donations
                $quantity,
                $description,
                $imagePath, // This stores the image path
                $campaignId,
                $isAnonymous,
                $isRecurring,
                $recurrenceInterval,
                $isPledge,
                $pledgeDueDate
            ]);
            
            if ($result) {
                $donationId = $pdo->lastInsertId();
                
                // Save logistics for non-money donations
                $method = $_POST['logistics_method'] ?? null;
                if (in_array($method, ['pickup','dropoff','delivery'])) {
                    $scheduledAt = !empty($_POST['scheduled_at']) ? $_POST['scheduled_at'] : null;
                    $address = $_POST['logistics_address'] ?? null;
                    $city = $_POST['logistics_city'] ?? null;
                    $contactPhone = $_POST['logistics_phone'] ?? null;
                    $notes = $_POST['logistics_notes'] ?? null;
                    
                    $logStmt = $pdo->prepare("INSERT INTO donation_logistics (donation_id, method, scheduled_at, address, city, contact_phone, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $logStmt->execute([$donationId, $method, $scheduledAt, $address, $city, $contactPhone, $notes]);
                }

                $_SESSION['donation_success'] = 'Donation submitted successfully! Your donation ID: ' . $donationId;
                
                // Send notification to admin
                sendNotification(
                    'New Item Donation Submission',
                    "A new " . ucfirst($donationType) . " donation has been submitted by " . ($isAnonymous ? 'Anonymous Donor' : $_SESSION['name']),
                    'info',
                    $_SESSION['user_id'],
                    $donationId,
                    'admin'
                );
            } else {
                $_SESSION['donation_error'] = 'Failed to submit donation. Please try again.';
            }
        }
        
        header("Location: dashboard.php");
        exit();
        
    } catch (PDOException $e) {
        error_log("Donation submission error: " . $e->getMessage());
        $_SESSION['donation_error'] = 'Database error: ' . $e->getMessage();
        header("Location: dashboard.php");
        exit();
    }
}
?>

<!-- Only the form content - no HTML structure, no sidebar -->
<div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-gift me-2"></i>Donate Items</h5>
    </div>
    <div class="card-body">
        <?php if (isset($_SESSION['donation_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= htmlspecialchars($_SESSION['donation_error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['donation_error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['donation_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= htmlspecialchars($_SESSION['donation_success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['donation_success']); ?>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data" id="donationForm">
            <div class="row g-3">
                <!-- Donation Type -->
                <div class="col-md-6">
                    <label for="donation_type" class="form-label">Donation Type*</label>
                    <select class="form-select" id="donation_type" name="donation_type" required>
                        <option value="">Select Type</option>
                        <option value="food">Food</option>
                        <option value="clothing">Clothing</option>
                        <option value="medicine">Medicine</option>
                        <option value="other">Other Items</option>
                    </select>
                </div>
                
                <!-- Quantity Field -->
                <div class="col-md-6">
                    <label for="quantity" class="form-label">Quantity*</label>
                    <input type="number" class="form-control" id="quantity" name="quantity" min="1" value="1" required>
                </div>
                
                <!-- Campaign Selection -->
                <div class="col-md-6">
                    <label for="campaign_id" class="form-label">Campaign (Optional)</label>
                    <select class="form-select" id="campaign_id" name="campaign_id">
                        <option value="">General Donation</option>
                        <?php 
                        $campaigns = getActiveCampaigns();
                        foreach ($campaigns as $campaign): ?>
                            <option value="<?= $campaign['id'] ?>"><?= htmlspecialchars($campaign['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Description -->
                <div class="col-12">
                    <label for="description" class="form-label">Description*</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required placeholder="Please describe the items you're donating..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
                
                <!-- Image Upload -->
                <div class="col-md-6">
                    <label for="donation_image" class="form-label">Upload Picture of Items (Optional)</label>
                    <input class="form-control" type="file" id="donation_image" name="donation_image" accept="image/*">
                    <small class="text-muted">JPEG, PNG, GIF, WebP (Max 2MB)</small>
                </div>
                
                <!-- Options -->
                <div class="col-md-6">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="is_anonymous" name="is_anonymous" <?= isset($_POST['is_anonymous']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_anonymous">
                            <i class="bi bi-eye-slash me-1"></i>Make this donation anonymous
                        </label>
                    </div>
                    
                    <!-- Recurring Donation -->
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="is_recurring" name="is_recurring" <?= isset($_POST['is_recurring']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_recurring">
                            <i class="bi bi-arrow-repeat me-1"></i>Make this a recurring donation
                        </label>
                    </div>
                    <div id="recurrenceOptions" style="display: none;">
                        <label for="recurrence_interval" class="form-label">How often?</label>
                        <select class="form-select" id="recurrence_interval" name="recurrence_interval">
                            <option value="monthly">Every Month</option>
                            <option value="quarterly">Every 3 Months</option>
                            <option value="yearly">Every Year</option>
                        </select>
                    </div>
                    
                    <!-- Pledge Option -->
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" id="is_pledge" name="is_pledge" <?= isset($_POST['is_pledge']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_pledge">
                            <i class="bi bi-calendar-check me-1"></i>Pledge now, donate later
                        </label>
                    </div>
                    <div id="pledgeOptions" style="display: none;">
                        <label for="pledge_due_date" class="form-label">When will you donate?</label>
                        <input type="date" class="form-control" id="pledge_due_date" name="pledge_due_date" value="<?= $_POST['pledge_due_date'] ?? '' ?>">
                    </div>
                </div>

                <!-- Logistics Scheduling -->
                <div class="col-12" id="logisticsSection">
                    <hr>
                    <h6><i class="bi bi-truck me-2"></i>Pickup/Delivery Scheduling</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="logistics_method" class="form-label">How would you like to get it to us?*</label>
                            <select class="form-select" id="logistics_method" name="logistics_method" required>
                                <option value="">Select method</option>
                                <option value="pickup">We'll pick it up</option>
                                <option value="dropoff">I'll drop it off</option>
                                <option value="delivery">Send by courier</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="scheduled_at" class="form-label">Preferred Date/Time</label>
                            <input type="datetime-local" class="form-control" id="scheduled_at" name="scheduled_at" value="<?= $_POST['scheduled_at'] ?? '' ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="logistics_phone" class="form-label">Your Phone*</label>
                            <input type="text" class="form-control" id="logistics_phone" name="logistics_phone" placeholder="Phone number" value="<?= htmlspecialchars($_POST['logistics_phone'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label for="logistics_address" class="form-label">Address*</label>
                            <input type="text" class="form-control" id="logistics_address" name="logistics_address" placeholder="Where should we pick up?" value="<?= htmlspecialchars($_POST['logistics_address'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="logistics_city" class="form-label">City*</label>
                            <input type="text" class="form-control" id="logistics_city" name="logistics_city" placeholder="Your city" value="<?= htmlspecialchars($_POST['logistics_city'] ?? '') ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="logistics_notes" class="form-label">Any special instructions?</label>
                            <textarea class="form-control" id="logistics_notes" name="logistics_notes" rows="2" placeholder="Any special instructions..."><?= htmlspecialchars($_POST['logistics_notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Submit Button -->
                <div class="col-12 mt-4">
                    <button type="submit" name="submit_donation" class="btn btn-primary px-4">
                        <i class="bi bi-check-circle me-1"></i> Submit Donation
                    </button>
                    <a href="dashboard.php" class="btn btn-outline-secondary ms-2">
                        <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const recurrenceOptions = document.getElementById('recurrenceOptions');
    const isRecurring = document.getElementById('is_recurring');
    const pledgeOptions = document.getElementById('pledgeOptions');
    const isPledge = document.getElementById('is_pledge');

    // Recurring donation options
    isRecurring.addEventListener('change', function() {
        recurrenceOptions.style.display = this.checked ? 'block' : 'none';
    });

    // Pledge options
    isPledge.addEventListener('change', function() {
        pledgeOptions.style.display = this.checked ? 'block' : 'none';
        if (this.checked) {
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('pledge_due_date').valueAsDate = tomorrow;
        }
    });

    // Initialize visibility
    recurrenceOptions.style.display = isRecurring.checked ? 'block' : 'none';
    pledgeOptions.style.display = isPledge.checked ? 'block' : 'none';
});
</script>