<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

include 'reference.php';

$customer_id = intval($_GET['id']);

// Get customer details
$customer_query = "SELECT * FROM customers WHERE id = ?";
$stmt = $conn->prepare($customer_query);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    header("Location: loyalty_dashboard.php");
    exit();
}

// Get loyalty transactions
$transactions_query = "SELECT * FROM loyalty_transactions WHERE customer_id = ? ORDER BY created_at DESC LIMIT 20";
$stmt = $conn->prepare($transactions_query);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$transactions = $stmt->get_result();

// Get appointment history
$appointments_query = "SELECT a.*, s.name as service_name 
    FROM appointments a 
    LEFT JOIN services s ON a.service = s.id 
    WHERE a.customer_id = ? 
    ORDER BY a.date DESC, a.time DESC 
    LIMIT 10";
$stmt = $conn->prepare($appointments_query);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$appointments = $stmt->get_result();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Customer Profile – <?php echo htmlspecialchars($customer['name']); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            spaGreen: '#0e3f37',
            spaGold: '#d4b26a',
            spaIvory: '#f8f5ef',
            spaAccent: '#e2d4c3'
          }
        }
      }
    }
  </script>
</head>
<body class="font-body bg-spaIvory">

<?php logout_button(); ?>

<header class="bg-spaGreen text-white fixed w-full z-50">
  <div class="max-w-7xl mx-auto px-6 h-16 flex items-center justify-between">
    <a href="loyalty_dashboard.php" class="text-sm hover:text-spaGold">← Back to Loyalty Dashboard</a>
    <img src="assets/logo/Pamper Website Logo250x100.png" alt="Logo" class="h-10"/>
  </div>
</header>

<main class="pt-24 pb-16 min-h-screen">
  <div class="max-w-6xl mx-auto px-6">
    
    <!-- Customer Card -->
    <div class="bg-gradient-to-r from-spaGreen to-spaGreen/80 rounded-2xl shadow-xl p-8 text-white mb-8">
      <div class="flex items-start justify-between">
        <div>
          <h1 class="text-4xl font-heading font-bold mb-2"><?php echo htmlspecialchars($customer['name']); ?></h1>
          <div class="space-y-1 text-sm opacity-90">
            <div>📞 <?php echo htmlspecialchars($customer['phone']); ?></div>
            <?php if ($customer['email']): ?>
              <div>📧 <?php echo htmlspecialchars($customer['email']); ?></div>
            <?php endif; ?>
            <div>🗓️ Member since: <?php echo date('M d, Y', strtotime($customer['created_at'])); ?></div>
          </div>
        </div>
        <div class="text-right">
          <div class="text-6xl font-bold text-spaGold"><?php echo number_format($customer['loyalty_points']); ?></div>
          <div class="text-sm opacity-90">Loyalty Points</div>
          <div class="mt-4 px-4 py-2 bg-white/20 rounded-lg inline-block">
            <span class="text-xl font-semibold"><?php echo $customer['loyalty_tier']; ?> Tier</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-3 gap-6 mb-8">
      <div class="bg-white rounded-xl shadow-md p-6 text-center">
        <div class="text-4xl font-bold text-spaGreen"><?php echo $customer['total_visits']; ?></div>
        <div class="text-sm text-gray-600">Total Visits</div>
      </div>
      <div class="bg-white rounded-xl shadow-md p-6 text-center">
        <div class="text-4xl font-bold text-spaGold">₱<?php echo number_format($customer['total_spent'], 2); ?></div>
        <div class="text-sm text-gray-600">Total Spent</div>
      </div>
      <div class="bg-white rounded-xl shadow-md p-6 text-center">
        <div class="text-2xl font-bold text-gray-700"><?php echo $customer['last_visit_date'] ? date('M d, Y', strtotime($customer['last_visit_date'])) : 'Never'; ?></div>
        <div class="text-sm text-gray-600">Last Visit</div>
      </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-8">
      
      <!-- Points History -->
      <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-2xl font-heading text-spaGreen mb-4">Points History</h2>
        <div class="space-y-3 max-h-96 overflow-y-auto">
          <?php if ($transactions->num_rows > 0): ?>
            <?php while($trans = $transactions->fetch_assoc()): ?>
              <div class="flex justify-between items-center p-3 border-l-4 <?php echo $trans['transaction_type'] == 'earn' ? 'border-green-500 bg-green-50' : 'border-red-500 bg-red-50'; ?>">
                <div>
                  <div class="font-medium"><?php echo ucfirst($trans['transaction_type']); ?> Points</div>
                  <div class="text-xs text-gray-500"><?php echo htmlspecialchars($trans['description']); ?></div>
                  <div class="text-xs text-gray-400"><?php echo date('M d, Y g:i A', strtotime($trans['created_at'])); ?></div>
                </div>
                <div class="text-xl font-bold <?php echo $trans['transaction_type'] == 'earn' ? 'text-green-600' : 'text-red-600'; ?>">
                  <?php echo $trans['transaction_type'] == 'earn' ? '+' : '-'; ?><?php echo $trans['points']; ?>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p class="text-gray-500 text-center py-8">No points history yet</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- Appointment History -->
      <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-2xl font-heading text-spaGreen mb-4">Appointment History</h2>
        <div class="space-y-3 max-h-96 overflow-y-auto">
          <?php if ($appointments->num_rows > 0): ?>
            <?php while($appt = $appointments->fetch_assoc()): ?>
              <div class="p-3 border border-spaAccent/30 rounded-lg">
                <div class="font-medium text-spaGreen"><?php echo htmlspecialchars($appt['service_name']); ?></div>
                <div class="text-sm text-gray-600"><?php echo date('M d, Y', strtotime($appt['date'])); ?> at <?php echo date('g:i A', strtotime($appt['time'])); ?></div>
                <div class="flex justify-between items-center mt-2">
                  <span class="text-spaGold font-semibold">₱<?php echo number_format($appt['service_fee'], 2); ?></span>
                  <span class="text-xs px-2 py-1 rounded-full <?php 
                    echo $appt['status'] == 'completed' ? 'bg-green-100 text-green-700' : 
                        ($appt['status'] == 'approved' ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-700'); 
                  ?>"><?php echo ucfirst($appt['status']); ?></span>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p class="text-gray-500 text-center py-8">No appointments yet</p>
          <?php endif; ?>
        </div>
      </div>

    </div>

  </div>
</main>

</body>
</html>

<?php $conn->close(); ?>