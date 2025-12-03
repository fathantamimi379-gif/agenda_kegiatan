<?php
// Ganti 'password_rahasia_anda' dengan password yang Anda inginkan
$password_admin_asli = 'fathan'; 
$hashed_password = password_hash($password_admin_asli, PASSWORD_DEFAULT);

echo "Password Asli: " . $password_admin_asli . "<br>";
echo "Hashed Password (yang akan dimasukkan ke DB): <strong>" . $hashed_password . "</strong>";
?>