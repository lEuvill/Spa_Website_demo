<!DOCTYPE html>
<!-- SAVE AS test_navigation.php - Upload and open to test if navigation renders -->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Navigation Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { padding: 20px; font-family: Arial; }
        .test-box { border: 3px solid #333; padding: 20px; margin: 20px 0; }
        .success { background: #d4edda; border-color: green; }
        .error { background: #f8d7da; border-color: red; }
    </style>
</head>
<body>
    <h1>🔍 Navigation Rendering Test</h1>
    
    <?php
    // Start session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Include reference
    if (file_exists('reference.php')) {
        include 'reference.php';
        echo "<div class='test-box success'>";
        echo "<h2>✓ reference.php loaded successfully</h2>";
        echo "</div>";
    } else {
        echo "<div class='test-box error'>";
        echo "<h2>❌ reference.php NOT FOUND</h2>";
        echo "<p>Make sure reference.php exists in the same folder</p>";
        echo "</div>";
        die();
    }
    
    // Test if renderNavigation function exists
    if (function_exists('renderNavigation')) {
        echo "<div class='test-box success'>";
        echo "<h2>✓ renderNavigation() function exists</h2>";
        echo "</div>";
    } else {
        echo "<div class='test-box error'>";
        echo "<h2>❌ renderNavigation() function NOT FOUND</h2>";
        echo "</div>";
        die();
    }
    
    // Display session info
    echo "<div class='test-box'>";
    echo "<h2>Session Information:</h2>";
    echo "<p><strong>Logged in:</strong> " . (isset($_SESSION['username']) ? 'YES' : 'NO') . "</p>";
    echo "<p><strong>Username:</strong> " . (isset($_SESSION['username']) ? $_SESSION['username'] : 'N/A') . "</p>";
    echo "<p><strong>Role:</strong> " . (isset($_SESSION['role']) ? $_SESSION['role'] : 'N/A') . "</p>";
    echo "</div>";
    
    // Test navigation rendering
    echo "<div class='test-box'>";
    echo "<h2>Navigation Render Test:</h2>";
    echo "<p>The navigation should appear below this line:</p>";
    echo "<div style='border: 2px dashed blue; padding: 10px; background: white;'>";
    
    ob_start();
    renderNavigation();
    $nav_output = ob_get_clean();
    
    if (strlen($nav_output) > 50) {
        echo "<p style='color: green;'>✓ Navigation rendered successfully!</p>";
        echo "<p>Output length: " . strlen($nav_output) . " characters</p>";
        echo $nav_output;
    } else {
        echo "<p style='color: red;'>❌ Navigation rendered but output is too short</p>";
        echo "<p>Output length: " . strlen($nav_output) . " characters</p>";
        echo "<pre>" . htmlspecialchars($nav_output) . "</pre>";
    }
    
    echo "</div>";
    echo "</div>";
    
    // Show what user should see
    echo "<div class='test-box'>";
    echo "<h2>Expected Navigation Links:</h2>";
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        echo "<p><strong>Admin should see:</strong></p>";
        echo "<ul>";
        echo "<li>Appointments</li>";
        echo "<li>Manage Therapists</li>";
        echo "<li>Inventory</li>";
        echo "<li>Walk-in POS</li>";
        echo "<li>Loyalty</li>";
        echo "<li>Home</li>";
        echo "<li>Services</li>";
        echo "<li>Products</li>";
        echo "<li>Sales</li>";
        echo "</ul>";
    } else {
        echo "<p><strong>Public user should see:</strong></p>";
        echo "<ul>";
        echo "<li>Home</li>";
        echo "<li>Services</li>";
        echo "<li>Products</li>";
        echo "<li>Therapists</li>";
        echo "</ul>";
    }
    echo "</div>";
    ?>
    
    <div class="test-box">
        <h2>📋 Next Steps:</h2>
        <ol>
            <li>If navigation appears above in the blue box → <strong style="color: green;">SUCCESS!</strong> Navigation works.</li>
            <li>If navigation doesn't appear → Check that reference.php is updated</li>
            <li>Test on actual pages (index.php and services.php) to verify</li>
            <li>Test on mobile (resize browser window to < 768px width)</li>
        </ol>
    </div>
</body>
</html>