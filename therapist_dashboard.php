<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Only admin can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// DB connection
$conn = new mysqli("localhost", "root", "", "pos_system");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

include 'reference.php'; // navigation, footer, etc.

// Handle Add / Edit / Delete if you want later
// For now we just display
$therapists_result = $conn->query("
    SELECT id, name, email, phone, is_active
    FROM therapists
    ORDER BY name ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Therapists â€” Pamper & Relax</title>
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

<header class="bg-spaGreen text-white fixed w-full z-50 border-b border-white/10">
  <nav>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex items-center justify-between h-16">
        <a href="index.php" class="flex items-center space-x-2">
          <img src="assets/logo/Pamper Website Logo250x100.png" class="h-10 w-auto"/>
        </a>
        <?php renderNavigation(); ?>
      </div>
    </div>
  </nav>
</header>

<main class="pt-24 pb-16 min-h-screen">
  <div class="max-w-7xl mx-auto px-6 lg:px-12">
    <div class="text-center mb-8">
      <p class="text-spaGold uppercase tracking-widest text-sm font-medium mb-3">Admin Panel</p>
      <h1 class="font-heading text-4xl md:text-5xl text-spaGreen mb-4">Therapists</h1>
      <p class="text-gray-600 max-w-2xl mx-auto">Manage all therapists</p>
    </div>

    <div class="flex justify-end mb-6">
      <a href="add_therapist.php" 
         class="bg-spaGold text-white px-4 py-2 rounded hover:bg-spaGreen transition">+ Add Therapist</a>
    </div>

    <div class="bg-white shadow-lg rounded-xl border border-spaAccent/30 overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-spaIvory/50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Phone</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Active</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <?php while($therapist = $therapists_result->fetch_assoc()): ?>
          <tr>
            <td class="px-6 py-4 whitespace-nowrap"><?php echo $therapist['id']; ?></td>
            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($therapist['name']); ?></td>
            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($therapist['email']); ?></td>
            <td class="px-6 py-4 whitespace-nowrap"><?php echo htmlspecialchars($therapist['phone']); ?></td>
            <td class="px-6 py-4 whitespace-nowrap">
              <?php echo $therapist['is_active'] ? 'Yes' : 'No'; ?>
            </td>
            <td class="px-6 py-4 whitespace-nowrap space-x-2">
              <a href="edit_therapist.php?id=<?php echo $therapist['id']; ?>" 
                 class="text-blue-600 hover:text-blue-800">Edit</a>
              <a href="delete_therapist.php?id=<?php echo $therapist['id']; ?>" 
                 class="text-red-600 hover:text-red-800"
                 onclick="return confirm('Are you sure?');">Delete</a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

  </div>
</main>

</body>
</html>

<?php $conn->close(); ?>