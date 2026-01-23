<?php
date_default_timezone_set('Asia/Manila');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Handle Check-In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_in'])) {
    $therapist_id = intval($_POST['therapist_id']);
    $customer_name = trim($_POST['customer_name']);
    $customer_email = trim($_POST['customer_email']);
    $service_name = trim($_POST['service_name']);
    $service_fee = floatval($_POST['service_fee']);
    $session_type = $_POST['session_type'];
    $appointment_id = !empty($_POST['appointment_id']) ? intval($_POST['appointment_id']) : null;
    
    $stmt = $conn->prepare("INSERT INTO therapist_sessions (therapist_id, appointment_id, customer_name, customer_email, service_name, payment_amount, session_type, check_in_time, status) VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), 'active')");
    $stmt->bind_param("iisssds", $therapist_id, $appointment_id, $customer_name, $customer_email, $service_name, $service_fee, $session_type);
    $stmt->execute();
    header("Location: therapist_dashboard.php");
    exit();
}

// Handle Check-Out with Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout_session'])) {
    $session_id = intval($_POST['session_id']);
    $payment_method = $_POST['payment_method'];
    $payment_amount = floatval($_POST['payment_amount']);
    $customer_email = trim($_POST['customer_email']);
    
    // Calculate points (1 point per 100 pesos)
    $points_earned = floor($payment_amount / 100);
    
    // Update session with payment info
    $stmt = $conn->prepare("UPDATE therapist_sessions SET check_out_time = NOW(), status = 'completed', payment_method = ?, payment_amount = ?, customer_email = ?, payment_time = NOW(), points_earned = ? WHERE id = ?");
    $stmt->bind_param("sdsii", $payment_method, $payment_amount, $customer_email, $points_earned, $session_id);
    $stmt->execute();
    
    // Award loyalty points if email provided and payment received
    if (!empty($customer_email) && $payment_method !== 'pending' && $payment_method !== 'waived' && $points_earned > 0) {
        $check_loyalty = $conn->prepare("SELECT id FROM loyalty_points WHERE customer_email = ?");
        $check_loyalty->bind_param("s", $customer_email);
        $check_loyalty->execute();
        
        if ($check_loyalty->get_result()->num_rows > 0) {
            $loyalty_stmt = $conn->prepare("UPDATE loyalty_points SET points_balance = points_balance + ?, total_earned = total_earned + ? WHERE customer_email = ?");
            $loyalty_stmt->bind_param("iis", $points_earned, $points_earned, $customer_email);
        } else {
            $loyalty_stmt = $conn->prepare("INSERT INTO loyalty_points (customer_email, points_balance, total_earned) VALUES (?, ?, ?)");
            $loyalty_stmt->bind_param("sii", $customer_email, $points_earned, $points_earned);
        }
        $loyalty_stmt->execute();
    }
    
    // Update linked appointment if exists
    $session = $conn->query("SELECT appointment_id FROM therapist_sessions WHERE id = $session_id")->fetch_assoc();
    if ($session['appointment_id']) {
        $appt_stmt = $conn->prepare("UPDATE appointments SET status = 'completed', points_earned = ? WHERE id = ?");
        $appt_stmt->bind_param("ii", $points_earned, $session['appointment_id']);
        $appt_stmt->execute();
    }
    
    header("Location: therapist_dashboard.php?checkout_success=1&points=" . $points_earned);
    exit();
}

// Handle End Session for scheduled appointment
if (isset($_GET['end_session'])) {
    $appt_id = intval($_GET['end_session']);
    
    // Get appointment details
    $appt_stmt = $conn->prepare("SELECT a.*, s.price FROM appointments a LEFT JOIN services s ON a.service = s.id WHERE a.id = ?");
    $appt_stmt->bind_param("i", $appt_id);
    $appt_stmt->execute();
    $appt_data = $appt_stmt->get_result()->fetch_assoc();
    
    if ($appt_data) {
        // Calculate points (1 point per 100 pesos)
        $points_earned = floor($appt_data['service_fee'] / 100);
        
        // Update appointment status to completed and set points
        $update_stmt = $conn->prepare("UPDATE appointments SET status = 'completed', points_earned = ? WHERE id = ?");
        $update_stmt->bind_param("ii", $points_earned, $appt_id);
        $update_stmt->execute();
        
        // Update or insert into loyalty_points table
        $email = $appt_data['email'];
        $check_loyalty = $conn->prepare("SELECT id FROM loyalty_points WHERE customer_email = ?");
        $check_loyalty->bind_param("s", $email);
        $check_loyalty->execute();
        
        if ($check_loyalty->get_result()->num_rows > 0) {
            $loyalty_stmt = $conn->prepare("UPDATE loyalty_points SET points_balance = points_balance + ?, total_earned = total_earned + ? WHERE customer_email = ?");
            $loyalty_stmt->bind_param("iis", $points_earned, $points_earned, $email);
        } else {
            $loyalty_stmt = $conn->prepare("INSERT INTO loyalty_points (customer_email, points_balance, total_earned) VALUES (?, ?, ?)");
            $loyalty_stmt->bind_param("sii", $email, $points_earned, $points_earned);
        }
        $loyalty_stmt->execute();
    }
    
    header("Location: therapist_dashboard.php?session_ended=1");
    exit();
}
// Handle Collect Payment for pay-at-visit appointments
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['collect_payment'])) {
    $appt_id = intval($_POST['appointment_id']);
    $payment_method = $_POST['payment_method'];
    $payment_amount = floatval($_POST['payment_amount']);
    $customer_email = trim($_POST['customer_email']);
    
    // Calculate points (1 point per 100 pesos)
    $points_earned = floor($payment_amount / 100);
    
    // Update appointment status to completed, set points, and update payment status
    $update_stmt = $conn->prepare("UPDATE appointments SET status = 'completed', points_earned = ?, payment_status = 'paid' WHERE id = ?");
    $update_stmt->bind_param("ii", $points_earned, $appt_id);
    $update_stmt->execute();
    
    // Award loyalty points
    if (!empty($customer_email) && $points_earned > 0) {
        $check_loyalty = $conn->prepare("SELECT id FROM loyalty_points WHERE customer_email = ?");
        $check_loyalty->bind_param("s", $customer_email);
        $check_loyalty->execute();
        
        if ($check_loyalty->get_result()->num_rows > 0) {
            $loyalty_stmt = $conn->prepare("UPDATE loyalty_points SET points_balance = points_balance + ?, total_earned = total_earned + ? WHERE customer_email = ?");
            $loyalty_stmt->bind_param("iis", $points_earned, $points_earned, $customer_email);
        } else {
            $loyalty_stmt = $conn->prepare("INSERT INTO loyalty_points (customer_email, points_balance, total_earned) VALUES (?, ?, ?)");
            $loyalty_stmt->bind_param("sii", $customer_email, $points_earned, $points_earned);
        }
        $loyalty_stmt->execute();
    }
    
    header("Location: therapist_dashboard.php?payment_collected=1&points=" . $points_earned);
    exit();
}
// Get all therapists with their current status
$therapists = $conn->query("
    SELECT t.*, 
           ts.id as session_id,
           ts.customer_name,
           ts.customer_email as session_email,
           ts.service_name,
           ts.payment_amount,
           ts.session_type,
           ts.check_in_time,
           ts.status as session_status
    FROM therapists t
    LEFT JOIN therapist_sessions ts ON t.id = ts.therapist_id AND ts.status = 'active'
    WHERE t.is_active = 1
    ORDER BY t.name ASC
");

// Get today's approved appointments (not completed)
$today = date('Y-m-d');
$appointments = $conn->query("
    SELECT a.*, s.name as service_name, s.duration, s.price, a.service_fee, a.payment_status
    FROM appointments a
    LEFT JOIN services s ON a.service = s.id
    WHERE a.date = '$today' AND a.status IN ('approved', 'completed')
    ORDER BY a.status DESC, a.time ASC
");

// Get all services for dropdown
$services = $conn->query("SELECT id, name, price FROM services WHERE is_active = 1 ORDER BY name");

// Get today's cash sales summary
$today_cash = $conn->query("
    SELECT 
        COUNT(*) as total_transactions,
        COALESCE(SUM(payment_amount), 0) as total_cash,
        COALESCE(SUM(points_earned), 0) as total_points
    FROM therapist_sessions 
    WHERE DATE(check_out_time) = '$today' 
    AND payment_method = 'cash' 
    AND status = 'completed'
")->fetch_assoc();

include 'reference.php';
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Therapist Dashboard – Pamper & Relax</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    if (typeof tailwind === 'undefined') {
      document.write('<link rel="stylesheet" href="assets/css/tailwind-fallback.css">');
    } else {
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              spaGreen: '#0e3f37',
              spaGold: '#d4b26a',
              spaIvory: '#f8f5ef',
              spaWhite: '#ffffff',
              spaAccent: '#e2d4c3'
            },
            fontFamily: {
              heading: ['"Playfair Display"', 'serif'],
              body: ['Inter', 'sans-serif']
            }
          }
        }
      }
    }
  </script>
  <noscript>
    <link rel="stylesheet" href="assets/css/tailwind-fallback.css">
  </noscript>
  <script>
    setTimeout(() => location.reload(), 30000);
  </script>
</head>
<body class="font-body text-gray-800 bg-spaIvory">
<?php logout_button(); ?>

<header class="bg-spaGreen text-white fixed w-full z-50">
  <nav class="max-w-7xl mx-auto px-4 py-4">
    <div class="flex items-center justify-between">
      <a href="index.php"><img src="assets/logo/Pamper Website Logo250x100.png" class="h-10" alt="Logo"></a>
      <div class="flex items-center space-x-4">
        <?php renderNavigation(); ?>
      </div>
    </div>
  </nav>
</header>

<main class="pt-24 pb-12 px-6 max-w-7xl mx-auto">
  <div class="mb-8">
    <h1 class="font-heading text-3xl text-spaGreen">Therapist Check-In/Out Dashboard</h1>
    <p class="text-gray-600">Real-time status • Cash payments • Auto-refreshes every 30 seconds</p>
  </div>

  <?php if (isset($_GET['session_ended'])): ?>
  <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center justify-between">
    <span>✓ Session ended successfully! Points have been allocated to the customer.</span>
    <a href="therapist_dashboard.php" class="text-green-800 hover:underline text-sm">Dismiss</a>
  </div>
  <?php endif; ?>

  <?php if (isset($_GET['checkout_success'])): ?>
  <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center justify-between">
    <span>✓ Payment received and session completed! <?= isset($_GET['points']) ? '+' . $_GET['points'] . ' loyalty points awarded.' : '' ?></span>
    <a href="therapist_dashboard.php" class="text-green-800 hover:underline text-sm">Dismiss</a>
  </div>
  <?php endif; ?>

  <!-- Today's Cash Summary -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-8">
    <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-green-500">
      <p class="text-xs text-gray-500 uppercase">Today's Cash Sales</p>
      <p class="text-2xl font-bold text-green-600">₱<?= number_format($today_cash['total_cash'], 2) ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-blue-500">
      <p class="text-xs text-gray-500 uppercase">Cash Transactions</p>
      <p class="text-2xl font-bold text-blue-600"><?= $today_cash['total_transactions'] ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-md p-4 border-l-4 border-spaGold">
      <p class="text-xs text-gray-500 uppercase">Points Awarded (Cash)</p>
      <p class="text-2xl font-bold text-spaGold"><?= number_format($today_cash['total_points']) ?> pts</p>
    </div>
  </div>

  <!-- Therapist Status Cards -->
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-12">
    <?php while($t = $therapists->fetch_assoc()): 
      $is_occupied = !empty($t['session_id']);
    ?>
    <div class="bg-white rounded-xl shadow-lg overflow-hidden border-2 <?= $is_occupied ? 'border-red-400' : 'border-green-400' ?>">
      <div class="p-4 <?= $is_occupied ? 'bg-red-50' : 'bg-green-50' ?>">
        <div class="flex items-center justify-between">
          <h3 class="font-heading text-lg text-spaGreen"><?= htmlspecialchars($t['name']) ?></h3>
          <span class="px-3 py-1 rounded-full text-xs font-bold <?= $is_occupied ? 'bg-red-500 text-white' : 'bg-green-500 text-white' ?>">
            <?= $is_occupied ? 'OCCUPIED' : 'AVAILABLE' ?>
          </span>
        </div>
        <?php if(!empty($t['specialty'])): ?>
          <p class="text-sm text-gray-500"><?= htmlspecialchars($t['specialty']) ?></p>
        <?php endif; ?>
      </div>
      
      <div class="p-4">
        <?php if($is_occupied): ?>
          <div class="mb-4 p-3 bg-gray-50 rounded-lg">
            <p class="text-sm"><strong>Customer:</strong> <?= htmlspecialchars($t['customer_name']) ?></p>
            <p class="text-sm"><strong>Service:</strong> <?= htmlspecialchars($t['service_name']) ?></p>
            <p class="text-sm"><strong>Amount:</strong> <span class="text-spaGold font-semibold">₱<?= number_format($t['payment_amount'], 2) ?></span></p>
            <p class="text-sm"><strong>Type:</strong> 
              <span class="px-2 py-0.5 rounded text-xs <?= $t['session_type'] === 'walk-in' ? 'bg-orange-100 text-orange-700' : 'bg-blue-100 text-blue-700' ?>">
                <?= ucfirst($t['session_type']) ?>
              </span>
            </p>
            <p class="text-sm"><strong>Started:</strong> <?= date('g:i A', strtotime($t['check_in_time'])) ?></p>
          </div>
          <button onclick="openCheckoutModal(<?= $t['session_id'] ?>, '<?= htmlspecialchars($t['customer_name']) ?>', '<?= htmlspecialchars($t['session_email'] ?? '') ?>', <?= $t['payment_amount'] ?>)" 
                  class="block w-full text-center bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition">
            💵 Check Out & Pay
          </button>
        <?php else: ?>
          <button onclick="openCheckInModal(<?= $t['id'] ?>, '<?= htmlspecialchars($t['name']) ?>')" 
                  class="w-full bg-spaGreen text-white py-2 rounded-lg hover:bg-opacity-90 transition">
            Check In Customer
          </button>
        <?php endif; ?>
      </div>
    </div>
    <?php endwhile; ?>
  </div>

  <!-- Today's Scheduled Appointments -->
  <div class="bg-white rounded-xl shadow-lg p-6">
    <h2 class="font-heading text-xl text-spaGreen mb-4">Today's Scheduled Appointments</h2>
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead class="bg-spaIvory">
          <tr>
            <th class="px-4 py-3 text-left text-sm font-semibold">Time Slot</th>
            <th class="px-4 py-3 text-left text-sm font-semibold">Customer</th>
            <th class="px-4 py-3 text-left text-sm font-semibold">Service</th>
            <th class="px-4 py-3 text-left text-sm font-semibold">Therapist</th>
            <th class="px-4 py-3 text-left text-sm font-semibold">Status</th>
            <th class="px-4 py-3 text-left text-sm font-semibold">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <?php if($appointments->num_rows > 0): ?>
            <?php while($a = $appointments->fetch_assoc()): 
              $is_completed = ($a['status'] === 'completed');
              $points = floor($a['service_fee'] / 100);
            ?>
            <tr class="hover:bg-spaIvory/50 <?= $is_completed ? 'bg-gray-50 opacity-60' : '' ?>">
              <td class="px-4 py-3">
                <?php 
                  $start_time = strtotime($a['time']);
                  $duration_hours = isset($a['duration']) ? (int)$a['duration'] : 1;
                  $end_time = strtotime("+{$duration_hours} hours", $start_time);
                ?>
                <div class="font-medium"><?= date('g:i A', $start_time) ?> - <?= date('g:i A', $end_time) ?></div>
                <div class="text-xs text-gray-500"><?= $duration_hours == 1 ? '1 hour' : $duration_hours . ' hours' ?></div>
              </td>
              <td class="px-4 py-3">
                <div><?= htmlspecialchars($a['name']) ?></div>
                <div class="text-xs text-gray-500"><?= htmlspecialchars($a['email']) ?></div>
              </td>
              <td class="px-4 py-3">
                <div><?= htmlspecialchars($a['service_name']) ?></div>
                <div class="text-xs text-spaGold">₱<?= number_format($a['service_fee'], 2) ?> → <?= $points ?> pts</div>
                <?php if (isset($a['payment_status'])): ?>
                  <div class="text-xs mt-1">
                    <?php if ($a['payment_status'] === 'paid'): ?>
                      <span class="px-2 py-0.5 bg-green-100 text-green-700 rounded">✓ Paid</span>
                    <?php else: ?>
                      <span class="px-2 py-0.5 bg-orange-100 text-orange-700 rounded">💵 Pay at Visit</span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3">Any Available</td>
              <td class="px-4 py-3">
                <?php if ($is_completed): ?>
                  <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-medium">✓ Completed</span>
                <?php else: ?>
                  <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded text-xs font-medium">Pending</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3">
                <?php if ($is_completed): ?>
                  <span class="text-xs text-gray-400">Completed</span>
                <?php else: ?>
                  <div class="flex gap-2">
                    <button onclick="openAppointmentCheckInModal('<?= htmlspecialchars($a['name']) ?>', '<?= htmlspecialchars($a['service_name']) ?>', <?= $a['id'] ?>, '<?= htmlspecialchars($a['email']) ?>', <?= $a['service_fee'] ?>)"
                            class="px-3 py-1 bg-spaGold text-white rounded text-sm hover:bg-opacity-90">
                      Start
                    </button>
                    <?php if (isset($a['payment_status']) && $a['payment_status'] === 'pay-at-visit'): ?>
                      <button onclick="openPaymentModal(<?= $a['id'] ?>, '<?= htmlspecialchars($a['name']) ?>', '<?= htmlspecialchars($a['email']) ?>', <?= $a['service_fee'] ?>, <?= $points ?>)"
                              class="px-3 py-1 bg-green-600 text-white rounded text-sm hover:bg-green-700">
                        Collect Payment
                      </button>
                    <?php else: ?>
                      <a href="?end_session=<?= $a['id'] ?>" 
                         onclick="return confirm('End this session and award <?= $points ?> points to <?= htmlspecialchars($a['name']) ?>?')"
                         class="px-3 py-1 bg-green-600 text-white rounded text-sm hover:bg-green-700">
                        End Session
                      </a>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No appointments scheduled for today</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- Check-In Modal -->
<div id="checkInModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
  <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
    <h3 class="font-heading text-xl text-spaGreen mb-4">Check In Customer</h3>
    <form method="POST">
      <input type="hidden" name="check_in" value="1">
      <input type="hidden" name="therapist_id" id="modal_therapist_id">
      <input type="hidden" name="appointment_id" id="modal_appointment_id">
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Therapist</label>
        <input type="text" id="modal_therapist_name" class="w-full border rounded-lg px-3 py-2 bg-gray-100" readonly>
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Customer Name *</label>
        <input type="text" name="customer_name" id="modal_customer_name" required class="w-full border rounded-lg px-3 py-2">
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Customer Email <span class="text-gray-400">(for loyalty points)</span></label>
        <input type="email" name="customer_email" id="modal_customer_email" class="w-full border rounded-lg px-3 py-2" placeholder="Optional - for loyalty points">
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Service *</label>
        <select name="service_name" id="modal_service_select" required class="w-full border rounded-lg px-3 py-2" onchange="updateServiceFee()">
          <option value="">Select a service</option>
          <?php 
          $services->data_seek(0);
          while($svc = $services->fetch_assoc()): 
          ?>
            <option value="<?= htmlspecialchars($svc['name']) ?>" data-price="<?= $svc['price'] ?>">
              <?= htmlspecialchars($svc['name']) ?> - ₱<?= number_format($svc['price'], 2) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Service Fee *</label>
        <div class="relative">
          <span class="absolute left-3 top-2 text-gray-500">₱</span>
          <input type="number" name="service_fee" id="modal_service_fee" required step="0.01" min="0" class="w-full border rounded-lg px-3 py-2 pl-8">
        </div>
        <p class="text-xs text-gray-500 mt-1">Points: <span id="points_preview">0</span> pts will be earned</p>
      </div>
      
      <div class="mb-6">
        <label class="block text-sm font-medium mb-1">Session Type *</label>
        <select name="session_type" id="modal_session_type" required class="w-full border rounded-lg px-3 py-2">
          <option value="walk-in">Walk-In</option>
          <option value="scheduled">Scheduled Appointment</option>
        </select>
      </div>
      
      <div class="flex space-x-3">
        <button type="button" onclick="closeCheckInModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50">Cancel</button>
        <button type="submit" class="flex-1 bg-spaGreen text-white py-2 rounded-lg hover:bg-opacity-90">Check In</button>
      </div>
    </form>
  </div>
</div>

<!-- Checkout/Payment Modal -->
<div id="checkoutModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
  <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
    <h3 class="font-heading text-xl text-spaGreen mb-4">💵 Checkout & Payment</h3>
    <form method="POST">
      <input type="hidden" name="checkout_session" value="1">
      <input type="hidden" name="session_id" id="checkout_session_id">
      
      <div class="mb-4 p-4 bg-spaIvory rounded-lg">
        <p class="text-sm"><strong>Customer:</strong> <span id="checkout_customer_name"></span></p>
        <p class="text-lg font-bold text-spaGreen mt-2">Amount Due: ₱<span id="checkout_amount_display"></span></p>
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Payment Amount *</label>
        <div class="relative">
          <span class="absolute left-3 top-2 text-gray-500">₱</span>
          <input type="number" name="payment_amount" id="checkout_payment_amount" required step="0.01" min="0" class="w-full border rounded-lg px-3 py-2 pl-8" onchange="updateCheckoutPoints()">
        </div>
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-1">Customer Email <span class="text-gray-400">(for loyalty points)</span></label>
        <input type="email" name="customer_email" id="checkout_customer_email" class="w-full border rounded-lg px-3 py-2" placeholder="Enter email to award points">
      </div>
      
      <div class="mb-4">
        <label class="block text-sm font-medium mb-2">Payment Method *</label>
        <div class="grid grid-cols-2 gap-3">
          <label class="flex items-center p-3 border-2 rounded-lg cursor-pointer hover:border-green-400 has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
            <input type="radio" name="payment_method" value="cash" required class="mr-2" checked>
            <span class="font-medium">💵 Cash</span>
          </label>
          <label class="flex items-center p-3 border-2 rounded-lg cursor-pointer hover:border-blue-400 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
            <input type="radio" name="payment_method" value="online" class="mr-2">
            <span class="font-medium">📱 Online</span>
          </label>
        </div>
      </div>
      
      <div class="mb-6 p-3 bg-spaGold/20 rounded-lg">
        <p class="text-sm text-center">
          <span class="font-semibold text-spaGreen">Loyalty Points to Award:</span>
          <span id="checkout_points_preview" class="text-xl font-bold text-spaGold ml-2">0</span> pts
        </p>
        <p class="text-xs text-center text-gray-500 mt-1">1 point per ₱100 spent</p>
      </div>
      
      <div class="flex space-x-3">
        <button type="button" onclick="closeCheckoutModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50">Cancel</button>
        <button type="submit" class="flex-1 bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 font-semibold">
          Confirm Payment
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function openCheckInModal(therapistId, therapistName, customerName = '', serviceName = '', appointmentId = '', customerEmail = '', serviceFee = 0) {
  document.getElementById('modal_therapist_id').value = therapistId;
  document.getElementById('modal_therapist_name').value = therapistName || 'Select from appointment';
  document.getElementById('modal_customer_name').value = customerName;
  document.getElementById('modal_customer_email').value = customerEmail;
  document.getElementById('modal_appointment_id').value = appointmentId;
  document.getElementById('modal_session_type').value = appointmentId ? 'scheduled' : 'walk-in';
  
  // Set service if provided
  if (serviceName) {
    const serviceSelect = document.getElementById('modal_service_select');
    for (let opt of serviceSelect.options) {
      if (opt.value === serviceName) {
        opt.selected = true;
        break;
      }
    }
  }
  
  // Set service fee
  document.getElementById('modal_service_fee').value = serviceFee || '';
  updatePointsPreview();
  
  document.getElementById('checkInModal').classList.remove('hidden');
}

function closeCheckInModal() {
  document.getElementById('checkInModal').classList.add('hidden');
}

function updateServiceFee() {
  const select = document.getElementById('modal_service_select');
  const selectedOption = select.options[select.selectedIndex];
  const price = selectedOption.dataset.price || 0;
  document.getElementById('modal_service_fee').value = price;
  updatePointsPreview();
}

function updatePointsPreview() {
  const fee = parseFloat(document.getElementById('modal_service_fee').value) || 0;
  const points = Math.floor(fee / 100);
  document.getElementById('points_preview').textContent = points;
}

// Add event listener for service fee input
document.getElementById('modal_service_fee').addEventListener('input', updatePointsPreview);

function openCheckoutModal(sessionId, customerName, customerEmail, amount) {
  document.getElementById('checkout_session_id').value = sessionId;
  document.getElementById('checkout_customer_name').textContent = customerName;
  document.getElementById('checkout_amount_display').textContent = parseFloat(amount).toFixed(2);
  document.getElementById('checkout_payment_amount').value = amount;
  document.getElementById('checkout_customer_email').value = customerEmail || '';
  updateCheckoutPoints();
  document.getElementById('checkoutModal').classList.remove('hidden');
}

function closeCheckoutModal() {
  document.getElementById('checkoutModal').classList.add('hidden');
}

function updateCheckoutPoints() {
  const amount = parseFloat(document.getElementById('checkout_payment_amount').value) || 0;
  const points = Math.floor(amount / 100);
  document.getElementById('checkout_points_preview').textContent = points;
}
// New modal for appointment check-in with therapist selection
function openAppointmentCheckInModal(customerName, serviceName, appointmentId, customerEmail, serviceFee) {
  // Show modal to select therapist
  const modal = document.createElement('div');
  modal.id = 'tempTherapistModal';
  modal.className = 'fixed inset-0 bg-black/50 flex items-center justify-center z-50';
  modal.innerHTML = `
    <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
      <h3 class="font-heading text-xl text-spaGreen mb-4">Select Therapist</h3>
      <p class="text-sm text-gray-600 mb-4">Customer: <strong>${customerName}</strong></p>
      <p class="text-sm text-gray-600 mb-4">Service: <strong>${serviceName}</strong></p>
      <div class="space-y-2 max-h-96 overflow-y-auto mb-4">
        <?php 
        $therapists->data_seek(0);
        while($t = $therapists->fetch_assoc()): 
          $is_occupied = !empty($t['session_id']);
        ?>
        <button 
          onclick="selectTherapistForAppointment(<?= $t['id'] ?>, '<?= htmlspecialchars($t['name']) ?>', '${customerName}', '${serviceName}', ${appointmentId}, '${customerEmail}', ${serviceFee})"
          class="w-full p-3 border-2 rounded-lg text-left hover:border-spaGold transition <?= $is_occupied ? 'opacity-50 cursor-not-allowed bg-gray-100' : 'hover:bg-spaIvory' ?>"
          <?= $is_occupied ? 'disabled' : '' ?>>
          <div class="flex justify-between items-center">
            <div>
              <div class="font-medium"><?= htmlspecialchars($t['name']) ?></div>
              <?php if(!empty($t['specialty'])): ?>
                <div class="text-xs text-gray-500"><?= htmlspecialchars($t['specialty']) ?></div>
              <?php endif; ?>
            </div>
            <span class="px-2 py-1 rounded text-xs font-bold <?= $is_occupied ? 'bg-red-500 text-white' : 'bg-green-500 text-white' ?>">
              <?= $is_occupied ? 'OCCUPIED' : 'AVAILABLE' ?>
            </span>
          </div>
        </button>
        <?php endwhile; ?>
      </div>
      <button onclick="document.getElementById('tempTherapistModal').remove()" 
              class="w-full border border-gray-300 py-2 rounded-lg hover:bg-gray-50">
        Cancel
      </button>
    </div>
  `;
  document.body.appendChild(modal);
}

function selectTherapistForAppointment(therapistId, therapistName, customerName, serviceName, appointmentId, customerEmail, serviceFee) {
  document.getElementById('tempTherapistModal').remove();
  openCheckInModal(therapistId, therapistName, customerName, serviceName, appointmentId, customerEmail, serviceFee);
}

// New payment modal for pay-at-visit appointments
function openPaymentModal(appointmentId, customerName, customerEmail, amount, points) {
  const modal = document.createElement('div');
  modal.id = 'tempPaymentModal';
  modal.className = 'fixed inset-0 bg-black/50 flex items-center justify-center z-50';
  modal.innerHTML = `
    <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
      <h3 class="font-heading text-xl text-spaGreen mb-4">💵 Collect Payment</h3>
      <form method="POST" action="therapist_dashboard.php">
        <input type="hidden" name="collect_payment" value="1">
        <input type="hidden" name="appointment_id" value="${appointmentId}">
        <input type="hidden" name="customer_email" value="${customerEmail}">
        <input type="hidden" name="payment_amount" value="${amount}">
        
        <div class="mb-4 p-4 bg-spaIvory rounded-lg">
          <p class="text-sm"><strong>Customer:</strong> ${customerName}</p>
          <p class="text-lg font-bold text-spaGreen mt-2">Amount Due: ₱${parseFloat(amount).toFixed(2)}</p>
        </div>
        
        <div class="mb-4">
          <label class="block text-sm font-medium mb-2">Payment Method *</label>
          <div class="grid grid-cols-2 gap-3">
            <label class="flex items-center p-3 border-2 rounded-lg cursor-pointer hover:border-green-400 has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
              <input type="radio" name="payment_method" value="cash" required class="mr-2" checked>
              <span class="font-medium">💵 Cash</span>
            </label>
            <label class="flex items-center p-3 border-2 rounded-lg cursor-pointer hover:border-blue-400 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
              <input type="radio" name="payment_method" value="online" class="mr-2">
              <span class="font-medium">📱 Online</span>
            </label>
          </div>
        </div>
        
        <div class="mb-6 p-3 bg-spaGold/20 rounded-lg">
          <p class="text-sm text-center">
            <span class="font-semibold text-spaGreen">Loyalty Points to Award:</span>
            <span class="text-xl font-bold text-spaGold ml-2">${points}</span> pts
          </p>
        </div>
        
        <div class="flex space-x-3">
          <button type="button" onclick="document.getElementById('tempPaymentModal').remove()" 
                  class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50">Cancel</button>
          <button type="submit" class="flex-1 bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 font-semibold">
            Confirm Payment
          </button>
        </div>
      </form>
    </div>
  `;
  document.body.appendChild(modal);
}
</script>

<?php render_footer(); ?>
</body>
</html>
<?php $conn->close(); ?>