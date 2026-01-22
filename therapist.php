<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$result = $conn->query("SELECT * FROM therapists WHERE is_active = 1 ORDER BY name ASC");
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
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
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
  </script>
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

  <section class="py-16 px-6 lg:px-12" style="max-width: 1400px; margin: 0 auto;">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
          <div class="therapist-card">
            <a href="index.php?therapist_id=<?= $row['id'] ?>#appointment-section">
              <div class="therapist-image">
                <?php if(!empty($row['image']) && file_exists($row['image'])): ?>
                  <img src="<?= $row['image'] ?>" alt="<?= htmlspecialchars($row['name']) ?>">
                <?php else: ?>
                  <div class="flex items-center justify-center h-full bg-gray-100">
                    <svg class="w-20 h-20 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                  </div>
                <?php endif; ?>
              </div>
              <div class="p-6 text-center">
                <h3 class="font-heading text-xl text-spaGreen mb-2"><?= htmlspecialchars($row['name']) ?></h3>
                <?php if(!empty($row['specialty'])): ?>
                  <p class="text-sm text-gray-600"><?= htmlspecialchars($row['specialty']) ?></p>
                <?php endif; ?>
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