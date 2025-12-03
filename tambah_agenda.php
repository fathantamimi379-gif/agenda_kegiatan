<?php
session_start();
// Pastikan nama file config Anda benar (supabase_config.php)
include 'supabase_config.php';

// Pastikan hanya Admin yang bisa mengakses halaman ini
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

$error = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // =============================================================
    // 1. PENGAMBILAN DATA FORM (MENGHILANGKAN UNDEFINED VARIABLE WARNING)
    // =============================================================
    
    // Pastikan semua variabel dari form diambil di sini.
    // Sesuaikan nama di sini dengan 'name' di elemen input form HTML Anda.
    $tanggal = $_POST['tanggal'] ?? ''; // Asumsi input tanggal bernama 'tanggal'
    $agenda_rapat = $_POST['agenda_rapat'] ?? ''; 
    $tempat = $_POST['tempat'] ?? ''; 
    $penyelenggara = $_POST['penyelenggara'] ?? '';
    $file_undangan = $_POST['file_undangan'] ?? '';
    $disposisi = $_POST['disposisi'] ?? ''; 
    
    
    // --- Lakukan Validasi Data ---
    if (empty($tanggal) || empty($agenda_rapat)) {
        $error = "Tanggal dan Agenda Rapat wajib diisi.";
    }

    if (empty($error)) {
        // =============================================================
        // 2. BUAT PAYLOAD JSON (SESUAI DENGAN NAMA KOLOM ASLI DI DB)
        // =============================================================
        // Nama kunci harus sesuai PERSIS dengan kolom di tabel agenda_bws
        $data = json_encode([
            'agenda_tanggal' => $tanggal,      // Harus menjadi nama kolom tanggal yang sudah ditambahkan
            'agenda_rapat' => $agenda_rapat,
            'tempat' => $tempat,
            'penyelenggara' => $penyelenggara,
            'file_undangan' => $file_undangan,
            'disposisi' => $disposisi 
        ]);
        
        // --- KIRIM DATA KE SUPABASE ---
        // Pastikan nama tabel di endpoint adalah 'agenda_bws'
        $API_POST_ENDPOINT = $SUPABASE_URL . "/rest/v1/agenda_bws"; 
        $result = executeSupabaseRequest($API_POST_ENDPOINT, 'POST', $data, 'SERVICE'); 

        if ($result['code'] === 201) {
            // Jika berhasil disimpan, alihkan kembali ke index.php
            $_SESSION['success_message'] = "Agenda baru berhasil ditambahkan.";
            header('Location: index.php');
            exit;
        } else {
            // Tampilkan error jika penyimpanan gagal (error 400, 500, dll.)
            $error_message = "Gagal menambahkan agenda (Kode: {$result['code']}).";
            // Tampilkan detail error dari Supabase untuk debugging
            if (isset($result['response'])) {
                $error_message .= " Detail: " . htmlspecialchars(print_r($result['response'], true));
            }
            $error = $error_message;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Tambah Agenda Baru</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container" style="max-width: 600px; margin-top: 50px;">
        <h1>Tambah Agenda Kegiatan Baru</h1>
        <hr class="header-line">
        
        <?php if ($error) echo "<p style='color:red;'>{$error}</p>"; ?>
        
        <form method="POST">
            <label for="tanggal">Tanggal (Wajib):</label>
            <input type="date" id="tanggal" name="tanggal" required value="<?= htmlspecialchars($tanggal ?? ''); ?>"><br>
            
            <label for="agenda_rapat">Agenda Rapat / Kegiatan (Wajib):</label>
            <input type="text" id="agenda_rapat" name="agenda_rapat" required value="<?= htmlspecialchars($agenda_rapat ?? ''); ?>"><br>
            
            <label for="tempat">Tempat:</label>
            <input type="text" id="tempat" name="tempat" value="<?= htmlspecialchars($tempat ?? ''); ?>"><br>
            
            <label for="penyelenggara">Penyelenggara:</label>
            <input type="text" id="penyelenggara" name="penyelenggara" value="<?= htmlspecialchars($penyelenggara ?? ''); ?>"><br>
            
            <label for="file_undangan">File Undangan:</label>
            <input type="text" id="file_undangan" name="file_undangan" value="<?= htmlspecialchars($file_undangan ?? ''); ?>"><br>
            
            <label for="disposisi">Disposisi / Catatan:</label>
            <textarea id="disposisi" name="disposisi"><?= htmlspecialchars($disposisi ?? ''); ?></textarea><br>
            
            <button type="submit">Simpan Agenda</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;"><a href="index.php">Kembali ke Daftar Agenda</a></p>
    </div>
</body>
</html>