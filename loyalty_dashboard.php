<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

include 'reference.php';

// Get all customers with loyalty info
$customers_query = "SELECT * FROM customers ORDER BY loyalty_points DESC, total_visits DESC";
$customers_result = $conn->query($customers_query);

// Get loyalty statistics
$stats_query = "SELECT 
    COUNT(*) as total_customers,
    SUM(CASE WHEN loyalty_tier = 'Bronze' THEN 1 ELSE 0 END) as bronze,
    SUM(CASE WHEN loyalty_tier = 'Silver' THEN 1 ELSE 0 END) as silver,
    SUM(CASE WHEN loyalty_tier = 'Gold' THEN 1 ELSE 0 END) as gold,
    SUM(CASE WHEN loyalty_tier = 'Platinum' THEN 1 ELSE 0 END) as platinum,
    SUM(loyalty_points) as total_points,
    SUM(total_spent) as total_revenue
FROM customers";
$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Loyalty Dashboard – Pamper & Relax</title>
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
  <style>
    .tier-bronze { background: linear-gradient(135deg, #cd7f32 0%, #b87333 100%); }
    .tier-silver { background: linear-gradient(135deg, #c0c0c0 0%, #a8a8a8 100%); }
    .tier-gold { background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%); }
    .tier-platinum { background: linear-gradient(135deg, #e5e4e2 0%, #b8b8b8 100%); }
  </style>
</head>
<body class="font-body text-gray-800 bg-spaIvory antialiased">

<?php logout_button(); ?>

<header class="bg-spaGreen text-white fixed w-full z-50 border-b border-white/10">
  <nav>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <a href="index.php">
          <img src="assets/logo/Pamper Website Logo250x100.png" alt="Logo" class="h-10 w-auto"/>
        </a>
        <?php renderNavigation(); ?>
        <a href="loyalty_rewards.php">
          <button class="bg-spaGold text-white px-4 py-2 rounded hover:bg-white hover:text-spaGold transition">
            Manage Rewards
          </button>
        </a>
      </div>
    </div>
  </nav>
</header>

<main class="pt-24 pb-16 min-h-screen">
  <div class="max-w-7xl mx-auto px-6 lg:px-12">
    
    <div class="text-center mb-8">
      <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Suki Program</p>
      <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Loyalty Dashboard</h1>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
      <div class="bg-white rounded-xl shadow-md p-6 border border-spaAccent/30 text-center">
        <div class="text-3xl font-bold text-spaGreen"><?php echo $stats['total_customers']; ?></div>
        <div class="text-sm text-gray-600">Total Members</div>
      </div>
      <div class="tier-bronze rounded-xl shadow-md p-6 text-center text-white">
        <div class="text-3xl font-bold"><?php echo $stats['bronze']; ?></div>
        <div class="text-sm">Bronze Tier</div>
      </div>
      <div class="tier-silver rounded-xl shadow-md p-6 text-center text-white">
        <div class="text-3xl font-bold"><?php echo $stats['silver']; ?></div>
        <div class="text-sm">Silver Tier</div>
      </div>
      <div class="tier-gold rounded-xl shadow-md p-6 text-center text-gray-800">
        <div class="text-3xl font-bold"><?php echo $stats['gold']; ?></div>
        <div class="text-sm">Gold Tier</div>
      </div>
    </div>

    <div class="grid md:grid-cols-2 gap-4 mb-8">
      <div class="bg-gradient-to-r from-spaGreen to-spaGreen/80 rounded-xl shadow-md p-6 text-white text-center">
        <div class="text-4xl font-bold"><?php echo number_format($stats['total_points']); ?></div>
        <div class="text-sm opacity-90">Total Points in Circulation</div>
      </div>
      <div class="bg-gradient-to-r from-spaGold to-yellow-600 rounded-xl shadow-md p-6 text-white text-center">
        <div class="text-4xl font-bold">₱<?php echo number_format($stats['total_revenue'], 2); ?></div>
        <div class="text-sm opacity-90">Total Revenue from Members</div>
      </div>
    </div>

    <!-- Customer Search -->
    <div class="bg-white rounded-xl shadow-md p-6 mb-6 border border-spaAccent/30">
      <input type="text" id="customer-search" placeholder="Search customers by name, phone, or email..." 
        class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold"
        onkeyup="searchCustomers()">
    </div>

    <!-- Customers List -->
    <div class="bg-white rounded-xl shadow-lg border border-spaAccent/30 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full" id="customers-table">
          <thead class="bg-spaGreen text-white">
            <tr>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Customer</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Contact</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Tier</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Points</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Visits</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Total Spent</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Last Visit</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-spaAccent/30">
            <?php if ($customers_result->num_rows > 0): ?>
              <?php while($customer = $customers_result->fetch_assoc()): ?>
                <tr class="hover:bg-spaIvory/50 customer-row">
                  <td class="px-6 py-4">
                    <div class="font-medium text-spaGreen"><?php echo htmlspecialchars($customer['name']); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="text-sm"><?php echo htmlspecialchars($customer['phone']); ?></div>
                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($customer['email'] ?? 'N/A'); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-bold tier-<?php echo strtolower($customer['loyalty_tier']); ?> text-white">
                      <?php echo $customer['loyalty_tier']; ?>
                    </span>
                  </td>
                  <td class="px-6 py-4">
                    <div class="text-lg font-bold text-spaGold"><?php echo number_format($customer['loyalty_points']); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="font-semibold"><?php echo $customer['total_visits']; ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="text-spaGreen font-semibold">₱<?php echo number_format($customer['total_spent'], 2); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="text-sm"><?php echo $customer['last_visit_date'] ? date('M d, Y', strtotime($customer['last_visit_date'])) : 'Never'; ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <button onclick="viewCustomerDetails(<?php echo $customer['id']; ?>)" 
                      class="px-3 py-1 bg-spaGold text-white text-sm rounded hover:bg-spaGreen transition">
                      View Details
                    </button>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                  No customers enrolled in loyalty program yet
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</main>

<script>
function searchCustomers() {
  const input = document.getElementById('customer-search').value.toLowerCase();
  const rows = document.querySelectorAll('.customer-row');
  
  rows.forEach(row => {
    const text = row.textContent.toLowerCase();
    row.style.display = text.includes(input) ? '' : 'none';
  });
}

function viewCustomerDetails(customerId) {
  window.location.href = `customer_profile.php?id=${customerId}`;
}
</script>

</body>
</html>

<?php $conn->close(); ?>