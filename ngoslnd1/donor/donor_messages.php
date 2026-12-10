<div class="list-group">
    <?php foreach ($messages as $message): ?>
    <div class="list-group-item <?= $message['is_read'] ? '' : 'fw-bold' ?>">
        <div class="d-flex justify-content-between">
            <h6><?= htmlspecialchars($message['subject']) ?></h6>
            <small><?= date('M j, Y', strtotime($message['created_at'])) ?></small>
        </div>
        <p class="mb-1"><?= nl2br(htmlspecialchars(substr($message['message'], 0, 100))) ?>...</p>
    </div>
    <?php endforeach; ?>
</div>