<?php
session_start();
require_once 'reference.php';
require_once 'db_connection.php';

// Protect admin-only page
requireAdmin();

// Handle therapist availability updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $therapist_id = $_POST['therapist_id'];
    $date = $_POST['date'];
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    $stmt = $conn->prepare("INSERT INTO therapist_availability (therapist_id, date, is_available) 
                           VALUES (?, ?, ?) 
                           ON DUPLICATE KEY UPDATE is_available = ?");
    $stmt->bind_param("isii", $therapist_id, $date, $is_available, $is_available);
    
    if ($stmt->execute()) {
        $message = "Availability updated successfully!";
    } else {
        $error = "Error updating availability.";
    }
}

// Fetch therapists
$therapists = $conn->query("SELECT id, name FROM therapists WHERE is_active = 1 ORDER BY name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Therapist Availability - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-gray-50">
    <?php include 'reference.php'; ?>
    
    <div class="max-w-4xl mx-auto p-6">
        <h1 class="text-3xl font-bold mb-6 text-spaGreen">Manage Therapist Availability</h1>
        
        <?php if (isset($message)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?= $message ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?= $error ?>
            </div>
        <?php endif; ?>
        
        <div class="bg-white rounded-lg shadow-md p-6">
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Therapist</label>
                    <select name="therapist_id" required class="w-full border border-gray-300 rounded-md px-3 py-2">
                        <option value="">Select Therapist</option>
                        <?php while ($therapist = $therapists->fetch_assoc()): ?>
                            <option value="<?= $therapist['id'] ?>"><?= htmlspecialchars($therapist['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date</label>
                    <input type="date" name="date" required class="w-full border border-gray-300 rounded-md px-3 py-2">
                </div>
                
                <div class="flex items-center">
                    <input type="checkbox" name="is_available" id="is_available" class="mr-2">
                    <label for="is_available" class="text-sm font-medium text-gray-700">Available</label>
                </div>
                
                <button type="submit" class="bg-spaGreen text-white px-6 py-2 rounded-md hover:bg-opacity-90">
                    Update Availability
                </button>
            </form>
        </div>
    </div>
</body>
</html>