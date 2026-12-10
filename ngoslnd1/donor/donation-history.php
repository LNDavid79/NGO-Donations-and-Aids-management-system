<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Details</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($donations as $donation): 
                $images = $donation['image_paths'] ? json_decode($donation['image_paths'], true) : [];
                $statusClass = [
                    'pending' => 'warning',
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'distributed' => 'info'
                ][$donation['status']];
            ?>
            <tr>
                <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                <td><?= ucfirst($donation['type']) ?></td>
                <td>
                    <?php if ($donation['type'] === 'money'): ?>
                        <strong>$<?= number_format($donation['amount'], 2) ?></strong>
                        <?php if ($donation['is_recurring']): ?>
                            <span class="badge bg-secondary ms-1">Recurring</span>
                        <?php endif; ?>
                    <?php else: ?>
                        <?= htmlspecialchars($donation['description']) ?>
                        <?php if (!empty($images)): ?>
                            <div class="image-thumbnails mt-2">
                                <?php foreach (array_slice($images, 0, 3) as $image): ?>
                                    <img src="<?= htmlspecialchars($image) ?>" class="img-thumbnail" width="60">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge bg-<?= $statusClass ?>">
                        <?= ucfirst($donation['status']) ?>
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-outline-primary" 
                                data-bs-toggle="modal" 
                                data-bs-target="#detailsModal<?= $donation['id'] ?>">
                            <i class="bi bi-eye"></i>
                        </button>
                        <?php if ($donation['status'] === 'approved'): ?>
                            <a href="generate-receipt.php?id=<?= $donation['id'] ?>" 
                               class="btn btn-sm btn-outline-success">
                                <i class="bi bi-receipt"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>