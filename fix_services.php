<?php
require_once 'db_connection.php';

echo "<h2>Services Check</h2>";

$query = "SELECT id, name, description, price, image FROM services ORDER BY name ASC";
$result = $conn->query($query);

if (!$result) {
    die("Query failed: " . $conn->error);
}

if ($result->num_rows === 0) {
    echo "<p>No services found in database.</p>";
} else {
    echo "<ul>";
    while ($row = $result->fetch_assoc()) {
        echo "<li>{$row['name']} – ₱{$row['price']}</li>";
    }
    echo "</ul>";
}

echo "<br><a href='index.php'>← Back to Home</a>";
