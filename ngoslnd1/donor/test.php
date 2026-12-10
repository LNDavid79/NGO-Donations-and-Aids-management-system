<?php
session_start();
// Simulate login for testing
$_SESSION['user_id'] = 1;
$_SESSION['name'] = 'Test User';
$_SESSION['role'] = 'donor';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test Dropdown</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding-top: 80px; background: #f8f9fa; }
        .test-area { background: white; padding: 30px; border-radius: 10px; margin: 20px; }
    </style>
</head>
<body>
    <?php include '../includes/navbar_simple.php'; ?>
    
    <div class="container">
        <div class="test-area">
            <h1>Dropdown Test Page</h1>
            <p>If the navbar dropdown works here, the issue is in your main dashboard.</p>
            <p>If it doesn't work here, Bootstrap is not loading properly.</p>
            
            <!-- Test Bootstrap dropdown -->
            <div class="dropdown mt-4">
                <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    Test Bootstrap Dropdown
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="#">Item 1</a></li>
                    <li><a class="dropdown-item" href="#">Item 2</a></li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS MUST be at the bottom -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    console.log('=== TESTING DROPDOWNS ===');
    console.log('Bootstrap loaded:', typeof bootstrap !== 'undefined');
    console.log('Dropdown elements:', document.querySelectorAll('.dropdown-toggle').length);
    
    // Test click
    document.querySelectorAll('.dropdown-toggle').forEach((btn, i) => {
        btn.addEventListener('click', () => console.log(`Dropdown ${i+1} clicked`));
    });
    </script>
</body>
</html>