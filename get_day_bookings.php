<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) {
    echo json_encode(['bookings' => []]);
    exit();
}

$date = $_GET['date'] ?? '';

if (empty($date)) {
    echo json_encode(['bookings' => []]);
    exit();
}

$stmt = $conn->prepare("SELECT name, email, service, time, status FROM appointments WHERE date = ? ORDER BY time ASC");
$stmt->bind_param("s", $date);
$stmt->execute();
$result = $stmt->get_result();

$bookings = [];
while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}

echo json_encode(['bookings' => $bookings]);

$conn->close();
?>