<?php
session_start();
include 'supabase_config.php'; // PASTIKAN NAMA FILE SUDAH BENAR ('supabase_config.php')

// ====================================================================
// 1. UJI KONEKSI API SUPABASE (Debugging Kunci/URL)
// ====================================================================

$API_TEST_URL = $SUPABASE_URL . "/rest/v1/agenda?select=*"; 
$test_result_api = executeSupabaseRequest($API_TEST_URL, 'GET', null, 'ANON');

if ($test_result_api['code'] !== 200) {
    echo "<h1>❌ FATAL API ERROR:</h1>";
    echo "<p>Kode Status: " . $test_result_api['code'] . "</p>";
    echo "<p>Pesan Error: " . htmlspecialchars(print_r($test_result_api['response'], true)) . "</p>";
    echo "<p>Silakan periksa URL dan Kunci API (Anon Key/Service Key) Anda di file supabase_config.php.</p>";
    die(); 
}

// ====================================================================
// 2. LOGIKA AUTENTIKASI
// ====================================================================

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_input = $_POST['username'] ?? '';
    $password_input = $_POST['password'] ?? '';

    // Ambil data pengguna dari tabel users
    // KOREKSI UTAMA: Mengganti '/users' menjadi '/user' (Tabel Tunggal)
    $API_GET_USER = $SUPABASE_URL . "/rest/v1/users?select=password,role&username=eq." . urlencode($username_input);
    
    // Gunakan SERVICE KEY untuk SELECT data Admin untuk menghindari permission issue
    $user_result = executeSupabaseRequest($API_GET_USER, 'GET', null, 'SERVICE'); 

    $user_data = $user_result['response'][0] ?? null;

    if ($user_data) {
        $hashed_password = $user_data['password'];
        $user_role = $user_data['role']; 
        
        // --- LOGIKA VERIFIKASI PASSWORD ---
        // Jika Anda menggunakan hash (direkomendasikan):
        $password_ok = password_verify($password_input, $hashed_password);

        // Jika Anda menggunakan teks biasa ('fathan') di DB (Solusi sementara):
        // $password_ok = ($password_input === $hashed_password); 

        if ($password_ok) { 
            // Login Berhasil
            $_SESSION['logged_in'] = true;
            $_SESSION['username'] = $username_input;
            $_SESSION['role'] = $user_role; 
            
            $_SESSION['message'] = "Selamat datang, {$username_input}.";
            header('Location: index.php');
            exit;
        } else {
            $error = "Username atau Password salah.";
        }
    } else {
        $error = "Username atau Password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Login Sistem Agenda</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container" style="max-width: 400px; margin-top: 100px;">
        <h1>Login Sistem Agenda <br> BWS</h1>
        <hr class="header-line">
        
        <?php if ($error) echo "<p style='color:red; text-align:center;'>{$error}</p>"; ?>
        
        <form method="POST">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required><br>
            
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required><br>
            
            <button type="submit">Login</button>
        </form>
        <p style="text-align: center; margin-top: 20px;"><a href="index.php">Kembali ke Agenda</a></p>
    </div>
</body>
</html>