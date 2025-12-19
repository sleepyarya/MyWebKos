<?php
// File: generate_hash.php
$password_admin_mentah = "Xxx191919"; // Ganti dengan password yang Anda inginkan
$password_hash = password_hash($password_admin_mentah, PASSWORD_DEFAULT);

echo "Hash yang perlu disalin ke DB: <strong>" . htmlspecialchars($password_hash) . "</strong>";
?>