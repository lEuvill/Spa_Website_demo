<?php
session_start();
require_once 'db_connection.php';

// Handle check-in
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'])) {
    $appointment_id = intval($_POST['appointment_id']);
    
    $stmt = $conn->prepare("UPDATE appointments SET status = 'checked_in', checked_in_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $appointment_id);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Checked in successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error checking in']);
    }
    exit;
}

// Get appointment info
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ? AND status = 'approved'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $appointment = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-in Appointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-2xl mx-auto p-6 mt-10">
        <?php if (isset($appointment)): ?>
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-2xl font-bold mb-6 text-green-700">Check-in Appointment</h1>
                
                <div class="space-y-3 mb-6">
                    <p><strong>Name:</strong> <?= htmlspecialchars($appointment['name']) ?></p>
                    <p><strong>Service:</strong> <?= htmlspecialchars($appointment['service']) ?></p>
                    <p><strong>Date:</strong> <?= date('F d, Y', strtotime($appointment['date'])) ?></p>
                    <p><strong>Time:</strong> <?= date('g:i A', strtotime($appointment['time'])) ?></p>
                </div>
                
                <form method="POST" onsubmit="return handleCheckIn(event)">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    <button type="submit" class="w-full bg-green-600 text-white py-3 rounded-md hover:bg-green-700 font-medium">
                        Confirm Check-in
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                Appointment not found or already checked in.
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    async function handleCheckIn(e) {
        e.preventDefault();
        const formData = new FormData(e.target);
        
        try {
            const response = await fetch('checkin_appointment.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                alert('Checked in successfully!');
                window.location.href = 'checkin_dashboard.php';
            } else {
                alert(data.message);
            }
        } catch (error) {
            alert('Error: ' + error.message);
        }
        
        return false;
    }
    </script>
</body>
</html>