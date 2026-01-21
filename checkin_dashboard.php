<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

include 'reference.php';

// Handle check-in action
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action === 'checkin') {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'checked-in', checked_in_time = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } elseif ($action === 'checkout') {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'completed', checked_out_time = NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } elseif ($action === 'noshow') {
        $stmt = $conn->prepare("UPDATE appointments SET status = 'no-show' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    
    header("Location: checkin_dashboard.php");
    exit();
}

// Get today's approved appointments
$today = date('Y-m-d');
$query = "SELECT a.*, s.name as service_name, s.duration, t.name as therapist_name 
          FROM appointments a
          LEFT JOIN services s ON a.service = s.id
          LEFT JOIN therapists t ON a.therapist_id = t.id
          WHERE DATE(a.date) = '$today' 
          AND a.status IN ('approved', 'checked-in', 'completed', 'no-show')
          ORDER BY a.time ASC";
$result = $conn->query($query);

// Get stats
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as pending_checkin,
    SUM(CASE WHEN status = 'checked-in' THEN 1 ELSE 0 END) as in_progress,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status = 'no-show' THEN 1 ELSE 0 END) as no_show
FROM appointments 
WHERE DATE(date) = '$today' AND status IN ('approved', 'checked-in', 'completed', 'no-show')";
$stats = $conn->query($stats_query)->fetch_assoc();
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Check-in Dashboard – Pamper & Relax</title>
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
    .status-approved { background: #fef3c7; color: #92400e; }
    .status-checked-in { background: #dbeafe; color: #1e40af; }
    .status-completed { background: #d1fae5; color: #065f46; }
    .status-no-show { background: #fee2e2; color: #991b1b; }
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
        <div class="text-right">
          <div class="text-xs opacity-80">Today's Date</div>
          <div class="font-semibold"><?php echo date('F d, Y'); ?></div>
        </div>
      </div>
    </div>
  </nav>
</header>

<main class="pt-24 pb-16 min-h-screen">
  <div class="max-w-7xl mx-auto px-6 lg:px-12">
    
    <div class="text-center mb-8">
      <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Reception Desk</p>
      <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Check-in Dashboard</h1>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
      <div class="bg-white rounded-xl shadow-md p-4 border border-spaAccent/30 text-center">
        <div class="text-3xl font-bold text-spaGreen"><?php echo $stats['total']; ?></div>
        <div class="text-sm text-gray-600">Total Today</div>
      </div>
      <div class="bg-yellow-50 rounded-xl shadow-md p-4 border border-yellow-200 text-center">
        <div class="text-3xl font-bold text-yellow-700"><?php echo $stats['pending_checkin']; ?></div>
        <div class="text-sm text-gray-600">Waiting</div>
      </div>
      <div class="bg-blue-50 rounded-xl shadow-md p-4 border border-blue-200 text-center">
        <div class="text-3xl font-bold text-blue-700"><?php echo $stats['in_progress']; ?></div>
        <div class="text-sm text-gray-600">In Progress</div>
      </div>
      <div class="bg-green-50 rounded-xl shadow-md p-4 border border-green-200 text-center">
        <div class="text-3xl font-bold text-green-700"><?php echo $stats['completed']; ?></div>
        <div class="text-sm text-gray-600">Completed</div>
      </div>
      <div class="bg-red-50 rounded-xl shadow-md p-4 border border-red-200 text-center">
        <div class="text-3xl font-bold text-red-700"><?php echo $stats['no_show']; ?></div>
        <div class="text-sm text-gray-600">No-Show</div>
      </div>
    </div>

    <!-- Appointments List -->
    <div class="bg-white rounded-xl shadow-lg border border-spaAccent/30 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full">
          <thead class="bg-spaGreen text-white">
            <tr>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Time</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Customer</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Service</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Therapist</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Status</th>
              <th class="px-6 py-4 text-left text-sm font-semibold uppercase">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-spaAccent/30">
            <?php if ($result->num_rows > 0): ?>
              <?php while($row = $result->fetch_assoc()): ?>
                <tr class="hover:bg-spaIvory/50">
                  <td class="px-6 py-4">
                    <div class="font-bold text-lg"><?php echo date('g:i A', strtotime($row['time'])); ?></div>
                    <?php if ($row['duration']): ?>
                      <div class="text-xs text-gray-500"><?php echo $row['duration']; ?>h session</div>
                    <?php endif; ?>
                  </td>
                  <td class="px-6 py-4">
                    <div class="font-medium text-spaGreen"><?php echo htmlspecialchars($row['name']); ?></div>
                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($row['phone']); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="font-medium"><?php echo htmlspecialchars($row['service_name']); ?></div>
                    <div class="text-sm text-spaGold">₱<?php echo number_format($row['service_fee'], 2); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <div class="text-sm"><?php echo htmlspecialchars($row['therapist_name'] ?? 'Any Available'); ?></div>
                  </td>
                  <td class="px-6 py-4">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold status-<?php echo $row['status']; ?>">
                      <?php echo ucwords(str_replace('-', ' ', $row['status'])); ?>
                    </span>
                    <?php if ($row['checked_in_time']): ?>
                      <div class="text-xs text-gray-500 mt-1">In: <?php echo date('g:i A', strtotime($row['checked_in_time'])); ?></div>
                    <?php endif; ?>
                    <?php if ($row['checked_out_time']): ?>
                      <div class="text-xs text-gray-500">Out: <?php echo date('g:i A', strtotime($row['checked_out_time'])); ?></div>
                    <?php endif; ?>
                  </td>
                  <td class="px-6 py-4">
                    <div class="flex space-x-2">
                      <?php if ($row['status'] === 'approved'): ?>
                        <a href="?action=checkin&id=<?php echo $row['id']; ?>" 
                           class="px-3 py-1 bg-blue-500 text-white text-sm rounded hover:bg-blue-600">
                          Check In
                        </a>
                        <a href="?action=noshow&id=<?php echo $row['id']; ?>" 
                           class="px-3 py-1 bg-red-500 text-white text-sm rounded hover:bg-red-600"
                           onclick="return confirm('Mark as no-show?')">
                          No-Show
                        </a>
                      <?php elseif ($row['status'] === 'checked-in'): ?>
                        <a href="?action=checkout&id=<?php echo $row['id']; ?>" 
                           class="px-3 py-1 bg-green-500 text-white text-sm rounded hover:bg-green-600">
                          Complete
                        </a>
                      <?php elseif ($row['status'] === 'completed'): ?>
                        <span class="text-green-600 text-sm">✓ Done</span>
                      <?php elseif ($row['status'] === 'no-show'): ?>
                        <span class="text-red-600 text-sm">✗ Missed</span>
                      <?php endif; ?>
                    </div>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                  <p>No appointments scheduled for today</p>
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
// Auto-refresh every 30 seconds
setTimeout(() => location.reload(), 30000);
</script>

</body>
</html>

<?php $conn->close(); ?>