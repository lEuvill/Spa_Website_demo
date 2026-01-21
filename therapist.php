<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// FIXED: Changed 'therapist' to 'therapists'
$result = $conn->query("SELECT * FROM therapists WHERE is_active = 1 ORDER BY name ASC");
include 'reference.php'; 
processLogin($conn);
?>
<!doctype html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Our Therapists — Pamper & Relax</title>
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
    .page-header {
      background: linear-gradient(to bottom, #f8f5ef 0%, #f8f5ef 100%);
      padding-top: 95px;
      text-align: center;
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
          <a href="index.php">
            <img src="assets/logo/Pamper Website Logo250x100.png" alt="Pamper & Relax Spa" class="h-10 w-auto object-contain"/>
          </a>
        </div>
        <?php renderNavigation(); ?>
        <div class="hidden md:block">
          <a href="index.php#appointment-section">
            <button class="border bg-spaGold border-spaGold text-white px-5 py-2 rounded-md font-medium hover:bg-white hover:text-spaGold hover:border-spaGold transition duration-300">
              Get Appointment →
            </button>
          </a>
        </div>
      </div>
    </div>
  </nav>
</header>

<main>
  <div class="text-center mb-1 page-header">
    <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Meet Our Team</p>
    <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Expert Therapists</h1>
    <p class="text-gray-600 max-w-2xl mx-auto">Our certified professionals dedicated to your wellness and relaxation.</p>
  </div>

  <section class="py-16 px-6 lg:px-12" style="max-width: 1400px; margin: 0 auto;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
      <?php if ($result && $result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
          <div style="background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,0.08); transition: transform 0.2s;">
            <a href="index.php?therapist_id=<?= $row['id'] ?>#appointment-section">
              <div style="width: 100%; height: 320px; background: linear-gradient(135deg, #f8f5ef, #e2d4c3); display: flex; align-items: center; justify-content: center;">
                <?php if(!empty($row['image']) && file_exists($row['image'])): ?>
                  <img src="<?= $row['image'] ?>" alt="<?= htmlspecialchars($row['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                <?php else: ?>
                  <div style="width: 120px; height: 120px; border-radius: 50%; background: #d4b26a; display: flex; align-items: center; justify-content: center; color: white; font-size: 3.5rem; font-weight: bold;">
                    <?= strtoupper(substr($row['name'], 0, 1)) ?>
                  </div>
                <?php endif; ?>
              </div>
              <div style="padding: 24px;">
                <h3 style="font-family: 'Playfair Display', serif; font-size: 24px; color: #0e3f37; margin: 0 0 8px 0;">
                  <?= htmlspecialchars($row['name']) ?>
                </h3>
                <?php if(!empty($row['specialization'])): ?>
                  <p style="color: #d4b26a; font-size: 14px; margin: 0 0 12px 0;">
                    <?= htmlspecialchars($row['specialization']) ?>
                  </p>
                <?php endif; ?>
                <?php if(!empty($row['phone'])): ?>
                  <p style="color: #666; font-size: 13px; margin: 0 0 12px 0;">
                    📞 <?= htmlspecialchars($row['phone']) ?>
                  </p>
                <?php endif; ?>
                <div style="margin-top: 16px; padding-top: 12px; border-top: 1px solid #e2d4c3;">
                  <span style="color: #0e3f37; font-size: 14px; font-weight: 500;">
                    Book with <?= htmlspecialchars(explode(' ', $row['name'])[0]) ?> →
                  </span>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div style="grid-column: 1/-1; text-align: center; padding: 48px 0;">
          <p style="color: #999;">No therapists available at the moment.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>

<footer class="bg-spaGreen text-white">
  <div class="max-w-6xl mx-auto px-8 md:px-12 py-16 grid md:grid-cols-3 gap-8">
    <img src="assets/logo/Pamper Website Logo250x100.png" alt="Pamper & Relax Logo" class="h-14">
    <div>
      <h4 class="font-semibold mb-3">About</h4>
      <ul class="space-y-1 text-sm opacity-80">
        <li>About Us</li>
        <li>Contacts</li>
        <li>Locations</li>
      </ul>
    </div>
  </div>
</footer>

</body>
</html>
<?php $conn->close(); ?>