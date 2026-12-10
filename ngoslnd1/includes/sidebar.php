<?php
// show logged-in volunteer avatar & upload form (place this before "Dashboard")
if (isset($_SESSION['user_id']) && isset($pdo)) {
    $uid = (int) $_SESSION['user_id'];
    try {
        $stmt = $pdo->prepare("SELECT photo, name, role FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        $user = [];
    }

    $photoPath = $user['photo'] ?? '';
    $default = 'assets/img/default-avatar.png';
    $avatarUrl = file_exists(__DIR__ . '/../' . $photoPath) && $photoPath !== '' 
        ? SITE_URL . $photoPath 
        : SITE_URL . $default;
    $displayName = htmlspecialchars($user['name'] ?? ($_SESSION['name'] ?? 'Volunteer'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $roleLabel = htmlspecialchars($user['role'] ?? ($_SESSION['role'] ?? 'Volunteer'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    ?>
    <div class="d-flex align-items-center mb-3">
        <img src="<?= $avatarUrl ?>" alt="Profile" class="rounded-circle me-3" width="64" height="64" style="object-fit:cover;">
        <div>
            <div class="fw-bold"><?= $displayName ?></div>
            <div class="small text-muted"><?= $roleLabel ?></div>
        </div>
    </div>

    <form action="<?= SITE_URL ?>includes/upload_profile.php" method="post" enctype="multipart/form-data" class="mb-3">
        <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp" class="form-control form-control-sm mb-2" required>
        <button type="submit" class="btn btn-sm btn-primary btn-custom">Upload Photo</button>
    </form>
    <hr>
    <?php
}
?>