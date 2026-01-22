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

// Handle service assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_services'])) {
    $therapist_id = intval($_POST['therapist_id']);
    $services = $_POST['services'] ?? [];
    
    // Clear existing assignments
    $conn->query("DELETE FROM therapist_services WHERE therapist_id = $therapist_id");
    
    // Insert new assignments
    if (!empty($services)) {
        $stmt = $conn->prepare("INSERT INTO therapist_services (therapist_id, service_id) VALUES (?, ?)");
        foreach ($services as $service_id) {
            $stmt->bind_param("ii", $therapist_id, $service_id);
            $stmt->execute();
        }
    }
    
    header("Location: therapist_performance.php?updated=1");
    exit();
}

// Date filter
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');

// Get all therapists with performance data
$therapists_query = "
    SELECT 
        t.id,
        t.name,
        t.specialty,
        t.image,
        t.phone,
        
        -- Total completed sessions (from therapist_sessions)
        (SELECT COUNT(*) FROM therapist_sessions ts 
         WHERE ts.therapist_id = t.id 
         AND ts.status = 'completed'
         AND DATE(ts.check_in_time) BETWEEN ? AND ?) as total_sessions,
        
        -- Total hours worked (from therapist_sessions)
        (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, ts.check_in_time, ts.check_out_time)), 0) / 60 
         FROM therapist_sessions ts 
         WHERE ts.therapist_id = t.id 
         AND ts.status = 'completed'
         AND DATE(ts.check_in_time) BETWEEN ? AND ?) as total_hours,
        
        -- Total bookings assigned (from appointments)
        (SELECT COUNT(*) FROM appointments a 
         WHERE a.therapist_id = t.id 
         AND a.status IN ('approved', 'completed')
         AND DATE(a.date) BETWEEN ? AND ?) as total_bookings,
        
        -- Total revenue generated
        (SELECT COALESCE(SUM(a.service_fee), 0) FROM appointments a 
         WHERE a.therapist_id = t.id 
         AND a.status IN ('approved', 'completed')
         AND DATE(a.date) BETWEEN ? AND ?) as total_revenue,
        
        -- Average rating (placeholder for future)
        5.0 as avg_rating,
        
        -- Walk-in sessions
        (SELECT COUNT(*) FROM therapist_sessions ts 
         WHERE ts.therapist_id = t.id 
         AND ts.session_type = 'walk-in'
         AND ts.status = 'completed'
         AND DATE(ts.check_in_time) BETWEEN ? AND ?) as walkin_sessions,
        
        -- Scheduled sessions
        (SELECT COUNT(*) FROM therapist_sessions ts 
         WHERE ts.therapist_id = t.id 
         AND ts.session_type = 'scheduled'
         AND ts.status = 'completed'
         AND DATE(ts.check_in_time) BETWEEN ? AND ?) as scheduled_sessions
         
    FROM therapists t
    WHERE t.is_active = 1
    ORDER BY total_sessions DESC, total_hours DESC
";

$stmt = $conn->prepare($therapists_query);
$stmt->bind_param(
    "ssssssssssss",
    $date_from, $date_to,
    $date_from, $date_to,
    $date_from, $date_to,
    $date_from, $date_to,
    $date_from, $date_to,
    $date_from, $date_to
);

$stmt->execute();
$therapists = $stmt->get_result();

// Get all services for assignment modal
$all_services = $conn->query("SELECT id, name FROM services WHERE is_active = 1 ORDER BY name");

// Get summary stats
$summary_query = "
    SELECT 
        COUNT(DISTINCT ts.therapist_id) as active_therapists,
        COUNT(*) as total_sessions,
        COALESCE(SUM(TIMESTAMPDIFF(MINUTE, ts.check_in_time, ts.check_out_time)), 0) / 60 as total_hours
    FROM therapist_sessions ts
    WHERE ts.status = 'completed'
    AND DATE(ts.check_in_time) BETWEEN ? AND ?
";
$summary_stmt = $conn->prepare($summary_query);
$summary_stmt->bind_param("ss", $date_from, $date_to);
$summary_stmt->execute();
$summary = $summary_stmt->get_result()->fetch_assoc();

include 'reference.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Therapist Performance – Pamper & Relax</title>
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
        <h1 class="font-heading text-3xl text-spaGreen">Therapist Performance</h1>
        <p class="text-gray-600">Track work hours, bookings, and productivity</p>
      </div>
    </div>
  </div>

  <?php if (isset($_GET['updated'])): ?>
  <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
    ✓ Therapist services updated successfully!
  </div>
  <?php endif; ?>

  <!-- Date Filter -->
  <div class="bg-white rounded-xl shadow-md p-6 mb-8">
    <form method="GET" class="flex flex-wrap items-end gap-4">
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
        <input type="date" name="date_from" value="<?= $date_from ?>" 
               class="border border-spaAccent rounded-lg px-4 py-2 focus:ring-2 focus:ring-spaGold">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
        <input type="date" name="date_to" value="<?= $date_to ?>" 
               class="border border-spaAccent rounded-lg px-4 py-2 focus:ring-2 focus:ring-spaGold">
      </div>
      <button type="submit" class="px-6 py-2 bg-spaGreen text-white rounded-lg hover:bg-opacity-90 transition">
        Apply Filter
      </button>
      <a href="therapist_performance.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
        Reset
      </a>
    </form>
  </div>

  <!-- Summary Stats -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-spaGold">
      <p class="text-xs text-gray-500 uppercase tracking-wide">Active Therapists</p>
      <p class="text-3xl font-bold text-spaGreen mt-1"><?= $summary['active_therapists'] ?? 0 ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500">
      <p class="text-xs text-gray-500 uppercase tracking-wide">Total Sessions</p>
      <p class="text-3xl font-bold text-blue-600 mt-1"><?= $summary['total_sessions'] ?? 0 ?></p>
    </div>
    <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-green-500">
      <p class="text-xs text-gray-500 uppercase tracking-wide">Total Hours Worked</p>
      <p class="text-3xl font-bold text-green-600 mt-1"><?= number_format($summary['total_hours'] ?? 0, 1) ?> hrs</p>
    </div>
  </div>

  <!-- Performance Table -->
  <div class="bg-white rounded-xl shadow-lg overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full">
        <thead class="bg-spaGreen text-white">
          <tr>
            <th class="px-6 py-4 text-left text-sm font-semibold">Therapist</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Hours Worked</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Total Sessions</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Walk-ins</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Scheduled</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Bookings</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Revenue</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Services</th>
            <th class="px-6 py-4 text-center text-sm font-semibold">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-spaAccent/30">
          <?php if ($therapists->num_rows > 0): ?>
            <?php while($t = $therapists->fetch_assoc()): 
              // Get assigned services
              $services_result = $conn->query("
                SELECT s.name FROM therapist_services ts 
                JOIN services s ON ts.service_id = s.id 
                WHERE ts.therapist_id = {$t['id']}
              ");
              $assigned_services = [];
              while($s = $services_result->fetch_assoc()) {
                $assigned_services[] = $s['name'];
              }
            ?>
            <tr class="hover:bg-spaIvory/50 transition">
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 rounded-full overflow-hidden bg-gray-200 flex-shrink-0">
                    <?php if(!empty($t['image']) && file_exists($t['image'])): ?>
                      <img src="<?= $t['image'] ?>" alt="<?= htmlspecialchars($t['name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                      <div class="w-full h-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                      </div>
                    <?php endif; ?>
                  </div>
                  <div>
                    <div class="font-medium text-spaGreen"><?= htmlspecialchars($t['name']) ?></div>
                    <?php if(!empty($t['specialty'])): ?>
                      <div class="text-xs text-gray-500"><?= htmlspecialchars($t['specialty']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="font-semibold text-lg text-spaGreen"><?= number_format($t['total_hours'], 1) ?></span>
                <span class="text-xs text-gray-500">hrs</span>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-blue-100 text-blue-700 font-bold">
                  <?= $t['total_sessions'] ?>
                </span>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="px-2 py-1 bg-orange-100 text-orange-700 rounded text-sm"><?= $t['walkin_sessions'] ?></span>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-sm"><?= $t['scheduled_sessions'] ?></span>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="font-medium"><?= $t['total_bookings'] ?></span>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="font-semibold text-green-600">₱<?= number_format($t['total_revenue'], 0) ?></span>
              </td>
              <td class="px-6 py-4 text-center">
                <?php if (!empty($assigned_services)): ?>
                  <div class="flex flex-wrap gap-1 justify-center">
                    <?php foreach(array_slice($assigned_services, 0, 2) as $svc): ?>
                      <span class="px-2 py-0.5 bg-spaGold/20 text-spaGreen text-xs rounded"><?= htmlspecialchars($svc) ?></span>
                    <?php endforeach; ?>
                    <?php if (count($assigned_services) > 2): ?>
                      <span class="px-2 py-0.5 bg-gray-100 text-gray-600 text-xs rounded">+<?= count($assigned_services) - 2 ?></span>
                    <?php endif; ?>
                  </div>
                <?php else: ?>
                  <span class="text-xs text-gray-400 italic">None assigned</span>
                <?php endif; ?>
              </td>
              <td class="px-6 py-4 text-center">
                <button onclick="openAssignModal(<?= $t['id'] ?>, '<?= htmlspecialchars($t['name']) ?>')" 
                        class="px-3 py-1 bg-spaGold text-white rounded text-sm hover:bg-opacity-90 transition">
                  Assign Services
                </button>
              </td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                <p class="text-lg font-medium">No therapists found</p>
                <p class="text-sm mt-1">Add therapists to start tracking performance</p>
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<!-- Assign Services Modal -->
<div id="assignModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50">
  <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4 max-h-[80vh] overflow-y-auto">
    <h3 class="font-heading text-xl text-spaGreen mb-4">Assign Services to <span id="modal_therapist_name"></span></h3>
    <form method="POST">
      <input type="hidden" name="assign_services" value="1">
      <input type="hidden" name="therapist_id" id="modal_therapist_id">
      
      <div class="space-y-3 mb-6">
        <?php 
        $all_services->data_seek(0);
        while($service = $all_services->fetch_assoc()): 
        ?>
          <label class="flex items-center gap-3 p-3 border rounded-lg hover:bg-spaIvory cursor-pointer transition">
            <input type="checkbox" name="services[]" value="<?= $service['id'] ?>" 
                   class="service-checkbox w-5 h-5 text-spaGold rounded focus:ring-spaGold"
                   data-service-id="<?= $service['id'] ?>">
            <span class="flex-1"><?= htmlspecialchars($service['name']) ?></span>
          </label>
        <?php endwhile; ?>
      </div>
      
      <div class="flex space-x-3">
        <button type="button" onclick="closeAssignModal()" class="flex-1 border border-gray-300 py-2 rounded-lg hover:bg-gray-50">Cancel</button>
        <button type="submit" class="flex-1 bg-spaGreen text-white py-2 rounded-lg hover:bg-opacity-90">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
// Store assigned services for each therapist
const therapistServices = {
  <?php 
  $therapists->data_seek(0);
  while($t = $therapists->fetch_assoc()): 
    $services_result = $conn->query("SELECT service_id FROM therapist_services WHERE therapist_id = {$t['id']}");
    $service_ids = [];
    while($s = $services_result->fetch_assoc()) {
      $service_ids[] = $s['service_id'];
    }
  ?>
  <?= $t['id'] ?>: [<?= implode(',', $service_ids) ?>],
  <?php endwhile; ?>
};

function openAssignModal(therapistId, therapistName) {
  document.getElementById('modal_therapist_id').value = therapistId;
  document.getElementById('modal_therapist_name').textContent = therapistName;
  
  // Reset all checkboxes
  document.querySelectorAll('.service-checkbox').forEach(cb => cb.checked = false);
  
  // Check assigned services
  const assigned = therapistServices[therapistId] || [];
  assigned.forEach(serviceId => {
    const cb = document.querySelector(`.service-checkbox[data-service-id="${serviceId}"]`);
    if (cb) cb.checked = true;
  });
  
  document.getElementById('assignModal').classList.remove('hidden');
}

function closeAssignModal() {
  document.getElementById('assignModal').classList.add('hidden');
}
</script>

<?php render_footer(); ?>
</body>
</html>
<?php $conn->close(); ?>