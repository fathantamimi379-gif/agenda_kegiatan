<?php
session_start();
include 'supabase_config.php';

// =============================================================
// 1. Pengecekan Izin Akses Admin
// =============================================================
if (!isset($_SESSION['logged_in']) || ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'admin')) {
    header('Location: login.php');
    exit;
}

// =============================================================
// 2. Logika Penghapusan
// =============================================================
if (isset($_GET['id'])) {
    $agenda_id = (int)$_GET['id'];
    
    // Endpoint DELETE
    $API_DELETE_ENDPOINT = $SUPABASE_URL . "/rest/v1/agenda_bws?id=eq.{$agenda_id}"; 

    // Gunakan SERVICE KEY yang BARU DAN VALID
    $result = executeSupabaseRequest($API_DELETE_ENDPOINT, 'DELETE', null, 'SERVICE'); 

    // Pengecekan Hasil API
    if ($result['code'] === 204 || $result['code'] === 200) { 
        $_SESSION['success_message'] = "Agenda berhasil dihapus.";
    } else {
        $_SESSION['success_message'] = "Gagal menghapus agenda. (Error API: {$result['code']})";
    }
} else {
    $_SESSION['success_message'] = "ID agenda tidak ditemukan.";
}

// Redirect kembali ke halaman utama
header('Location: index.php');
exit;