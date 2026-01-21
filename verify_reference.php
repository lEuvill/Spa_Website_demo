<?php
// VERIFICATION SCRIPT - Save as verify_reference.php in your Spa folder and run it

echo "<h1>Reference.php Verification</h1>";
echo "<style>body{font-family:Arial;padding:20px;} .ok{color:green;font-weight:bold;} .error{color:red;font-weight:bold;}</style>";

$file = 'reference.php';

if (!file_exists($file)) {
    echo "<p class='error'>❌ reference.php NOT FOUND!</p>";
    exit;
}

$content = file_get_contents($file);
$lines = file($file);

echo "<h2>File Stats:</h2>";
echo "<p>Total Lines: <strong>" . count($lines) . "</strong> (should be 189-191)</p>";
echo "<p>File Size: <strong>" . strlen($content) . "</strong> bytes</p>";

// Count function declarations
$renderNav_count = substr_count($content, 'function renderNavigation()');
$login_button_count = substr_count($content, 'function login_button()');
$login_modal_count = substr_count($content, 'function login_modal()');
$processLogin_count = substr_count($content, 'function processLogin(');
$logout_button_count = substr_count($content, 'function logout_button()');
$requireAdmin_count = substr_count($content, 'function requireAdmin()');

echo "<h2>Function Declaration Count:</h2>";
echo "<p>renderNavigation: <strong>" . $renderNav_count . "</strong> ";
echo ($renderNav_count == 1 ? "<span class='ok'>✓ CORRECT</span>" : "<span class='error'>✗ ERROR - Should be 1!</span>") . "</p>";

echo "<p>login_button: <strong>" . $login_button_count . "</strong> ";
echo ($login_button_count == 1 ? "<span class='ok'>✓ CORRECT</span>" : "<span class='error'>✗ ERROR - Should be 1!</span>") . "</p>";

echo "<p>login_modal: <strong>" . $login_modal_count . "</strong> ";
echo ($login_modal_count == 1 ? "<span class='ok'>✓ CORRECT</span>" : "<span class='error'>✗ ERROR - Should be 1!</span>") . "</p>";

echo "<p>processLogin: <strong>" . $processLogin_count . "</strong> ";
echo ($processLogin_count == 1 ? "<span class='ok'>✓ CORRECT</span>" : "<span class='error'>✗ ERROR - Should be 1!</span>") . "</p>";

echo "<p>logout_button: <strong>" . $logout_button_count . "</strong> ";
echo ($logout_button_count == 1 ? "<span class='ok'>✓ CORRECT</span>" : "<span class='error'>✗ ERROR - Should be 1!</span>") . "</p>";

echo "<p>requireAdmin: <strong>" . $requireAdmin_count . "</strong> ";
echo ($requireAdmin_count == 1 ? "<span class='ok'>✓ CORRECT</span>" : "<span class='error'>✗ ERROR - Should be 1!</span>") . "</p>";

// Overall status
$total_functions = $renderNav_count + $login_button_count + $login_modal_count + $processLogin_count + $logout_button_count + $requireAdmin_count;

echo "<h2>Overall Status:</h2>";
if ($total_functions == 6 && $renderNav_count == 1) {
    echo "<p class='ok'>✅ FILE IS CORRECT!</p>";
    echo "<p>Your reference.php is properly formatted with no duplicates.</p>";
} else {
    echo "<p class='error'>❌ FILE HAS ERRORS!</p>";
    echo "<p>You need to replace reference.php with the clean version.</p>";
    echo "<p><strong>Issue:</strong> Functions are declared multiple times (duplicates detected)</p>";
}

// Check for common issues
if (strpos($content, 'NAV TEST') !== false) {
    echo "<p class='error'>⚠️ WARNING: 'NAV TEST' debug text still present!</p>";
}

echo "<hr>";
echo "<h3>Next Steps:</h3>";
if ($total_functions != 6) {
    echo "<ol>";
    echo "<li><strong>DELETE</strong> your current reference.php file completely</li>";
    echo "<li><strong>DOWNLOAD</strong> the clean reference_CLEAN.php file I provided</li>";
    echo "<li><strong>RENAME</strong> reference_CLEAN.php to reference.php</li>";
    echo "<li><strong>RUN</strong> this verification script again</li>";
    echo "</ol>";
} else {
    echo "<p class='ok'>Your file is correct! You can delete this verification script.</p>";
}
?>