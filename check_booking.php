<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) {
    echo json_encode(['booked_times' => []]);
    exit();
}

$date = $_GET['date'] ?? '';

if (empty($date)) {
    echo json_encode(['booked_times' => []]);
    exit();
}

// Get all booked times for this date (excluding rejected)
$stmt = $conn->prepare("SELECT time FROM appointments WHERE date = ? AND status != 'rejected'");
$stmt->bind_param("s", $date);
$stmt->execute();
$result = $stmt->get_result();

$booked_times = [];
while ($row = $result->fetch_assoc()) {
    // Store time in HH:00:00 format
    $booked_times[] = substr($row['time'], 0, 8);
}

echo json_encode(['booked_times' => $booked_times]);

$conn->close();
?>