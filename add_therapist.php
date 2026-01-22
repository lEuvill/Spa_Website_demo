<?php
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

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $specialty = trim($_POST['specialty']);
    $phone = trim($_POST['phone']);
    $image = null;

    // Validate required fields
    if (empty($name)) {
        $error = "Therapist name is required.";
    } else {
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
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
            } else {
                $error = "Invalid image format. Allowed: JPG, PNG, GIF, WEBP";
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("INSERT INTO therapists (name, specialty, phone, image, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->bind_param("ssss", $name, $specialty, $phone, $image);
            
            if ($stmt->execute()) {
                $success = "Therapist added successfully!";
                // Clear form
                $_POST = [];
            } else {
                $error = "Failed to add therapist: " . $conn->error;
            }
            $stmt->close();
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("UPDATE therapists SET is_active = 0 WHERE id = $id");
    header("Location: add_therapist.php?deleted=1");
    exit();
}

// Handle restore
if (isset($_GET['restore'])) {
    $id = intval($_GET['restore']);
    $conn->query("UPDATE therapists SET is_active = 1 WHERE id = $id");
    header("Location: add_therapist.php?restored=1");
    exit();
}

// Get all therapists
$therapists = $conn->query("SELECT * FROM therapists ORDER BY is_active DESC, name ASC");

include 'reference.php';
?>
<!doctype html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Add Therapist – Pamper & Relax</title>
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
        <div class="hidden md:block">
          <a href="therapist.php">
            <button class="border bg-spaGold border-spaGold text-white px-5 py-2 rounded-md font-medium hover:bg-white hover:text-spaGold transition duration-300">
              ← View Therapists
            </button>
          </a>
        </div>
      </div>
    </div>
  </nav>
</header>

<main class="pt-24 pb-12 px-6">
  <div class="max-w-6xl mx-auto">
    
    <!-- Page Header -->
    <div class="text-center mb-8">
      <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Admin Panel</p>
      <h1 class="font-heading text-4xl text-spaGreen mb-4">Manage Therapists</h1>
    </div>

    <!-- Alerts -->
    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
      <?= htmlspecialchars($success) ?>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['deleted'])): ?>
    <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-lg mb-6">
      Therapist has been deactivated.
    </div>
    <?php endif; ?>
    
    <?php if (isset($_GET['restored'])): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
      Therapist has been restored.
    </div>
    <?php endif; ?>

    <div class="grid lg:grid-cols-2 gap-8">
      
      <!-- Add Therapist Form -->
      <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="font-heading text-2xl text-spaGreen mb-6">Add New Therapist</h2>
        
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Name *</label>
            <input type="text" name="name" required 
                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                   class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-spaGold"
                   placeholder="Enter therapist name">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Specialty</label>
            <input type="text" name="specialty" 
                   value="<?= htmlspecialchars($_POST['specialty'] ?? '') ?>"
                   class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-spaGold"
                   placeholder="e.g., Swedish Massage, Aromatherapy">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
            <input type="text" name="phone" 
                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                   class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-spaGold"
                   placeholder="Contact number">
          </div>
          
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Photo</label>
            <div class="border-2 border-dashed border-spaAccent rounded-lg p-4 text-center hover:border-spaGold transition cursor-pointer" 
                 onclick="document.getElementById('imageInput').click()">
              <input type="file" name="image" id="imageInput" accept="image/*" class="hidden" onchange="previewImage(this)">
              <div id="uploadPlaceholder">
                <svg class="w-12 h-12 mx-auto text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <p class="text-sm text-gray-500">Click to upload photo</p>
                <p class="text-xs text-gray-400 mt-1">JPG, PNG, GIF, WEBP (Max 5MB)</p>
              </div>
              <div id="imagePreview" class="hidden">
                <img id="previewImg" src="" alt="Preview" class="max-h-40 mx-auto rounded-lg">
                <p id="imageName" class="text-sm text-spaGreen mt-2"></p>
              </div>
            </div>
          </div>
          
          <button type="submit" class="w-full bg-spaGreen text-white py-3 rounded-lg font-medium hover:bg-opacity-90 transition">
            Add Therapist
          </button>
        </form>
      </div>
      
      <!-- Therapist List -->
      <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="font-heading text-2xl text-spaGreen mb-6">All Therapists</h2>
        
        <div class="space-y-4 max-h-[600px] overflow-y-auto">
          <?php if ($therapists && $therapists->num_rows > 0): ?>
            <?php while($t = $therapists->fetch_assoc()): ?>
              <div class="flex items-center space-x-4 p-4 rounded-lg <?= $t['is_active'] ? 'bg-spaIvory' : 'bg-gray-100 opacity-60' ?>">
                <div class="w-16 h-16 rounded-full overflow-hidden bg-gray-200 flex-shrink-0">
                  <?php if(!empty($t['image']) && file_exists($t['image'])): ?>
                    <img src="<?= $t['image'] ?>" alt="<?= htmlspecialchars($t['name']) ?>" class="w-full h-full object-cover">
                  <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center">
                      <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                      </svg>
                    </div>
                  <?php endif; ?>
                </div>
                
                <div class="flex-1 min-w-0">
                  <h3 class="font-medium text-spaGreen truncate"><?= htmlspecialchars($t['name']) ?></h3>
                  <?php if(!empty($t['specialty'])): ?>
                    <p class="text-sm text-gray-500 truncate"><?= htmlspecialchars($t['specialty']) ?></p>
                  <?php endif; ?>
                  <?php if(!empty($t['phone'])): ?>
                    <p class="text-xs text-gray-400"><?= htmlspecialchars($t['phone']) ?></p>
                  <?php endif; ?>
                  <?php if(!$t['is_active']): ?>
                    <span class="inline-block px-2 py-0.5 bg-red-100 text-red-600 text-xs rounded mt-1">Inactive</span>
                  <?php endif; ?>
                </div>
                
                <div class="flex-shrink-0 flex space-x-2">
                  <?php if($t['is_active']): ?>
                    <a href="edit_therapist.php?id=<?= $t['id'] ?>" 
                       class="p-2 text-spaGold hover:bg-spaGold hover:text-white rounded-lg transition" title="Edit">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                      </svg>
                    </a>
                    <a href="?delete=<?= $t['id'] ?>" 
                       onclick="return confirm('Deactivate this therapist?')"
                       class="p-2 text-red-500 hover:bg-red-500 hover:text-white rounded-lg transition" title="Deactivate">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                      </svg>
                    </a>
                  <?php else: ?>
                    <a href="?restore=<?= $t['id'] ?>" 
                       class="p-2 text-green-500 hover:bg-green-500 hover:text-white rounded-lg transition" title="Restore">
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                      </svg>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endwhile; ?>
          <?php else: ?>
            <div class="text-center py-8 text-gray-500">
              <svg class="w-12 h-12 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
              </svg>
              <p>No therapists added yet</p>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
    </div>
  </div>
</main>

<script>
function previewImage(input) {
  const placeholder = document.getElementById('uploadPlaceholder');
  const preview = document.getElementById('imagePreview');
  const previewImg = document.getElementById('previewImg');
  const imageName = document.getElementById('imageName');
  
  if (input.files && input.files[0]) {
    const file = input.files[0];
    
    // Validate file size (5MB)
    if (file.size > 5 * 1024 * 1024) {
      alert('File size must be less than 5MB');
      input.value = '';
      return;
    }
    
    const reader = new FileReader();
    reader.onload = function(e) {
      previewImg.src = e.target.result;
      imageName.textContent = file.name;
      placeholder.classList.add('hidden');
      preview.classList.remove('hidden');
    }
    reader.readAsDataURL(file);
  }
}
</script>

<?php render_footer(); ?>
</body>
</html>
<?php $conn->close(); ?>