<?php
// DEBUG SCRIPT - Save as debug_services.php and run it to find the problem

include 'db_connection.php';

echo "<h2>Services Debug Report</h2>";
echo "<style>body{font-family:Arial;padding:20px;} table{border-collapse:collapse;width:100%;margin:20px 0;} th,td{border:1px solid #ddd;padding:8px;text-align:left;} th{background:#0e3f37;color:white;} .error{color:red;} .success{color:green;}</style>";

// Test 1: Database connection
echo "<h3>Test 1: Database Connection</h3>";
if ($conn->connect_error) {
    echo "<p class='error'>❌ FAILED: " . $conn->connect_error . "</p>";
    die();
} else {
    echo "<p class='success'>✓ SUCCESS: Connected to database</p>";
}

// Test 2: Check if services table exists
echo "<h3>Test 2: Services Table</h3>";
$result = $conn->query("SHOW TABLES LIKE 'services'");
if ($result->num_rows > 0) {
    echo "<p class='success'>✓ SUCCESS: Services table exists</p>";
} else {
    echo "<p class='error'>❌ FAILED: Services table does not exist</p>";
    die();
}

// Test 3: Count total services
echo "<h3>Test 3: Total Services</h3>";
$result = $conn->query("SELECT COUNT(*) as total FROM services");
$row = $result->fetch_assoc();
echo "<p>Total services in database: <strong>" . $row['total'] . "</strong></p>";

if ($row['total'] == 0) {
    echo "<p class='error'>❌ PROBLEM: No services in database!</p>";
}

// Test 4: Count active services
echo "<h3>Test 4: Active Services</h3>";
$result = $conn->query("SELECT COUNT(*) as active FROM services WHERE is_active = 1");
$row = $result->fetch_assoc();
echo "<p>Active services (is_active = 1): <strong>" . $row['active'] . "</strong></p>";

if ($row['active'] == 0) {
    echo "<p class='error'>❌ PROBLEM FOUND: All services are inactive (is_active = 0)!</p>";
    echo "<p><strong>Solution:</strong> Run this SQL: <code>UPDATE services SET is_active = 1;</code></p>";
} else {
    echo "<p class='success'>✓ GOOD: You have " . $row['active'] . " active services</p>";
}

// Test 5: Show all services
echo "<h3>Test 5: All Services Details</h3>";
$result = $conn->query("SELECT id, name, price, is_active, image FROM services");

if ($result->num_rows > 0) {
    echo "<table>";
    echo "<tr><th>ID</th><th>Name</th><th>Price</th><th>Active</th><th>Image</th></tr>";
    
    while ($service = $result->fetch_assoc()) {
        $active_status = $service['is_active'] ? '✓ Yes' : '❌ No';
        $active_class = $service['is_active'] ? 'success' : 'error';
        $image_status = !empty($service['image']) ? '✓ Has image' : '❌ No image';
        
        echo "<tr>";
        echo "<td>" . $service['id'] . "</td>";
        echo "<td>" . htmlspecialchars($service['name']) . "</td>";
        echo "<td>₱" . number_format($service['price'], 2) . "</td>";
        echo "<td class='$active_class'>" . $active_status . "</td>";
        echo "<td>" . $image_status . "</td>";
        echo "</tr>";
    }
    
    echo "</table>";
} else {
    echo "<p class='error'>❌ No services found</p>";
}

// Test 6: Test the exact query from services_component.php
echo "<h3>Test 6: Component Query Test</h3>";
$services_query = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY id DESC");

if ($services_query && $services_query->num_rows > 0) {
    echo "<p class='success'>✓ SUCCESS: Query returns " . $services_query->num_rows . " services</p>";
    echo "<p>These services SHOULD appear on the homepage.</p>";
} else {
    echo "<p class='error'>❌ FAILED: Query returns 0 services</p>";
    echo "<p><strong>This is why services don't show on homepage!</strong></p>";
}

echo "<hr><h3>Summary</h3>";
echo "<p>If you see 'Active services: 0', run this SQL to fix it:</p>";
echo "<pre>UPDATE services SET is_active = 1;</pre>";

$conn->close();
?>