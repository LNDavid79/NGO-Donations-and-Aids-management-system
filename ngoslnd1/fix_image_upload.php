<?php
// Fix for donation image upload - Update donor/donation-form.php

// Add this function at the top of the file after the session check:
function createUploadDirectories() {
    $directories = [
        '../assets/uploads/',
        '../assets/uploads/donations/',
        '../assets/uploads/donations/thumbnails/'
    ];
    
    foreach ($directories as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
    }
}

// Replace the image upload section around line 30-75 with this improved version:
if (isset($_FILES['donation_image']) && $_FILES['donation_image']['error'] === UPLOAD_ERR_OK) {
    createUploadDirectories();
    
    $uploadDir = '../assets/uploads/donations/';
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxFileSize = 2 * 1024 * 1024; // 2MB
    
    $fileType = $_FILES['donation_image']['type'];
    $fileSize = $_FILES['donation_image']['size'];
    $fileName = $_FILES['donation_image']['name'];
    
    // Validate file type
    if (!in_array($fileType, $allowedTypes)) {
        $_SESSION['donation_error'] = 'Invalid file type. Please upload JPEG, PNG, GIF, or WebP images only.';
        header("Location: dashboard.php");
        exit();
    }
    
    // Validate file size
    if ($fileSize > $maxFileSize) {
        $_SESSION['donation_error'] = 'File too large. Maximum size is 2MB.';
        header("Location: dashboard.php");
        exit();
    }
    
    // Generate unique filename
    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
    $uniqueFileName = 'donation_' . $_SESSION['user_id'] . '_' . time() . '_' . uniqid() . '.' . $fileExtension;
    $targetPath = $uploadDir . $uniqueFileName;
    
    // Move uploaded file
    if (move_uploaded_file($_FILES['donation_image']['tmp_name'], $targetPath)) {
        $imagePath = 'assets/uploads/donations/' . $uniqueFileName;
        
        // Create thumbnail (optional)
        // createThumbnail($targetPath, $uploadDir . 'thumbnails/' . $uniqueFileName);
        
    } else {
        $_SESSION['donation_error'] = 'Failed to upload image. Please try again.';
        header("Location: dashboard.php");
        exit();
    }
}

// Update the database insertion to properly store the image path:
// In the INSERT statement, make sure to use $imagePath for the image_path field
$stmt = $pdo->prepare("INSERT INTO donations 
                      (donor_id, type, amount, quantity, description, image_path, campaign_id, is_anonymous, is_recurring, recurrence_interval, is_pledge, pledge_due_date, status, is_monetary)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?)");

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
    $pledgeDueDate,
    0 // is_monetary = 0 for in-kind donations
]);
?>