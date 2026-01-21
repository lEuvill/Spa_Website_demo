<?php
session_start();

// Check if user is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

include 'reference.php';

// Handle Add Therapist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_therapist'])) {
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $specialization = trim($_POST['specialization']);
    $image = null;

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($filetype, $allowed)) {
            $upload_dir = 'uploads/therapists/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $new_filename = uniqid() . '.' . $filetype;
            $destination = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                $image = $destination;
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO therapists (name, phone, specialization, image, is_active) VALUES (?, ?, ?, ?, 1)");
    $stmt->bind_param("ssss", $name, $phone, $specialization, $image);
    $stmt->execute();
    header("Location: add_therapists.php?success=1");
    exit();
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM therapists WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: add_therapists.php");
    exit();
}

// Handle Toggle Active/Inactive
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    $stmt = $conn->prepare("UPDATE therapists SET is_active = NOT is_active WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: add_therapists.php");
    exit();
}

// Fetch all therapists
$result = $conn->query("SELECT * FROM therapists ORDER BY created_at DESC");
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Manage Therapists â€” Pamper & Relax</title>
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

<!-- Header -->
<header class="bg-spaGreen text-white fixed w-full z-50 border-b border-white/10">
  <nav>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <a href="index.php" class="flex items-center space-x-2">
          <img src="assets/logo/Pamper Website Logo250x100.png" alt="Logo" class="h-10 w-auto object-contain"/>
        </a>
        <?php renderNavigation(); ?>
        <a href="appointments.php">
          <button class="border bg-spaGold border-spaGold text-white px-5 py-2 rounded-md font-medium hover:bg-white hover:text-spaGold transition duration-300">
            Appointments â†’
          </button>
        </a>
      </div>
    </div>
  </nav>
</header>

<main class="pt-24 pb-16 min-h-screen">
  <div class="max-w-6xl mx-auto px-6 lg:px-12">
    
    <!-- Page Title -->
    <div class="text-center mb-12">
      <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Admin Panel</p>
      <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Manage Therapists</h1>
    </div>

    <?php if (isset($_GET['success'])): ?>
      <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
        Therapist added successfully!
      </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-8">
      
      <!-- Add Therapist Form -->
      <div class="bg-white rounded-2xl shadow-lg border border-spaAccent/30 p-8">
        <h2 class="font-heading text-2xl text-spaGreen mb-6">Add New Therapist</h2>
        
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
            <input type="text" name="name" required class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
            <input type="text" name="phone" class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Specialization</label>
            <input type="text" name="specialization" placeholder="e.g. Swedish Massage, Deep Tissue" class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Photo</label>
            <input type="file" name="image" accept="image/*" class="w-full px-4 py-3 rounded-lg border border-spaAccent bg-spaIvory/30 focus:outline-none focus:ring-2 focus:ring-spaGold">
          </div>

          <button type="submit" name="add_therapist" class="w-full bg-spaGold hover:bg-spaGreen text-white py-4 rounded-lg transition duration-300 font-medium text-lg mt-6">
            Add Therapist
          </button>
        </form>
      </div>

      <!-- Therapists List -->
      <div class="bg-white rounded-2xl shadow-lg border border-spaAccent/30 p-8">
        <h2 class="font-heading text-2xl text-spaGreen mb-6">Current Therapists</h2>
        
        <div class="space-y-4 max-h-[500px] overflow-y-auto">
          <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
              <div class="flex items-center justify-between p-4 border border-spaAccent/30 rounded-lg <?php echo $row['is_active'] ? 'bg-white' : 'bg-gray-100 opacity-60'; ?>">
                <div class="flex items-center space-x-4">
                  <?php if (!empty($row['image']) && file_exists($row['image'])): ?>
                    <img src="<?php echo $row['image']; ?>" alt="<?php echo htmlspecialchars($row['name']); ?>" class="w-12 h-12 rounded-full object-cover">
                  <?php else: ?>
                    <div class="w-12 h-12 rounded-full bg-spaGold flex items-center justify-center text-white font-bold">
                      <?php echo strtoupper(substr($row['name'], 0, 1)); ?>
                    </div>
                  <?php endif; ?>
                  <div>
                    <div class="font-medium text-spaGreen"><?php echo htmlspecialchars($row['name']); ?></div>
                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($row['specialization'] ?? 'No specialization'); ?></div>
                    <?php if (!$row['is_active']): ?>
                      <span class="text-xs text-red-500">(Inactive)</span>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="flex space-x-2">
                  <a href="?toggle=<?php echo $row['id']; ?>" class="p-2 <?php echo $row['is_active'] ? 'bg-yellow-100 hover:bg-yellow-200 text-yellow-700' : 'bg-green-100 hover:bg-green-200 text-green-700'; ?> rounded-lg transition" title="<?php echo $row['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                    <?php if ($row['is_active']): ?>
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    <?php else: ?>
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <?php endif; ?>
                  </a>
                  <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this therapist?')" class="p-2 bg-red-100 hover:bg-red-200 text-red-700 rounded-lg transition" title="Delete">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                  </a>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <p class="text-gray-500 text-center py-8">No therapists yet. Add your first one!</p>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</main>


</body>
</html>

<?php $conn->close(); ?>