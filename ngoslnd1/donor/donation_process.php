<div class="card-body">
    <p><strong>Donor:</strong> <?= htmlspecialchars($donation['name']) ?> (<?= $donation['email'] ?>)</p>
    <p><strong>Type:</strong> <?= ucfirst($donation['type']) ?></p>
    <p><strong>Amount:</strong> <?= $donation['amount'] > 0 ? '$' . number_format($donation['amount'], 2) : '-' ?></p>
    <p><strong>Quantity:</strong> <?= $donation['quantity'] ?: '-' ?></p>
    <p><strong>Description:</strong> <?= nl2br(htmlspecialchars($donation['description'])) ?></p>

    <?php 
    if (!empty($donation['image_paths'])) {
        $images = explode(',', $donation['image_paths']);
        echo "<p><strong>Donation Images:</strong></p>";
        foreach ($images as $img) {
            $img = trim($img);
            if (!empty($img)) {
                echo "<img src=\"../$img\" alt=\"Donation Image\" style=\"max-width:200px; margin:5px; border:1px solid #ccc; border-radius:8px;\">";
            }
        }
    } else {
        echo "<p><strong>Donation Images:</strong> No images uploaded</p>";
    }
    ?>
</div>
