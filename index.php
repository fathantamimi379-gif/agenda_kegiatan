<?php
session_start();
include 'supabase_config.php'; // Pastikan nama file ini benar

// =================================================================
// 0. FUNGSI HELPER
// =================================================================

// Fungsi untuk memformat tanggal Supabase (2025-12-12T00:00:00)
function formatSupabaseDate($timestamp) {
    if (empty($timestamp)) return '-';
    try {
        // Hapus 'T00:00:00' atau bagian waktu lainnya dan konversi
        $date_part = strtok($timestamp, 'T');
        $date = new DateTime($date_part);
        return $date->format('d/m/Y'); // Format Tanggal: 01/12/2025
    } catch (Exception $e) {
        return $timestamp; // Kembalikan nilai asli jika gagal
    }
}

// Cek apakah ada pesan sukses dari halaman lain (misalnya setelah Tambah/Edit/Hapus)
$success_message = $_SESSION['success_message'] ?? '';
unset($_SESSION['success_message']);

// Cek status login
$logged_in = $_SESSION['logged_in'] ?? false;
$user_role = $_SESSION['role'] ?? 'public'; // Default role publik

// =================================================================
// 1. PENGAMBILAN DATA AGENDA (QUERY GET)
// =================================================================

// PASTIKAN NAMA TABEL ADALAH 'agenda_bws'
// Query mengambil semua kolom (*), ID, dan diurutkan berdasarkan agenda_tanggal secara menurun
$API_GET_ENDPOINT = $SUPABASE_URL . "/rest/v1/agenda_bws?select=*,id&order=agenda_tanggal.desc"; 

// Gunakan SERVICE KEY untuk memastikan izin baca (Ini mengatasi masalah Read/Tampil data)
$agenda_result = executeSupabaseRequest($API_GET_ENDPOINT, 'GET', null, 'SERVICE');

$agenda_data = [];
$api_error = '';

if ($agenda_result['code'] === 200) {
    // Pastikan variabel $agenda_data mengambil respons array penuh.
    $agenda_data = $agenda_result['response'] ?? [];
} else {
    $api_error = "Gagal mengambil data agenda (Kode: {$agenda_result['code']}).";
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Program Agenda Kegiatan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Program Agenda Kegiatan</h1>
        <h2>PPK Perencanaan dan Program BWS Kalimantan I Pontianak</h2>

        <div class="header-controls">
            <?php if ($logged_in && ($user_role === 'Admin' || $user_role === 'admin')): ?>
                <a href="tambah_agenda.php" class="btn-aksi add">+ Tambah Agenda Baru</a>
                <span class="welcome-message">Selamat datang, **<?= htmlspecialchars($_SESSION['username'] ?? 'Admin_ppk') ?>** (<?= htmlspecialchars($user_role) ?>) | <a href="logout.php">Logout</a></span>
            <?php else: ?>
                <span class="welcome-message"><a href="login.php">Login Admin</a></span>
            <?php endif; ?>
        </div>
        
        <hr class="header-line">

        <?php 
        // Tampilkan pesan sukses dari operasi sebelumnya
        if ($success_message) {
            echo "<p class='message success-message'>{$success_message}</p>";
        } 
        
        // Tampilkan error API jika ada
        if ($api_error) {
            echo "<p class='message error-message'>{$api_error}</p>";
        }
        ?>

        <table class="data-table">
            <thead>
                <tr>
                    <th>NO.</th>
                    <th>TANGGAL</th>
                    <th>AGENDA RAPAT / KEGIATAN</th>
                    <th>TEMPAT</th>
                    <th>PENYELENGGARA</th>
                    <th>FILE UNDANGAN</th>
                    <th>DISPOSISI / CATATAN</th>
                    <?php if ($logged_in && ($user_role === 'Admin' || $user_role === 'admin')): ?>
                        <th>AKSI</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($agenda_data)): ?>
                    <?php $no = 1; ?>
                    <?php foreach ($agenda_data as $agenda): 
                        // Asumsi tanggal menggunakan kolom 'agenda_tanggal' atau 'created_at' jika tanggal tidak ada
                        $display_date = formatSupabaseDate($agenda['agenda_tanggal'] ?? $agenda['created_at'] ?? '');
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= $display_date ?></td>
                        <td><?= htmlspecialchars($agenda['agenda_rapat'] ?? '') ?></td>
                        <td><?= htmlspecialchars($agenda['tempat'] ?? '') ?></td>
                        <td><?= htmlspecialchars($agenda['penyelenggara'] ?? '') ?></td>
                        
                        <td>
                            <?php 
                            $link = $agenda['file_undangan'] ?? '';
                            if (!empty($link)): 
                                // Cek apakah itu adalah URL lengkap
                                if (filter_var($link, FILTER_VALIDATE_URL)): ?>
                                    <a href="<?= htmlspecialchars($link) ?>" target="_blank">Lihat Undangan</a>
                                <?php else: 
                                    // Jika hanya nama file atau teks
                                    echo htmlspecialchars($link);
                                endif; 
                            else: 
                                echo '-';
                            endif;
                            ?>
                        </td>
                        
                        <td><?= htmlspecialchars($agenda['disposisi'] ?? '') ?></td>
                        
                        <?php 
                        // Blok ini menampilkan tombol Edit/Hapus
                        if ($logged_in && ($user_role === 'Admin' || $user_role === 'admin')): ?>
                            <td>
                                <a href="edit_agenda.php?id=<?= $agenda['id'] ?>" class="btn-aksi edit">Edit</a>
                                <a href="#" onclick="confirmDelete(<?= $agenda['id'] ?>)" class="btn-aksi delete">Hapus</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <?php 
                        $colspan_count = 7; // Kolom data dasar
                        if ($logged_in && ($user_role === 'Admin' || $user_role === 'admin')) {
                            $colspan_count = 8; // Tambah 1 untuk kolom AKSI
                        }
                        ?>
                        <td colspan="<?= $colspan_count ?>" style="text-align:center;">Tidak ada data agenda yang tersedia.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function confirmDelete(id) {
            if (confirm("Apakah Anda yakin ingin menghapus agenda dengan ID " + id + "?")) {
                // REDIRECT KE delete_agenda.php DENGAN ID YANG BENAR
                window.location.href = "delete_agenda.php?id=" + id;
            }
        }
    </script>
</body>
</html>