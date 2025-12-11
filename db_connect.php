<?php
/**
 * db_connect.php
 * File ini berfungsi untuk mengatur koneksi database
 * dan menyediakan fungsi utilitas terkait antrian.
 */

// --- 1. KONFIGURASI DATABASE ---

// HOST dan PORT dipisah karena port yang digunakan (3307) BUKAN PORT DEFAULT (3306)
define('DB_HOST', '127.0.0.1'); 
define('DB_PORT', 3307); 

// Kredensial Database (HARUS diganti sesuai setting lokal Anda)
define('DB_USERNAME', 'root');
define('DB_PASSWORD', 'password_anda'); 
define('DB_NAME', 'barbershop_queue'); 

// --- 2. MEMBUAT KONEKSI ---

// Mencoba koneksi ke database menggunakan objek mysqli
// Urutan parameter: Host, User, Pass, DB Name, Port
$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

// Cek koneksi
if ($conn->connect_error) {
    // Hentikan eksekusi jika koneksi gagal
    die("Koneksi Gagal: " . $conn->connect_error);
}

// --- 3. FUNGSI UTILITAS ---

/**
 * Fungsi untuk mendapatkan nomor antrian berikutnya secara berurutan.
 * Berdasarkan ID terbesar untuk memastikan urutan yang benar.
 * @param mysqli $conn Objek koneksi database
 * @return string Nomor antrian baru (contoh: A-101)
 */
function getNextQueueNumber($conn) {
    // Gunakan transaksi untuk menghindari dua orang mendapatkan nomor yang sama (walaupun sederhana, ini baik untuk praktek)
    // $conn->begin_transaction(); 

    // Ambil nomor antrian terbesar saat ini
    $sql = "SELECT nomor_antrian FROM Antrian ORDER BY antrian_id DESC LIMIT 1";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNumber = $row['nomor_antrian']; // Contoh: A-15 atau A-105
        
        // Memecah string (A-XX)
        $parts = explode('-', $lastNumber);
        
        // Mengubah angka menjadi integer dan menambah 1
        $newNum = intval($parts[1]) + 1; 
        
        // Kembalikan nomor antrian format baru
        // $conn->commit();
        return "A-" . $newNum;
    } else {
        // Jika tabel kosong, mulai dari A-101
        // $conn->commit();
        return "A-101"; 
    }
    // Jika terjadi error, gunakan $conn->rollback();
}

// Catatan: Pastikan Anda mengganti 'password_anda' dengan password MySQL Anda yang sebenarnya!

?>