<?php
require_once '../includes/config.php';

if (!isset($_GET['id'])) {
    die("Donation ID is required.");
}

$donation_id = intval($_GET['id']);

try {
    $stmt = $pdo->prepare("
        SELECT d.*, u.name AS full_name, u.email, u.phone
        FROM donations d 
        JOIN users u ON d.donor_id = u.id 
        WHERE d.id = ?
    ");
    $stmt->execute([$donation_id]);
    $donation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$donation) {
        die("Donation not found.");
    }
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Donation Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
    <h2>Donation Details</h2>
    <table class="table table-bordered">
        <tr><th>Donor Name</th><td><?= htmlspecialchars($donation['full_name']) ?></td></tr>
        <tr><th>Email</th><td><?= htmlspecialchars($donation['email']) ?></td></tr>
        <tr><th>Phone</th><td><?= htmlspecialchars($donation['phone']) ?></td></tr>
        <tr><th>Donation Type</th><td><?= htmlspecialchars($donation['type']) ?></td></tr>

        <?php if ($donation['type'] === 'money'): ?>
            <tr><th>Amount</th><td><?= htmlspecialchars($donation['amount']) ?></td></tr>
        <?php else: ?>
            <tr><th>Quantity</th><td><?= htmlspecialchars($donation['quantity']) ?></td></tr>
        <?php endif; ?>

        <tr><th>Date</th><td><?= htmlspecialchars($donation['created_at']) ?></td></tr>
        <tr><th>Description</th><td><?= nl2br(htmlspecialchars($donation['description'] ?? '')) ?></td></tr>
        <tr>
            <th>Donation Images</th>
            <td>
                <?php 
                $imagesDisplayed = false;

                // Case 1: multiple images from image_paths
                if (!empty($donation['image_paths'])) {
                    // Try to decode as JSON first
                    $imagePaths = json_decode($donation['image_paths'], true);
                    
                    if (is_array($imagePaths) && count($imagePaths) > 0) {
                        foreach ($imagePaths as $img) {
                            if (!empty($img)) {
                                echo '<img src="../' . htmlspecialchars($img) . '" 
                                         alt="Donation Image" class="img-thumbnail m-2" style="max-width:150px;">';
                                $imagesDisplayed = true;
                            }
                        }
                    } else {
                        // If not valid JSON, treat as comma-separated string
                        $images = explode(",", $donation['image_paths']);
                        foreach ($images as $img) {
                            $img = trim($img);
                            if (!empty($img)) {
                                echo '<img src="../' . htmlspecialchars($img) . '" 
                                         alt="Donation Image" class="img-thumbnail m-2" style="max-width:150px;">';
                                $imagesDisplayed = true;
                            }
                        }
                    }
                }

                // Case 2: single image from image_path
                if (!$imagesDisplayed && !empty($donation['image_path'])) {
                    echo '<img src="../' . htmlspecialchars($donation['image_path']) . '" 
                             alt="Donation Image" class="img-thumbnail m-2" style="max-width:150px;">';
                    $imagesDisplayed = true;
                }

                // If no image at all
                if (!$imagesDisplayed) {
                    echo '<em>No images uploaded</em>';
                }
                ?>
            </td>
        </tr>
    </table>
    <a href="donations.php" class="btn btn-primary">Back to Donations</a>
</body>
</html>
