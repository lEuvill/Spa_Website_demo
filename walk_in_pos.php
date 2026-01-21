<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// DB Connection
$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

include 'reference.php';
require_once __DIR__ . '/LoyaltyService.php';

// Handle Walk-in Transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_walkin'])) {

    $customer_name  = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $service_id     = intval($_POST['service_id']);
    $therapist_id   = !empty($_POST['therapist_id']) ? intval($_POST['therapist_id']) : null;
    $payment_method = $_POST['payment_method'];
    $notes          = trim($_POST['notes']);

    // Get service price
    $service_stmt = $conn->prepare("SELECT price FROM services WHERE id = ?");
    $service_stmt->bind_param("i", $service_id);
    $service_stmt->execute();
    $service_result = $service_stmt->get_result();
    $service_data   = $service_result->fetch_assoc();
    $amount         = (float) $service_data['price'];

    // Insert walk-in transaction
    $stmt = $conn->prepare("
        INSERT INTO walk_in_transactions
        (customer_name, customer_phone, service_id, therapist_id, amount, payment_method, notes, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'completed')
    ");
    $stmt->bind_param(
        "ssiidss",
        $customer_name,
        $customer_phone,
        $service_id,
        $therapist_id,
        $amount,
        $payment_method,
        $notes
    );

    if ($stmt->execute()) {

        $transaction_id = $conn->insert_id;

        // Award loyalty points (if phone provided)
        if (!empty($customer_phone)) {
            $loyaltyService = new LoyaltyService($conn);
            $loyaltyService->handleVisitCompleted(
                $customer_phone,
                $amount,
                'walk_in',
                $transaction_id
            );
        }

        header("Location: walk_in_pos.php?success=1&tid=" . $transaction_id);
        exit();
    }
}

// Fetch services
$services_result = $conn->query("
    SELECT id, name, price, duration
    FROM services
    WHERE is_active = 1
    ORDER BY name ASC
");

// Fetch therapists
$therapists_result = $conn->query("
    SELECT id, name
    FROM therapists
    WHERE is_active = 1
    ORDER BY name ASC
");

// Fetch today's transactions
$today = date('Y-m-d');
$transactions_result = $conn->query("
    SELECT w.*, s.name AS service_name, t.name AS therapist_name
    FROM walk_in_transactions w
    LEFT JOIN services s ON w.service_id = s.id
    LEFT JOIN therapists t ON w.therapist_id = t.id
    WHERE DATE(w.created_at) = '$today'
    ORDER BY w.created_at DESC
");

// Calculate today's total
$total_query = $conn->query("
    SELECT SUM(amount) AS total
    FROM walk_in_transactions
    WHERE DATE(created_at) = '$today'
      AND status = 'completed'
");
$today_total = $total_query->fetch_assoc()['total'] ?? 0;
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Walk-in POS – Pamper & Relax</title>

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
          },
          fontFamily: {
            heading: ['"Playfair Display"', 'serif'],
            body: ['Inter', 'sans-serif']
          }
        }
      }
    }
  </script>
</head>

<body class="font-body text-gray-800 bg-spaIvory antialiased">

<?php logout_button(); ?>

<header class="bg-spaGreen text-white fixed w-full z-50 border-b border-white/10">
  <nav>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <a href="index.php" class="flex items-center space-x-2">
          <img src="assets/logo/Pamper Website Logo250x100.png" class="h-10 w-auto"/>
        </a>

        <?php renderNavigation(); ?>

        <span class="text-spaGold font-semibold">
          Today's Sales: ₱<?php echo number_format($today_total, 2); ?>
        </span>
      </div>
    </div>
  </nav>
</header>

<!-- =======================
     MAIN CONTENT (UNCHANGED UI)
     ======================= -->

<main class="pt-24 pb-16 min-h-screen">
  <div class="max-w-7xl mx-auto px-6 lg:px-12">
    
    <!-- Page Header -->
    <div class="text-center mb-8">
      <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Point of Sale</p>
      <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Walk-in Service</h1>
      <p class="text-gray-600 max-w-2xl mx-auto">Quick checkout for walk-in customers</p>
    </div>

    <?php if (isset($_GET['success']) && isset($_GET['tid'])): ?>
      <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6 flex justify-between items-center">
        <span>Ã¢Å“â€œ Transaction completed successfully!</span>
        <a href="print_walkin_receipt.php?id=<?php echo $_GET['tid']; ?>" target="_blank" 
           class="px-3 py-1 bg-green-600 text-white rounded hover:bg-green-700 text-sm">
          Print Receipt
        </a>
      </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-8">
      
      <!-- Left: Quick Service Form -->
      <div class="bg-white rounded-xl shadow-lg border border-spaAccent/30 p-8">
        <h2 class="font-heading text-2xl text-spaGreen mb-6">New Transaction</h2>
        
        <form method="POST" class="space-y-4">
          <input type="hidden" name="process_walkin" value="1">
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Customer Name <span class="text-gray-400">(optional)</span>
            </label>
            <input type="text" name="customer_name" 
                   class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              Customer Phone <span class="text-gray-400">(for loyalty points)</span>
            </label>
            <input type="tel" name="customer_phone" 
                   placeholder="e.g., 09171234567"
                   class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
            <p class="text-xs text-gray-500 mt-1">Enter phone to award loyalty points</p>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Service *</label>
            <select name="service_id" required
                    class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
              <option value="">Select Service</option>
              <?php 
              $services_result->data_seek(0);
              while($service = $services_result->fetch_assoc()): 
              ?>
                <option value="<?php echo $service['id']; ?>">
                  <?php echo htmlspecialchars($service['name']); ?> 
                  - ₱<?php echo number_format($service['price'], 2); ?>
                  <?php if (!empty($service['duration'])): ?>
                    (<?php echo $service['duration']; ?>h)
                  <?php endif; ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Therapist</label>
            <select name="therapist_id"
                    class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
              <option value="">Any Available</option>
              <?php 
              $therapists_result->data_seek(0);
              while($therapist = $therapists_result->fetch_assoc()): 
              ?>
                <option value="<?php echo $therapist['id']; ?>">
                  <?php echo htmlspecialchars($therapist['name']); ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Payment Method *</label>
            <select name="payment_method" required
                    class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
              <option value="cash">Cash</option>
              <option value="gcash">GCash</option>
              <option value="card">Card</option>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
            <textarea name="notes" rows="2"
                      class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold resize-none"></textarea>
          </div>

          <button type="submit"
                  class="w-full bg-spaGold hover:bg-spaGreen text-white py-4 rounded-lg transition duration-300 font-medium text-lg mt-6">
            Process Transaction
          </button>
        </form>
      </div>

      <!-- Right: Today's Transactions -->
      <div class="bg-white rounded-xl shadow-lg border border-spaAccent/30 p-8">
        <div class="flex justify-between items-center mb-6">
          <h2 class="font-heading text-2xl text-spaGreen">Today's Transactions</h2>
          <div class="text-right">
            <div class="text-sm text-gray-600">Total Sales</div>
            <div class="text-2xl font-bold text-spaGold">
              ₱<?php echo number_format($today_total, 2); ?>
            </div>
          </div>
        </div>

        <div class="space-y-3 max-h-[500px] overflow-y-auto">
          <?php if ($transactions_result->num_rows > 0): ?>
            <?php while($trans = $transactions_result->fetch_assoc()): ?>
              <div class="p-4 border border-spaAccent/30 rounded-lg hover:bg-spaIvory/30 transition">
                <div class="flex justify-between items-start mb-2">
                  <div>
                    <div class="font-medium text-spaGreen">
                      <?php echo htmlspecialchars($trans['customer_name'] ?: 'Walk-in Customer'); ?>
                    </div>
                    <div class="text-sm text-gray-600">
                      <?php echo htmlspecialchars($trans['service_name']); ?>
                    </div>
                    <?php if (!empty($trans['therapist_name'])): ?>
                      <div class="text-xs text-gray-500">
                        Therapist: <?php echo htmlspecialchars($trans['therapist_name']); ?>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div class="text-right">
                    <div class="text-lg font-bold text-spaGold">
                      ₱<?php echo number_format($trans['amount'], 2); ?>
                    </div>
                    <div class="text-xs text-gray-500">
                      <?php echo date('g:i A', strtotime($trans['created_at'])); ?>
                    </div>
                  </div>
                </div>

                <div class="flex justify-between items-center mt-2 pt-2 border-t border-gray-200">
                  <span class="text-xs px-2 py-1 rounded-full bg-blue-100 text-blue-700">
                    <?php echo strtoupper($trans['payment_method']); ?>
                  </span>
                  <a href="print_walkin_receipt.php?id=<?php echo $trans['id']; ?>" target="_blank"
                     class="text-sm text-spaGreen hover:text-spaGold transition">
                    Print Receipt Ã¢â€ â€™
                  </a>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="text-center py-12 text-gray-400">
              <p>No transactions today</p>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</main>

</body>
</html>

<?php $conn->close(); ?>