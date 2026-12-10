<?php
// Script to create necessary upload directories
// Run this once to ensure all directories exist

$directories = [
    'assets/uploads/',
    'assets/uploads/donations/',
    'assets/uploads/donations/thumbnails/',
    'assets/uploads/receipts/',
    'assets/uploads/profiles/'
];

echo "Creating upload directories...\n";

foreach ($directories as $dir) {
    if (!file_exists($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "✓ Created: $dir\n";
        } else {
            echo "✗ Failed to create: $dir\n";
        }
    } else {
        echo "✓ Already exists: $dir\n";
    }
}

// Create .htaccess file for security
$htaccessContent = "# Prevent direct access to uploaded files\n";
$htaccessContent .= "Options -Indexes\n";
$htaccessContent .= "# Allow only image files\n";
$htaccessContent .= "<FilesMatch \"\\.(jpg|jpeg|png|gif|webp)$\">\n";
$htaccessContent .= "    Order allow,deny\n";
$htaccessContent .= "    Allow from all\n";
$htaccessContent .= "</FilesMatch>\n";

file_put_contents('assets/uploads/.htaccess', $htaccessContent);
echo "✓ Created security .htaccess file\n";

echo "\nAll directories created successfully!\n";
?>