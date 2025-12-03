<?php
// ====================================================================
// !!! KREDENSIAL SUPABASE !!!
// ====================================================================

// 1. URL API: Harus dimulai dengan https:// dan tanpa '/' di akhir.
$SUPABASE_URL = 'https://yonjibpngkrairelvljk.supabase.co'; 

// 2. Kunci Service Role (SECRET KEY):
// Coba ambil dari Environment Variable (AMAN di hosting). 
// Jika gagal (di lokal/Laragon), gunakan nilai yang Anda tentukan di bawah.
$SUPABASE_SERVICE_KEY = getenv('SUPABASE_SERVICE_KEY') ?: 'sb_secret_5bep872ZRcRFYJkP4YX0Jw_TU687gBe'; 

// 3. Kunci Anon (PUBLISHABLE KEY):
// Kunci ini tidak perlu terlalu disembunyikan karena sifatnya publik.
$SUPABASE_ANON_KEY = 'sb_publishable_witWSeWA-q_7CgWVj6xrYg_EgJ-vHvp'; 

/**
 * Fungsi serbaguna untuk melakukan request ke API Supabase.
 * @param string $url URL lengkap ke endpoint Supabase.
 * @param string $method Metode HTTP (GET, POST, PATCH, DELETE).
 * @param array|null $data Data yang akan dikirim (untuk POST/PATCH), idealnya berupa Array.
 * @param string $key Kunci yang akan digunakan ('ANON' atau 'SERVICE').
 * @return array Hasil respons dari Supabase (termasuk status code).
 */
function executeSupabaseRequest($url, $method = 'GET', $data = null, $key = 'ANON') {
    global $SUPABASE_SERVICE_KEY, $SUPABASE_ANON_KEY;
    
    // Tentukan kunci yang digunakan
    $api_key = ($key === 'SERVICE') ? $SUPABASE_SERVICE_KEY : $SUPABASE_ANON_KEY;

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    
    if ($data !== null) {
        // KOREKSI ROBUSTNESS: Pastikan data di-encode ke JSON jika berupa array
        $json_data = is_array($data) ? json_encode($data) : $data;
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    }
    
    $headers = array(
        "apikey: $api_key",
        "Authorization: Bearer $api_key",
        "Content-Type: application/json"
    );

    // Header untuk POST/PATCH/DELETE agar Supabase mengembalikan data yang diubah
    if ($method !== 'GET') {
        $headers[] = "Prefer: return=representation";
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    // Jika ada error cURL (koneksi)
    if ($curl_error) {
        return ['response' => "cURL Error: {$curl_error}", 'code' => 500];
    }
    
    // KOREKSI ROBUSTNESS: Decode JSON. Jika gagal (misal, response 204 No Content), 
    // kembalikan response mentah untuk menghindari error.
    $decoded_response = json_decode($response, true);

    // KOREKSI: Tambahkan pengecekan apakah decoding berhasil atau mengembalikan respons mentah
    return ['response' => $decoded_response ?: $response, 'code' => $http_code];
}
?>