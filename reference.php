<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ============================
   Navigation Function
   ============================ */
if (!function_exists('renderNavigation')) {
    function renderNavigation() {
        $isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
        ?>
        <!-- Desktop Navigation -->
        <div class="hidden md:block">
            <div class="ml-10 flex items-baseline space-x-4">
                <?php if ($isAdmin): ?>
                    <a href="appointments.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Appointments</a>
                    <a href="add_therapists.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Manage Therapists</a>
                    <a href="products_dashboard.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Inventory</a>
                    <a href="walk_in_pos.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Walk-in POS</a>
                    <a href="loyalty_dashboard.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Loyalty</a>
                <?php endif; ?>
                
                <a href="index.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Home</a>
                <a href="services.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Services</a>
                <a href="products.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Products</a>
                
                <?php if (!$isAdmin): ?>
                    <!-- THERAPISTS link - PUBLIC ONLY -->
                    <a href="therapist.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Therapists</a>
                <?php endif; ?>
                
                <?php if ($isAdmin): ?>
                    <a href="sales.php" class="text-white hover:text-spaGold px-3 py-2 rounded-md text-sm font-medium">Sales</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Mobile Navigation Menu -->
        <div id="mobile-menu" class="hidden md:hidden">
            <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3 bg-spaGreen">
                <?php if ($isAdmin): ?>
                    <a href="appointments.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Appointments</a>
                    <a href="add_therapists.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Manage Therapists</a>
                    <a href="products_dashboard.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Inventory</a>
                    <a href="walk_in_pos.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Walk-in POS</a>
                    <a href="loyalty_dashboard.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Loyalty</a>
                <?php endif; ?>
                
                <a href="index.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Home</a>
                <a href="services.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Services</a>
                <a href="products.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Products</a>
                
                <?php if (!$isAdmin): ?>
                    <a href="therapist.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Therapists</a>
                <?php endif; ?>
                
                <?php if ($isAdmin): ?>
                    <a href="sales.php" class="text-white hover:text-spaGold block px-3 py-2 rounded-md text-base font-medium">Sales</a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}

/* ============================
   Login Button
   ============================ */
if (!function_exists('login_button')) {
    function login_button() {
        if (!isset($_SESSION['username'])) {
            ?>
            <div class="fixed top-2 right-2 z-[9999]">
                <button onclick="document.getElementById('loginModal').classList.remove('hidden')" 
                        class="flex items-center justify-center w-12 h-12 rounded-full bg-spaGold text-white hover:bg-white hover:text-spaGold border-2 border-spaGold transition duration-300 shadow-lg">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </button>
            </div>
            <?php
        }
    }
}

/* ============================
   Login Modal
   ============================ */
if (!function_exists('login_modal')) {
    function login_modal() {
        ?>
        <!-- Login Modal -->
        <div id="loginModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-[9999]">
            <div class="bg-white rounded-lg p-8 max-w-md w-full">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Login</h2>
                    <button onclick="document.getElementById('loginModal').classList.add('hidden')" 
                            class="text-gray-500 hover:text-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
                
                <form method="POST" action="">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Username</label>
                        <input type="text" name="username" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-spaGold">
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                        <input type="password" name="password" required 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-spaGold">
                    </div>
                    
                    <button type="submit" name="login" 
                            class="w-full bg-spaGold text-white py-2 rounded-md font-medium hover:bg-opacity-90 transition duration-300">
                        Login
                    </button>
                </form>
            </div>
        </div>
        <?php
    }
}

/* ============================
   Process Login
   ============================ */
if (!function_exists('processLogin')) {
    function processLogin($conn) {
        if (isset($_POST['login'])) {
            $username = mysqli_real_escape_string($conn, $_POST['username']);
            $password = $_POST['password'];
            
            $query = "SELECT role_id, username, password_hash, role_name 
                      FROM roles 
                      WHERE username = '$username' 
                      LIMIT 1";
            
            $result = mysqli_query($conn, $query);
            
            if ($result && mysqli_num_rows($result) > 0) {
                $user = mysqli_fetch_assoc($result);
                
                if ($password === $user['password_hash']) {
                    $_SESSION['role_id'] = $user['role_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role_name'];
                    
                    session_write_close();
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                } else {
                    echo "<div style='position: fixed; top: 0; left: 0; right: 0; bottom: 0; display: flex; align-items: center; justify-content: center; z-index: 99999; background: rgba(0,0,0,0.5);'>
                            <div class='bg-white p-6 rounded-lg shadow-lg text-center'>
                                <p class='text-red-600 font-semibold mb-4'>Invalid password!</p>
                                <button onclick='this.parentElement.parentElement.remove()' class='bg-spaGold text-white px-4 py-2 rounded hover:bg-opacity-90'>OK</button>
                            </div>
                          </div>";
                }
            } else {
                echo "<div style='position: fixed; top: 0; left: 0; right: 0; bottom: 0; display: flex; align-items: center; justify-content: center; z-index: 99999; background: rgba(0,0,0,0.5);'>
                        <div class='bg-white p-6 rounded-lg shadow-lg text-center'>
                            <p class='text-red-600 font-semibold mb-4'>User not found!</p>
                            <button onclick='this.parentElement.parentElement.remove()' class='bg-spaGold text-white px-4 py-2 rounded hover:bg-opacity-90'>OK</button>
                        </div>
                      </div>";
            }
        }
    }
}

/* ============================
   Logout Button
   ============================ */
if (!function_exists('logout_button')) {
    function logout_button() {
        if (isset($_SESSION['username'])) {
            ?>
            <div class="fixed top-3 right-3 z-[9999]">
                <div class="bg-white rounded-full shadow-lg px-4 py-2 flex items-center space-x-3 border-2 border-spaGold">
                    <span class="text-spaGreen font-medium text-sm">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="?logout=1">
                        <button class="bg-red-500 text-white px-3 py-1 rounded-full hover:bg-red-600 transition text-sm">
                            Logout
                        </button>
                    </a>
                </div>
            </div>
            <?php
        }
    }
}

/* ============================
   Require Admin
   ============================ */
if (!function_exists('requireAdmin')) {
    function requireAdmin() {
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            header("Location: index.php");
            exit();
        }
    }
}

/* ============================
   Handle Logout
   ============================ */
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
