<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Get selected service from URL
$selected_service = isset($_GET['service_id']) ? intval($_GET['service_id']) : null;

// Get all services for filter dropdown
$services_list = $conn->query("SELECT id, name FROM services WHERE is_active = 1 ORDER BY name");

// Build query based on whether service is selected
if ($selected_service) {
    // Get recommended therapists for this service (sorted by performance)
    $query = "
        SELECT t.*, 
            (SELECT COUNT(*) FROM therapist_sessions ts 
             WHERE ts.therapist_id = t.id AND ts.status = 'completed') as total_sessions,
            (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, ts.check_in_time, ts.check_out_time)), 0) / 60 
             FROM therapist_sessions ts 
             WHERE ts.therapist_id = t.id AND ts.status = 'completed') as total_hours,
            (SELECT COUNT(*) FROM appointments a 
             WHERE a.therapist_id = t.id AND a.status IN ('approved', 'completed')) as total_bookings,
            CASE WHEN ts_svc.therapist_id IS NOT NULL THEN 1 ELSE 0 END as is_specialist
        FROM therapists t
        LEFT JOIN therapist_services ts_svc ON t.id = ts_svc.therapist_id AND ts_svc.service_id = ?
        WHERE t.is_active = 1
        ORDER BY is_specialist DESC, total_sessions DESC, total_hours DESC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $selected_service);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Get service name
    $svc_stmt = $conn->prepare("SELECT name FROM services WHERE id = ?");
    $svc_stmt->bind_param("i", $selected_service);
    $svc_stmt->execute();
    $selected_service_name = $svc_stmt->get_result()->fetch_assoc()['name'] ?? '';
} else {
    // Get all therapists sorted by performance
    $result = $conn->query("
        SELECT t.*, 
            (SELECT COUNT(*) FROM therapist_sessions ts 
             WHERE ts.therapist_id = t.id AND ts.status = 'completed') as total_sessions,
            (SELECT COALESCE(SUM(TIMESTAMPDIFF(MINUTE, ts.check_in_time, ts.check_out_time)), 0) / 60 
             FROM therapist_sessions ts 
             WHERE ts.therapist_id = t.id AND ts.status = 'completed') as total_hours,
            (SELECT COUNT(*) FROM appointments a 
             WHERE a.therapist_id = t.id AND a.status IN ('approved', 'completed')) as total_bookings
        FROM therapists t
        WHERE t.is_active = 1
        ORDER BY total_sessions DESC, total_hours DESC
    ");
    $selected_service_name = '';
}

include 'reference.php'; 
processLogin($conn);
?>
<!doctype html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Our Therapists – Pamper & Relax</title>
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
  <style>
    .therapist-card {
      background: white;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 2px 12px rgba(0,0,0,0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .therapist-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    }
    .therapist-image {
      width: 100%;
      height: 280px;
      overflow: hidden;
      background: #f5f5f5;
    }
    .therapist-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .recommended-badge {
      position: absolute;
      top: 12px;
      left: 12px;
      background: linear-gradient(135deg, #d4b26a, #c9a54e);
      color: white;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 4px;
      box-shadow: 0 2px 8px rgba(212, 178, 106, 0.4);
    }
    .specialist-badge {
      position: absolute;
      top: 12px;
      right: 12px;
      background: #0e3f37;
      color: white;
      padding: 6px 12px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 600;
    }
    .stats-pill {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      padding: 4px 10px;
      background: #f8f5ef;
      border-radius: 20px;
      font-size: 12px;
      color: #666;
    }
  </style>
</head>
<body class="font-body text-gray-800 bg-spaIvory antialiased">
<?php logout_button(); ?>

<header class="nav-blur text-white fixed w-full z-50 border-b border-white/10 bg-spaGreen">
  <nav>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <div class="flex-shrink-0">
          <a href="index.php" class="flex items-center space-x-2">
            <img src="assets/logo/Pamper Website Logo250x100.png" alt="Pamper & Relax Spa" class="h-8 sm:h-9 md:h-10 lg:h-12 w-auto object-contain"/>
          </a>
        </div>
        <?php renderNavigation(); ?>
        
        <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <div class="hidden md:block">
          <a href="add_therapist.php">
            <button class="border bg-spaGold border-spaGold text-white px-5 py-2 rounded-md font-medium hover:bg-white hover:text-spaGold transition duration-300">
              Add Therapist →
            </button>
          </a>
        </div>
        <?php else: ?>
        <div class="hidden md:block">
          <a href="index.php#appointment-section">
            <button class="border bg-spaGold border-spaGold text-white px-5 py-2 rounded-md font-medium hover:bg-white hover:text-spaGold transition duration-300">
              Get Appointment →
            </button>
          </a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </nav>
</header>

<main>
  <div class="text-center mb-1 pt-24 pb-8 bg-spaIvory">
    <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Meet Our Team</p>
    <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Our Therapists</h1>
    <p class="text-gray-600 max-w-2xl mx-auto">Professional and certified therapists dedicated to your wellness.</p>
  </div>

  <!-- Service Filter -->
  <section class="px-6 lg:px-12 mb-8" style="max-width: 1400px; margin: 0 auto;">
    <div class="bg-white rounded-xl shadow-md p-6">
      <form method="GET" class="flex flex-wrap items-center gap-4">
        <label class="font-medium text-spaGreen">Find therapist for:</label>
        <select name="service_id" onchange="this.form.submit()" 
                class="flex-1 min-w-[200px] border border-spaAccent rounded-lg px-4 py-2 focus:ring-2 focus:ring-spaGold">
          <option value="">All Services</option>
          <?php while($svc = $services_list->fetch_assoc()): ?>
            <option value="<?= $svc['id'] ?>" <?= $selected_service == $svc['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($svc['name']) ?>
            </option>
          <?php endwhile; ?>
        </select>
        <?php if ($selected_service): ?>
          <a href="therapist.php" class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
            Clear Filter
          </a>
        <?php endif; ?>
      </form>
      
      <?php if ($selected_service && $selected_service_name): ?>
        <div class="mt-4 p-4 bg-spaIvory rounded-lg">
          <p class="text-sm text-gray-600">
            <span class="font-semibold text-spaGreen">💡 Recommendation:</span> 
            Therapists are sorted by experience and specialization for 
            <span class="font-semibold"><?= htmlspecialchars($selected_service_name) ?></span>. 
            Look for the <span class="text-spaGold font-semibold">★ Recommended</span> badge!
          </p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="py-8 px-6 lg:px-12" style="max-width: 1400px; margin: 0 auto;">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
      <?php if ($result && $result->num_rows > 0): ?>
        <?php 
        $rank = 0;
        while($row = $result->fetch_assoc()): 
          $rank++;
          $is_specialist = isset($row['is_specialist']) && $row['is_specialist'] == 1;
          $is_top_performer = $rank <= 3 && ($row['total_sessions'] > 0 || $row['total_bookings'] > 0);
        ?>
          <div class="therapist-card relative">
            <a href="index.php?therapist_id=<?= $row['id'] ?><?= $selected_service ? '&service_id=' . $selected_service : '' ?>#appointment-section">
              <div class="therapist-image relative">
                <?php if(!empty($row['image']) && file_exists($row['image'])): ?>
                  <img src="<?= $row['image'] ?>" alt="<?= htmlspecialchars($row['name']) ?>">
                <?php else: ?>
                  <div class="flex items-center justify-center h-full bg-gray-100">
                    <svg class="w-20 h-20 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                  </div>
                <?php endif; ?>
                
                <?php if ($selected_service && $is_top_performer): ?>
                  <div class="recommended-badge">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                      <path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    Recommended
                  </div>
                <?php endif; ?>
                
                <?php if ($is_specialist): ?>
                  <div class="specialist-badge">Specialist</div>
                <?php endif; ?>
              </div>
              <div class="p-6">
                <h3 class="font-heading text-xl text-spaGreen mb-2 text-center"><?= htmlspecialchars($row['name']) ?></h3>
                <?php if(!empty($row['specialty'])): ?>
                  <p class="text-sm text-gray-600 text-center mb-3"><?= htmlspecialchars($row['specialty']) ?></p>
                <?php endif; ?>
                
                <!-- Performance Stats -->
                <div class="flex justify-center gap-2 flex-wrap">
                  <?php if ($row['total_sessions'] > 0): ?>
                    <span class="stats-pill">
                      <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                      </svg>
                      <?= $row['total_sessions'] ?> sessions
                    </span>
                  <?php endif; ?>
                  <?php if ($row['total_hours'] > 0): ?>
                    <span class="stats-pill">
                      <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                      </svg>
                      <?= number_format($row['total_hours'], 0) ?> hrs
                    </span>
                  <?php endif; ?>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-span-full text-center py-12">
          <p class="text-gray-500">No therapists available at the moment.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php render_footer(); ?>
</body>
</html>
<?php $conn->close(); ?>