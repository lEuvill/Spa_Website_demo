<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$id) {
    header("Location: add_therapist.php");
    exit();
}

$success = '';
$error = '';

// Get therapist data
$stmt = $conn->prepare("SELECT * FROM therapists WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$therapist = $stmt->get_result()->fetch_assoc();

if (!$therapist) {
    header("Location: add_therapist.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $specialty = trim($_POST['specialty']);
    $phone = trim($_POST['phone']);
    $image = $therapist['image'];

    if (empty($name)) {
        $error = "Therapist name is required.";
    } else {
        // Handle new image upload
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
                    // Delete old image
                    if ($therapist['image'] && file_exists($therapist['image'])) {
                        unlink($therapist['image']);
                    }
                    $image = $destination;
                }
            } else {
                $error = "Invalid image format.";
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE therapists SET name = ?, specialty = ?, phone = ?, image = ? WHERE id = ?");
            $stmt->bind_param("ssssi", $name, $specialty, $phone, $image, $id);
            
            if ($stmt->execute()) {
                $success = "Therapist updated successfully!";
                // Refresh data
                $stmt = $conn->prepare("SELECT * FROM therapists WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $therapist = $stmt->get_result()->fetch_assoc();
            } else {
                $error = "Failed to update therapist.";
            }
        }
    }
}

include 'reference.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Edit Therapist – Pamper & Relax</title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { spaGreen: '#0e3f37', spaGold: '#d4b26a', spaIvory: '#f8f5ef', spaAccent: '#e2d4c3' },
          fontFamily: { heading: ['"Playfair Display"', 'serif'], body: ['Inter', 'sans-serif'] }
        }
      }
    }
  </script>
</head>
<body class="font-body text-gray-800 bg-spaIvory">
<?php logout_button(); ?>

<header class="bg-spaGreen text-white fixed w-full z-50">
  <nav class="max-w-7xl mx-auto px-4 py-4">
    <div class="flex items-center justify-between">
      <a href="index.php"><img src="assets/logo/Pamper Website Logo250x100.png" class="h-10" alt="Logo"></a>
      <?php renderNavigation(); ?>
      <a href="add_therapist.php" class="bg-spaGold px-4 py-2 rounded-lg hover:bg-opacity-90">← Back</a>
    </div>
  </nav>
</header>

<main class="pt-24 pb-12 px-6">
  <div class="max-w-xl mx-auto">
    <div class="bg-white rounded-xl shadow-lg p-6">
      <h1 class="font-heading text-2xl text-spaGreen mb-6">Edit Therapist</h1>
      
      <?php if ($success): ?>
      <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6"><?= $success ?></div>
      <?php endif; ?>
      
      <?php if ($error): ?>
      <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6"><?= $error ?></div>
      <?php endif; ?>
      
      <form method="POST" enctype="multipart/form-data" class="space-y-4">
        <div>
          <label class="block text-sm font-medium mb-1">Name *</label>
          <input type="text" name="name" required value="<?= htmlspecialchars($therapist['name']) ?>" 
                 class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:ring-2 focus:ring-spaGold">
        </div>
        
        <div>
          <label class="block text-sm font-medium mb-1">Specialty</label>
          <input type="text" name="specialty" value="<?= htmlspecialchars($therapist['specialty'] ?? '') ?>" 
                 class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:ring-2 focus:ring-spaGold">
        </div>
        
        <div>
          <label class="block text-sm font-medium mb-1">Phone</label>
          <input type="text" name="phone" value="<?= htmlspecialchars($therapist['phone'] ?? '') ?>" 
                 class="w-full border border-spaAccent rounded-lg px-4 py-2 focus:ring-2 focus:ring-spaGold">
        </div>
        
        <div>
          <label class="block text-sm font-medium mb-1">Photo</label>
          <?php if(!empty($therapist['image']) && file_exists($therapist['image'])): ?>
          <div class="mb-3">
            <img src="<?= $therapist['image'] ?>" alt="Current" class="w-32 h-32 object-cover rounded-lg">
            <p class="text-xs text-gray-500 mt-1">Current photo</p>
          </div>
          <?php endif; ?>
          <input type="file" name="image" accept="image/*" class="w-full border border-spaAccent rounded-lg px-4 py-2">
          <p class="text-xs text-gray-500 mt-1">Leave empty to keep current photo</p>
        </div>
        
        <div class="flex space-x-3 pt-4">
          <a href="add_therapist.php" class="flex-1 text-center border border-gray-300 py-3 rounded-lg hover:bg-gray-50">Cancel</a>
          <button type="submit" class="flex-1 bg-spaGreen text-white py-3 rounded-lg hover:bg-opacity-90">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</main>

<?php render_footer(); ?>
</body>
</html>
<?php $conn->close(); ?>