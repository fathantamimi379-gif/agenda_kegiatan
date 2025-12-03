<?php
session_start();
include 'supabase_config.php';

// Pastikan hanya Admin yang bisa mengakses halaman ini
if (!isset($_SESSION['logged_in']) || $_SESSION['role'] !== 'Admin') {
    header('Location: login.php');
    exit;
}

$error = '';
$success_message = '';
$agenda_data = [];
$agenda_id = (int)$_GET['id'] ?? 0;

if ($agenda_id === 0) {
    header('Location: index.php');
    exit;
}

// =================================================================
// 1. LOGIKA UPDATE (JIKA FORM DISUBMIT)
// =================================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data POST yang diperbarui
    $tanggal = $_POST['tanggal'] ?? ''; 
    $agenda_rapat = $_POST['agenda_rapat'] ?? ''; 
    $tempat = $_POST['tempat'] ?? ''; 
    $penyelenggara = $_POST['penyelenggara'] ?? '';
    $file_undangan = $_POST['file_undangan'] ?? '';
    $disposisi = $_POST['disposisi'] ?? ''; 

    if (empty($tanggal) || empty($agenda_rapat)) {
        $error = "Tanggal dan Agenda Rapat wajib diisi.";
    }

    if (empty($error)) {
        // Buat payload JSON
        $data = json_encode([
            'agenda_tanggal' => $tanggal,      // NAMA KOLOM
            'agenda_rapat' => $agenda_rapat,   // NAMA KOLOM
            'tempat' => $tempat,
            'penyelenggara' => $penyelenggara,
            'file_undangan' => $file_undangan,
            'disposisi' => $disposisi 
        ]);
        
        // KOREKSI: Endpoint PATCH/UPDATE dengan filter ID
        $API_PATCH_ENDPOINT = $SUPABASE_URL . "/rest/v1/agenda_bws?id=eq.{$agenda_id}"; 
        $result = executeSupabaseRequest($API_PATCH_ENDPOINT, 'PATCH', $data, 'SERVICE'); 

        if ($result['code'] === 200 || $result['code'] === 204) {
            $_SESSION['success_message'] = "Agenda berhasil diperbarui.";
            header('Location: index.php');
            exit;
        } else {
            $error = "Gagal memperbarui agenda (Kode: {$result['code']}).";
        }
    }
}

// =================================================================
// 2. LOGIKA TAMPILKAN DATA (QUERY GET SAAT HALAMAN DIBUKA)
// =================================================================
if ($_SERVER['REQUEST_METHOD'] == 'GET' || !empty($error)) {
    
    // KOREKSI: Endpoint GET dengan filter ID dan nama tabel 'agenda_bws'
    $API_GET_ENDPOINT = $SUPABASE_URL . "/rest/v1/agenda_bws?select=*&id=eq.{$agenda_id}"; 
    $result = executeSupabaseRequest($API_GET_ENDPOINT, 'GET', null, 'SERVICE'); 

    if ($result['code'] === 200 && !empty($result['response'])) {
        $agenda_data = $result['response'][0];
        
        // Isi variabel dari data DB (jika belum ada error dari POST)
        if ($_SERVER['REQUEST_METHOD'] == 'GET') {
            $tanggal = $agenda_data['agenda_tanggal'] ?? '';
            $agenda_rapat = $agenda_data['agenda_rapat'] ?? '';
            $tempat = $agenda_data['tempat'] ?? '';
            $penyelenggara = $agenda_data['penyelenggara'] ?? '';
            $file_undangan = $agenda_data['file_undangan'] ?? '';
            $disposisi = $agenda_data['disposisi'] ?? '';
        }

    } else {
        $error = "Agenda tidak ditemukan atau gagal mengambil data (Kode: {$result['code']}).";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Edit Agenda</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container" style="max-width: 600px; margin-top: 50px;">
        <h1>Edit Agenda Kegiatan</h1>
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
            
            <label for="file_undangan">File Undangan (Nama File/Link):</label>
            <input type="text" id="file_undangan" name="file_undangan" value="<?= htmlspecialchars($file_undangan ?? ''); ?>"><br>
            
            <label for="disposisi">Disposisi / Catatan:</label>
            <textarea id="disposisi" name="disposisi"><?= htmlspecialchars($disposisi ?? ''); ?></textarea><br>
            
            <button type="submit">Simpan Perubahan</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;"><a href="index.php">Batal dan Kembali</a></p>
    </div>
</body>
</html>