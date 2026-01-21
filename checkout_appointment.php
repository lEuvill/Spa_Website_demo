<?php
session_start();
require_once 'db_connection.php';

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['appointment_id'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $actual_duration = floatval($_POST['actual_duration']);
    $tip_amount = floatval($_POST['tip_amount'] ?? 0);
    
    // Calculate total
    $stmt = $conn->prepare("SELECT service_fee FROM appointments WHERE id = ?");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $appointment = $result->fetch_assoc();
    
    $total_amount = $appointment['service_fee'] + $tip_amount;
    
    // Update appointment
    $update_stmt = $conn->prepare("UPDATE appointments 
                                   SET status = 'completed', 
                                       checked_out_at = NOW(),
                                       actual_duration = ?,
                                       tip_amount = ?,
                                       total_amount = ?
                                   WHERE id = ?");
    $update_stmt->bind_param("dddi", $actual_duration, $tip_amount, $total_amount, $appointment_id);
    
    if ($update_stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Checked out successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error checking out']);
    }
    exit;
}

// Get appointment info
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE id = ? AND status = 'checked_in'");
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
    <title>Checkout Appointment</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="max-w-2xl mx-auto p-6 mt-10">
        <?php if (isset($appointment)): ?>
            <div class="bg-white rounded-lg shadow-lg p-8">
                <h1 class="text-2xl font-bold mb-6 text-blue-700">Checkout Appointment</h1>
                
                <div class="space-y-3 mb-6">
                    <p><strong>Name:</strong> <?= htmlspecialchars($appointment['name']) ?></p>
                    <p><strong>Service:</strong> <?= htmlspecialchars($appointment['service']) ?></p>
                    <p><strong>Service Fee:</strong> ₱<?= number_format($appointment['service_fee'], 2) ?></p>
                    <p><strong>Duration:</strong> <?= $appointment['duration'] ?? 'N/A' ?> hour(s)</p>
                </div>
                
                <form method="POST" onsubmit="return handleCheckout(event)" class="space-y-4">
                    <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Actual Duration (hours)</label>
                        <input type="number" name="actual_duration" step="0.5" value="<?= $appointment['duration'] ?? 1 ?>" 
                               required class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Tip Amount (₱)</label>
                        <input type="number" name="tip_amount" step="0.01" value="0" 
                               class="w-full border border-gray-300 rounded-md px-3 py-2">
                    </div>
                    
                    <div id="total-display" class="text-lg font-semibold text-gray-800 p-4 bg-gray-100 rounded">
                        Total: ₱<span id="total-amount"><?= number_format($appointment['service_fee'], 2) ?></span>
                    </div>
                    
                    <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-md hover:bg-blue-700 font-medium">
                        Complete Checkout
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                Appointment not found or not checked in yet.
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    const serviceFee = <?= $appointment['service_fee'] ?? 0 ?>;
    
    document.querySelector('input[name="tip_amount"]').addEventListener('input', function() {
        const tip = parseFloat(this.value) || 0;
        const total = serviceFee + tip;
        document.getElementById('total-amount').textContent = total.toFixed(2);
    });
    
    async function handleCheckout(e) {
        e.preventDefault();
        const formData = new FormData(e.target);
        
        try {
            const response = await fetch('checkout_appointment.php', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();
            
            if (data.success) {
                alert('Checkout completed successfully!');
                window.location.href = 'appointments.php';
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