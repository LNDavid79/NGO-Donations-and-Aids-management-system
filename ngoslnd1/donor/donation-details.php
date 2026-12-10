<?php 
// donation-details.php

if (!isset($_GET['id'])) {
    die("Donation ID not provided.");
}

require_once '../includes/config.php';

$donationId = intval($_GET['id']);

// use "name" instead of "full_name"
$stmt = $pdo->prepare("SELECT d.*, u.name, u.email 
                       FROM donations d 
                       JOIN users u ON d.donor_id = u.id 
                       WHERE d.id = ?");
$stmt->execute([$donationId]);
$donation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$donation) {
    die("Donation not found.");
}
?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h5>Donation #<?= $donation['id'] ?> Details</h5>
    </div>
    <div class="card-body">
        <p><strong>Donor:</strong> <?= htmlspecialchars($donation['name']) ?> (<?= $donation['email'] ?>)</p>
        <p><strong>Type:</strong> <?= ucfirst($donation['type']) ?></p>
        <p><strong>Amount:</strong> <?= $donation['amount'] > 0 ? '$' . number_format($donation['amount'], 2) : '-' ?></p>
        <p><strong>Quantity:</strong> <?= $donation['quantity'] ?: '-' ?></p>
        <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($donation['description'])) ?></p>

        <?php 
        // Check both image_paths (JSON) and image_path (VARCHAR) fields
        $hasImages = false;
        
        // Check image_paths (JSON field)
        if (!empty($donation['image_paths'])) {
            $hasImages = true;
            // Try to decode as JSON first
            $imagePaths = json_decode($donation['image_paths'], true);
            
            if (is_array($imagePaths) && count($imagePaths) > 0) {
                echo "<p><strong>Donation Images:</strong></p>";
                foreach ($imagePaths as $img) {
                    if (!empty($img)) {
                        echo "<img src=\"../" . htmlspecialchars($img) . "\" 
                                 alt=\"Donation Image\" 
                                 style=\"max-width:200px; margin:5px; border:1px solid #ccc; border-radius:8px;\">";
                    }
                }
            } else {
                // If not valid JSON, treat as comma-separated string
                $images = explode(",", $donation['image_paths']);
                echo "<p><strong>Donation Images:</strong></p>";
                foreach ($images as $img) {
                    $img = trim($img);
                    if (!empty($img)) {
                        echo "<img src=\"../" . htmlspecialchars($img) . "\" 
                                 alt=\"Donation Image\" 
                                 style=\"max-width:200px; margin:5px; border:1px solid #ccc; border-radius:8px;\">";
                    }
                }
            }
        }
        
        // Check image_path (VARCHAR field)
        if (!empty($donation['image_path']) && !$hasImages) {
            echo "<p><strong>Donation Images:</strong></p>";
            echo "<img src=\"../" . htmlspecialchars($donation['image_path']) . "\" 
                     alt=\"Donation Image\" 
                     style=\"max-width:200px; margin:5px; border:1px solid #ccc; border-radius:8px;\">";
        } else if (!$hasImages) {
            echo "<p><strong>Donation Images:</strong> No images uploaded</p>";
        }
        ?>
    </div>
</div>
