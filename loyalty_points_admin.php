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

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Get all customers with their points
$query = "
    SELECT 
        lp.customer_email,
        lp.points_balance,
        lp.total_earned,
        lp.total_redeemed,
        lp.updated_at,
        (SELECT name FROM appointments WHERE email = lp.customer_email ORDER BY created_at DESC LIMIT 1) as customer_name,
        (SELECT COUNT(*) FROM appointments WHERE email = lp.customer_email AND status = 'completed') as total_appointments,
        (SELECT COUNT(*) FROM orders WHERE customer_email = lp.customer_email AND status = 'approved') as total_orders,
        (SELECT SUM(service_fee) FROM appointments WHERE email = lp.customer_email AND status = 'completed') as total_spent_services,
        (SELECT SUM(total_amount) FROM orders WHERE customer_email = lp.customer_email AND status = 'approved') as total_spent_products
    FROM loyalty_points lp
    WHERE 1=1
";

if (!empty($search)) {
    $search_escaped = $conn->real_escape_string($search);
    $query .= " AND (lp.customer_email LIKE '%$search_escaped%' 
                OR (SELECT name FROM appointments WHERE email = lp.customer_email LIMIT 1) LIKE '%$search_escaped%')";
}

$query .= " ORDER BY lp.points_balance DESC";
$result = $conn->query($query);

// Get summary stats
$stats = $conn->query("
    SELECT 
        COUNT(*) as total_customers,
        SUM(points_balance) as total_points_outstanding,
        SUM(total_earned) as total_points_earned,
        SUM(total_redeemed) as total_points_redeemed
    FROM loyalty_points
")->fetch_assoc();

include 'reference.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Loyalty Points Management – Pamper & Relax</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <!-- Try CDN first, fallback to local -->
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
</head>
<body class="font-body text-gray-800 bg-spaIvory">
<?php logout_button(); ?>

<header class="bg-spaGreen text-white fixed w-full z-50">
  <nav class="max-w-7xl mx-auto px-4 py-4">
    <div class="flex items-center justify-between">
      <a href="index.php"><img src="assets/logo/Pamper Website Logo250x100.png" class="h-10" alt="Logo"></a>
      <?php renderNavigation(); ?>
    </div>
  </nav>
</header>

<main class="pt-24 pb-12 px-6 max-w-7xl mx-auto">
  
  <!-- Header -->
  <div class="mb-8">
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="font-heading text-3xl text-spaGreen">Loyalty Points Management</h1>
        <p class="text-gray-600">Track and manage customer loyalty points</p>
      </div>
      <div class="flex gap-3">
        <a href="therapist_dashboard.php" class="px-4 py-2 bg-spaGreen text-white rounded-lg hover:bg-opacity-90 transition">
          ← Back to Dashboard
        </a>
      </div>
    </div>
  </div>

  <!-- Statistics Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-spaGold">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Members</p>
          <p class="text-3xl font-bold text-spaGreen mt-1"><?= number_format($stats['total_customers'] ?? 0) ?></p>
        </div>
        <div class="bg-spaIvory rounded-full p-3">
          <svg class="w-8 h-8 text-spaGold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-yellow-500">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">Points Outstanding</p>
          <p class="text-3xl font-bold text-yellow-600 mt-1"><?= number_format($stats['total_points_outstanding'] ?? 0) ?></p>
        </div>
        <div class="bg-yellow-50 rounded-full p-3">
          <svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
          </svg>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-green-500">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Earned</p>
          <p class="text-3xl font-bold text-green-600 mt-1"><?= number_format($stats['total_points_earned'] ?? 0) ?></p>
        </div>
        <div class="bg-green-50 rounded-full p-3">
          <svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
          </svg>
        </div>
      </div>
    </div>

    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-purple-500">
      <div class="flex items-center justify-between">
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">Total Redeemed</p>
          <p class="text-3xl font-bold text-purple-600 mt-1"><?= number_format($stats['total_points_redeemed'] ?? 0) ?></p>
        </div>
        <div class="bg-purple-50 rounded-full p-3">
          <svg class="w-8 h-8 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/>
          </svg>
        </div>
      </div>
    </div>
  </div>

  <!-- Info Banner -->
  <div class="bg-gradient-to-r from-spaGold to-yellow-500 rounded-xl p-6 mb-8 text-white">
    <div class="flex items-center gap-4">
      <div class="bg-white/20 rounded-full p-3">
        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
      </div>
      <div>
        <h3 class="font-semibold text-lg">Points System</h3>
        <p class="opacity-90">Customers earn <strong>1 point for every ₱100</strong> spent on services and products. Rewards redemption coming soon!</p>
      </div>
    </div>
  </div>

  <!-- Search -->
  <div class="bg-white rounded-xl shadow-md p-6 mb-6">
    <form method="GET" class="flex gap-4">
      <div class="flex-1">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
               placeholder="Search by name or email..." 
               class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-spaGold">
      </div>
      <button type="submit" class="px-6 py-2 bg-spaGreen text-white rounded-lg hover:bg-opacity-90 transition">
        Search
      </button>
      <?php if (!empty($search)): ?>
      <a href="loyalty_points_admin.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
        Clear
      </a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Customer Points Table -->
  <div class="bg-white rounded-xl shadow-lg overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead class="bg-spaGreen text-white">
          <tr>
            <th class="px-6 py-4 text-left text-sm font-semibold">Customer</th>
            <th class="px-6 py-4 text-left text-sm font-semibold">Points Balance</th>
            <th class="px-6 py-4 text-left text-sm font-semibold">Total Earned</th>
            <th class="px-6 py-4 text-left text-sm font-semibold">Total Redeemed</th>
            <th class="px-6 py-4 text-left text-sm font-semibold">Activity</th>
            <th class="px-6 py-4 text-left text-sm font-semibold">Total Spent</th>
            <th class="px-6 py-4 text-left text-sm font-semibold">Last Updated</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-spaAccent/30">
          <?php if ($result && $result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): 
              $total_spent = ($row['total_spent_services'] ?? 0) + ($row['total_spent_products'] ?? 0);
            ?>
            <tr class="hover:bg-spaIvory/50 transition">
              <td class="px-6 py-4">
                <div class="font-medium text-spaGreen"><?= htmlspecialchars($row['customer_name'] ?? 'N/A') ?></div>
                <div class="text-xs text-gray-500"><?= htmlspecialchars($row['customer_email']) ?></div>
              </td>
              <td class="px-6 py-4">
                <span class="inline-flex items-center gap-1 px-3 py-1 bg-gradient-to-r from-spaGold to-yellow-500 text-white rounded-full font-bold">
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                  </svg>
                  <?= number_format($row['points_balance']) ?>
                </span>
              </td>
              <td class="px-6 py-4">
                <span class="text-green-600 font-medium">+<?= number_format($row['total_earned']) ?></span>
              </td>
              <td class="px-6 py-4">
                <span class="text-purple-600 font-medium">-<?= number_format($row['total_redeemed']) ?></span>
              </td>
              <td class="px-6 py-4">
                <div class="text-sm">
                  <span class="inline-flex items-center gap-1 text-blue-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                    <?= $row['total_appointments'] ?? 0 ?> appointments
                  </span>
                </div>
                <div class="text-sm">
                  <span class="inline-flex items-center gap-1 text-purple-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <?= $row['total_orders'] ?? 0 ?> orders
                  </span>
                </div>
              </td>
              <td class="px-6 py-4">
                <span class="font-semibold text-spaGreen">₱<?= number_format($total_spent, 2) ?></span>
              </td>
              <td class="px-6 py-4">
                <div class="text-sm text-gray-600"><?= date('M d, Y', strtotime($row['updated_at'])) ?></div>
                <div class="text-xs text-gray-400"><?= date('g:i A', strtotime($row['updated_at'])) ?></div>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                <svg class="w-16 h-16 mx-auto mb-4 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                </svg>
                <p class="text-lg font-medium">No loyalty members found</p>
                <p class="text-sm mt-1">Points will appear here when customers complete services</p>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<?php render_footer(); ?>
</body>
</html>
<?php $conn->close(); ?>