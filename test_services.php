<?php
// SIMPLE TEST - Save as test_services.php and open in browser

// Connect to database
$conn = new mysqli("localhost", "root", "", "pos_system");

if ($conn->connect_error) {
    die("<h1 style='color:red;'>❌ DATABASE CONNECTION FAILED</h1><p>" . $conn->connect_error . "</p>");
}

echo "<h1 style='color:green;'>✓ Database Connected</h1>";

// Test 1: Check all services
echo "<h2>Test 1: ALL Services</h2>";
$all = $conn->query("SELECT * FROM services");
echo "<p>Total services: <strong>" . $all->num_rows . "</strong></p>";

if ($all->num_rows > 0) {
    echo "<table border='1' cellpadding='10'>";
    echo "<tr><th>ID</th><th>Name</th><th>Price</th><th>is_active</th></tr>";
    while ($row = $all->fetch_assoc()) {
        $color = $row['is_active'] ? 'green' : 'red';
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['name']}</td>";
        echo "<td>₱{$row['price']}</td>";
        echo "<td style='color:$color; font-weight:bold;'>{$row['is_active']}</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red; font-size:20px;'>❌ NO SERVICES IN DATABASE!</p>";
    echo "<p>You need to add services first!</p>";
}

// Test 2: Check active services (what homepage uses)
echo "<h2>Test 2: ACTIVE Services (is_active = 1)</h2>";
$active = $conn->query("SELECT * FROM services WHERE is_active = 1");
echo "<p>Active services: <strong>" . $active->num_rows . "</strong></p>";

if ($active->num_rows > 0) {
    echo "<p style='color:green; font-size:18px;'>✓ SERVICES SHOULD SHOW ON HOMEPAGE</p>";
    while ($row = $active->fetch_assoc()) {
        echo "<li>{$row['name']} - ₱{$row['price']}</li>";
    }
} else {
    echo "<p style='color:red; font-size:20px;'>❌ THIS IS THE PROBLEM!</p>";
    echo "<p>All services are inactive (is_active = 0)</p>";
    echo "<p><strong>FIX:</strong> Run this SQL in phpMyAdmin:</p>";
    echo "<pre style='background:#f0f0f0; padding:10px;'>UPDATE services SET is_active = 1;</pre>";
    
    // Offer auto-fix button
    echo "<form method='POST'>";
    echo "<button type='submit' name='autofix' style='background:green; color:white; padding:10px 20px; border:none; cursor:pointer; font-size:16px;'>AUTO-FIX: Activate All Services</button>";
    echo "</form>";
}

// Auto-fix handler
if (isset($_POST['autofix'])) {
    $conn->query("UPDATE services SET is_active = 1");
    echo "<script>alert('Services activated! Refresh page to verify.'); location.reload();</script>";
}

$conn->close();
?>