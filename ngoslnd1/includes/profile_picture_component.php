<?php
/**
 * Universal Profile Picture Component
 * Can be included in any user dashboard/profile page
 */

// Get user profile picture
function getUserProfilePicture($user_id, $role = null) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT profile_picture, name FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user && $user['profile_picture']) {
            $profile_pic_path = $user['profile_picture'];
            // Check if file exists
            if (file_exists('../' . $profile_pic_path)) {
                return [
                    'url' => SITE_URL . $profile_pic_path,
                    'name' => $user['name']
                ];
            }
        }
        
        // Return default avatar
        return [
            'url' => SITE_URL . 'assets/img/default-avatar.png',
            'name' => $user['name'] ?? 'User'
        ];
        
    } catch (Exception $e) {
        return [
            'url' => SITE_URL . 'assets/img/default-avatar.png',
            'name' => 'User'
        ];
    }
}

// Render profile picture upload form
function renderProfilePictureUpload($user_id, $current_picture_url, $form_id = 'profilePictureForm') {
    ?>
    <div class="profile-picture-section">
        <div class="text-center mb-4">
            <div class="position-relative d-inline-block">
                <img src="<?php echo htmlspecialchars($current_picture_url); ?>" 
                     alt="Profile Picture" 
                     class="profile-picture rounded-circle shadow" 
                     id="profilePicturePreview"
                     style="width: 120px; height: 120px; object-fit: cover;">
                <button type="button" 
                        class="btn btn-primary btn-sm position-absolute bottom-0 end-0 rounded-circle"
                        style="width: 35px; height: 35px;"
                        onclick="document.getElementById('profilePictureInput').click()">
                    <i class="fas fa-camera"></i>
                </button>
            </div>
        </div>
        
        <form id="<?php echo $form_id; ?>" enctype="multipart/form-data" style="display: none;">
            <input type="file" 
                   id="profilePictureInput" 
                   name="profile_picture" 
                   accept="image/jpeg,image/png,image/webp,image/gif"
                   onchange="uploadProfilePicture(this)">
        </form>
        
        <div id="uploadStatus" class="mt-2"></div>
    </div>
    
    <script>
    function uploadProfilePicture(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const formData = new FormData();
            formData.append('profile_picture', file);
            
            // Show loading
            document.getElementById('uploadStatus').innerHTML = 
                '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Uploading...</div>';
            
            fetch('<?php echo SITE_URL; ?>includes/profile_upload.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update preview image
                    document.getElementById('profilePicturePreview').src = data.image_url + '?t=' + Date.now();
                    document.getElementById('uploadStatus').innerHTML = 
                        '<div class="alert alert-success alert-dismissible fade show">' +
                        '<i class="fas fa-check-circle"></i> ' + data.message +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
                    
                    // Auto-hide success message after 3 seconds
                    setTimeout(() => {
                        const alert = document.querySelector('#uploadStatus .alert-success');
                        if (alert) alert.remove();
                    }, 3000);
                } else {
                    document.getElementById('uploadStatus').innerHTML = 
                        '<div class="alert alert-danger alert-dismissible fade show">' +
                        '<i class="fas fa-exclamation-circle"></i> ' + data.message +
                        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
                }
            })
            .catch(error => {
                document.getElementById('uploadStatus').innerHTML = 
                    '<div class="alert alert-danger">Upload failed. Please try again.</div>';
            });
        }
    }
    </script>
    <?php
}
?>