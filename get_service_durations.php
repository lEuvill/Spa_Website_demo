<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) {
    echo json_encode(['error' => 'Connection failed']);
    exit();
}

$service_id = intval($_GET['service_id']);

// Check if service has multiple duration options
$query = "SELECT duration, price, is_default FROM service_duration_pricing WHERE service_id = ? ORDER BY duration ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $service_id);
$stmt->execute();
$result = $stmt->get_result();

$options = [];
while ($row = $result->fetch_assoc()) {
    $options[] = [
        'duration' => floatval($row['duration']),
        'price' => floatval($row['price']),
        'is_default' => $row['is_default'] == 1
    ];
}

// If no options, get base service price
if (empty($options)) {
    $base_query = "SELECT duration, price FROM services WHERE id = ?";
    $base_stmt = $conn->prepare($base_query);
    $base_stmt->bind_param("i", $service_id);
    $base_stmt->execute();
    $base_result = $base_stmt->get_result();
    
    if ($base_row = $base_result->fetch_assoc()) {
        $options[] = [
            'duration' => floatval($base_row['duration']),
            'price' => floatval($base_row['price']),
            'is_default' => true
        ];
    }
}

echo json_encode(['options' => $options]);

$conn->close();
?>