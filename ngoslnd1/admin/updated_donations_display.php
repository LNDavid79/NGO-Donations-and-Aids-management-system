<?php
// Updated section for admin/donations.php to properly display donation images and Paystack info
// Replace the table row section around line 280-320 with this enhanced version:
?>

<tr>
    <td><?= $donation['id'] ?></td>
    <td>
        <?= htmlspecialchars($donation['donor_name'] ?? 'Anonymous') ?>
        <br><small class="text-muted"><?= htmlspecialchars($donation['donor_email'] ?? '') ?></small>
    </td>
    <td>
        <span class="badge bg-<?= 
            $donation['type'] === 'money' ? 'success' : 
            ($donation['type'] === 'food' ? 'warning' : 
            ($donation['type'] === 'medicine' ? 'info' : 
            ($donation['type'] === 'clothing' ? 'primary' : 'secondary'))) 
        ?>">
            <?= ucfirst($donation['type']) ?>
        </span>
        
        <!-- Display donation images if available -->
        <?php if (!empty($donation['image_path']) || !empty($donation['image_paths'])): ?>
            <br><small class="text-success">
                <i class="bi bi-image"></i> Has Images
                <button type="button" class="btn btn-sm btn-outline-primary ms-1" 
                        data-bs-toggle="modal" 
                        data-bs-target="#imageModal<?= $donation['id'] ?>">
                    View Images
                </button>
            </small>
        <?php endif; ?>
    </td>
    <td>
        <?php if ($donation['type'] === 'money' || $donation['is_monetary'] == 1): ?>
            $<?= number_format($donation['amount'], 2) ?>
        <?php else: ?>
            <?= $donation['quantity'] ?> items
        <?php endif; ?>
    </td>
    <td>
        <?php if ($donation['paystack_reference']): ?>
            <span class="badge bg-primary">Paystack</span>
            <br><small><?= htmlspecialchars($donation['paystack_reference']) ?></small>
        <?php elseif ($donation['payment_gateway'] === 'manual'): ?>
            <span class="badge bg-secondary">Manual</span>
        <?php else: ?>
            <span class="badge bg-info">Other</span>
        <?php endif; ?>
    </td>
    <td><?= htmlspecialchars($donation['campaign_name'] ?: 'General') ?></td>
    <td>
        <span class="badge bg-<?= 
            $donation['status'] === 'approved' ? 'success' : 
            ($donation['status'] === 'pending' ? 'warning' : 
            ($donation['status'] === 'rejected' ? 'danger' : 'info')) 
        ?>">
            <?= ucfirst($donation['status']) ?>
        </span>
    </td>
    <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
    <td>
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                Actions
            </button>
            <ul class="dropdown-menu">
                <li>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                        <input type="hidden" name="status" value="approved">
                        <button type="submit" name="update_status" class="dropdown-item">Approve</button>
                    </form>
                </li>
                <li>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" name="update_status" class="dropdown-item">Reject</button>
                    </form>
                </li>
                <li>
                    <a class="dropdown-item" href="donation_details.php?id=<?= $donation['id'] ?>">View Details</a>
                </li>
            </ul>
        </div>
    </td>
</tr>

<!-- Image Modal for each donation -->
<?php if (!empty($donation['image_path']) || !empty($donation['image_paths'])): ?>
<div class="modal fade" id="imageModal<?= $donation['id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Donation #<?= $donation['id'] ?> Images</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php 
                // Handle both single image_path and multiple image_paths
                $images = [];
                if (!empty($donation['image_paths'])) {
                    $imagePathsData = json_decode($donation['image_paths'], true);
                    if (is_array($imagePathsData)) {
                        $images = $imagePathsData;
                    } else {
                        // If it's a comma-separated string
                        $images = explode(',', $donation['image_paths']);
                    }
                }
                if (!empty($donation['image_path'])) {
                    $images[] = $donation['image_path'];
                }
                
                foreach ($images as $img): 
                    $img = trim($img);
                    if (!empty($img)): ?>
                        <div class="mb-3">
                            <img src="../<?= htmlspecialchars($img) ?>" 
                                 alt="Donation Image" 
                                 class="img-fluid rounded" 
                                 style="max-height: 400px;">
                        </div>
                    <?php endif;
                endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>