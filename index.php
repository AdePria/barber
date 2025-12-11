<?php
include 'db_connect.php';

$message = '';
$current_queue = 'N/A';
$wait_time = 'N/A';

// --- Tentukan Jam Operasional ---
// Ganti dengan jam operasional barbershop Anda yang sebenarnya!
$jam_buka = "10:00 WIB";
$jam_tutup = "22:00 WIB";
// --------------------------------

// --- BAGIAN 1: PROSES FORM BOOKING ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_booking'])) {
    // Pengamanan input
    $nama = $conn->real_escape_string($_POST['nama_pelanggan']);
    $no_hp = $conn->real_escape_string($_POST['nomor_hp']);
    $staf_id = intval($_POST['staf_id']);
    $layanan = $conn->real_escape_string($_POST['tipe_layanan']);

    // Generate Nomor Antrian Baru
    $nomor_antrian_baru = getNextQueueNumber($conn);
    $waktu_booking = date('Y-m-d H:i:s');

    // Masukkan data ke Tabel Antrian
    $sql_insert = "INSERT INTO Antrian (nomor_antrian, nama_pelanggan, nomor_hp, staf_id, waktu_booking, tipe_layanan, status_antrian)
                   VALUES ('$nomor_antrian_baru', '$nama', '$no_hp', $staf_id, '$waktu_booking', '$layanan', 'Menunggu')";

    if ($conn->query($sql_insert) === TRUE) {
        $message = "<div class='message success'>Reservasi Berhasil! Nomor Antrian Anda: <b>{$nomor_antrian_baru}</b>. Mohon tunggu notifikasi WA/SMS Anda.</div>";
    } else {
        $message = "<div class='message error'>Error: " . $sql_insert . "<br>" . $conn->error . "</div>";
    }
}

// --- BAGIAN 2: MENGAMBIL STATUS ANTRIAN LIVE ---
// Antrian yang sedang dipotong
$sql_current = "SELECT A.nomor_antrian, S.nama_staf 
                FROM Antrian A JOIN Staf S ON A.staf_id = S.staf_id 
                WHERE A.status_antrian = 'Sedang Potong' 
                ORDER BY A.waktu_booking ASC LIMIT 1";
$result_current = $conn->query($sql_current);
if ($result_current->num_rows > 0) {
    $row_current = $result_current->fetch_assoc();
    $current_queue = "{$row_current['nomor_antrian']} ({$row_current['nama_staf']})";
}

// Total antrian menunggu
$sql_waiting = "SELECT COUNT(*) AS total_waiting FROM Antrian WHERE status_antrian = 'Menunggu'";
$result_waiting = $conn->query($sql_waiting)->fetch_assoc();
$total_waiting = $result_waiting['total_waiting'];

// Perkiraan waktu tunggu (Asumsi 1 layanan = 20 menit)
$wait_time = $total_waiting * 20 . " Menit";

// --- BAGIAN 3: MENGAMBIL DAFTAR STAF ---
$sql_staf = "SELECT staf_id, nama_staf, spesialisasi FROM Staf WHERE status_kerja = 'Aktif'";
$result_staf = $conn->query($sql_staf);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barbershop - Ambil Antrian Online</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        /* BASE & THEME */
        :root {
            --font-main: 'Poppins', sans-serif;
            --color-dark: #0A0A0A; /* Lebih gelap */
            --color-container: #1C1C1C;
            --color-text-light: #F0F0F0;
            --color-text-dim: #A0A0A0;
            --color-accent: #FFD700; /* Emas */
            --color-primary: #5BC0DE; /* Biru Muda Neon */
        }
        body { 
            font-family: var(--font-main); 
            margin: 0; 
            padding: 0;
            background-color: var(--color-dark);
            color: var(--color-text-light);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container { 
            max-width: 480px; 
            width: 90%; 
            padding: 40px; 
            background-color: var(--color-container); 
            border-radius: 15px; 
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.9);
            border: 1px solid #333; /* Garis tepi halus */
        }
        h1 {
            color: var(--color-accent); 
            text-align: center;
            margin-bottom: 5px;
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 2em;
        }
        h2 {
            font-size: 1.3em;
            color: var(--color-text-light);
            border-bottom: 2px solid #333;
            padding-bottom: 8px;
            margin-top: 30px;
        }
        .subtitle {
            text-align: center;
            color: var(--color-text-dim);
            margin-bottom: 25px;
            font-size: 0.95em;
        }

        /* OPERATIONAL HOURS */
        .open-time {
            font-weight: 600;
            color: var(--color-primary); 
            text-align: center;
            margin-bottom: 30px;
            padding: 8px 0;
            border-top: 1px dashed #333;
            border-bottom: 1px dashed #333;
        }

        /* STATUS BOX - Lebih seperti kartu metrik */
        .status-box { 
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* Tiga kolom untuk metrik */
            gap: 15px;
            margin-bottom: 30px; 
        }
        .metric-card {
            background: #252525;
            padding: 15px 10px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.3);
            border-bottom: 3px solid var(--color-primary);
        }
        .metric-card span {
            display: block;
            font-size: 0.75em;
            color: var(--color-text-dim);
            margin-bottom: 5px;
        }
        .metric-card b {
            font-size: 1.1em;
            font-weight: 600;
            color: var(--color-accent);
        }
        /* Penyesuaian khusus untuk antrian saat ini */
        .metric-card.current b {
            font-size: 0.9em;
            word-wrap: break-word; /* Memastikan teks panjang tidak meluber */
        }


        /* FORM STYLING */
        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 5px;
            font-weight: 500;
            color: var(--color-text-dim);
            font-size: 0.9em;
        }
        select, input[type="text"], input[type="tel"] { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #3A3A3A; 
            background-color: #252525; 
            color: var(--color-text-light);
            border-radius: 4px;
            box-sizing: border-box; 
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        select:focus, input:focus {
            border-color: var(--color-primary); 
            box-shadow: 0 0 5px var(--color-primary);
            outline: none;
        }

        /* BUTTON */
        button { 
            background-color: var(--color-primary); 
            color: var(--color-dark); /* Teks gelap di tombol terang */
            padding: 14px 20px; 
            margin-top: 30px; 
            border: none; 
            cursor: pointer; 
            width: 100%; 
            border-radius: 6px;
            font-size: 1.1em;
            font-weight: 700;
            letter-spacing: 0.8px;
            transition: background-color 0.3s, transform 0.1s;
        }
        button:hover { 
            background-color: #4ac6e3; 
            transform: translateY(-2px);
        }
        
        /* MESSAGE BOX */
        .message {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
            font-weight: 600;
        }
        .success { 
            background-color: #28A745; 
            color: #fff; 
        }
        .error { 
            background-color: #DC3545; 
            color: #fff; 
        }

        /* RESPONSIVITAS MOBILE */
        @media (max-width: 600px) {
            body {
                padding: 10px;
                min-height: auto; 
                align-items: flex-start; /* Konten dimulai dari atas */
            }
            .container {
                width: 100%;
                margin: 20px 0;
                padding: 20px;
            }
            h1 {
                font-size: 1.6em;
            }
            .status-box {
                grid-template-columns: 1fr; /* Satu kolom di mobile */
            }
            .metric-card b {
                font-size: 1.2em;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>✂️ BARBERSHOP</h1>
    <p class="subtitle">Reservasi mudah via online. Potongan modern, pelayanan cepat.</p>
    
    <p class="open-time">
        BUKA: <?php echo $jam_buka; ?> | TUTUP: <?php echo $jam_tutup; ?>
    </p>

    <?php echo $message; ?>

    <div class="status-box">
        
        <div class="metric-card current">
            <span>ANTRIAN SAAT INI</span> 
            <b><?php echo $current_queue; ?></b>
        </div>
        
        <div class="metric-card">
            <span>MENUNGGU</span> 
            <b><?php echo $total_waiting; ?> Orang</b>
        </div>
        
        <div class="metric-card">
            <span>PERKIRAAN TUNGGU</span> 
            <b><?php echo $wait_time; ?></b>
        </div>
    </div>

    <h2>FORM RESERVASI</h2>
    <form method="POST" action="">
        
        <label for="nama_pelanggan">NAMA LENGKAP</label>
        <input type="text" placeholder="Masukkan Nama Anda" name="nama_pelanggan" required>

        <label for="nomor_hp">NOMOR HP (WHATSAPP)</label>
        <input type="tel" placeholder="Contoh: 0812xxxxxx" name="nomor_hp" required>

        <label for="staf_id">PILIH BARBERMAN</label>
        <select name="staf_id" required>
            <option value="">-- Pilih Staf --</option>
            <?php
            if ($result_staf->num_rows > 0) {
                while($row_staf = $result_staf->fetch_assoc()) {
                    echo "<option value='{$row_staf['staf_id']}'>{$row_staf['nama_staf']} ({$row_staf['spesialisasi']})</option>";
                }
            } else {
                echo "<option value='' disabled>Tidak ada staf aktif</option>";
            }
            ?>
        </select>
        
        <label for="tipe_layanan">PILIH TIPE LAYANAN</label>
        <select name="tipe_layanan" required>
            <option value="Potong Rambut">Potong Rambut (Rp 30.000)</option>
            <option value="Perawatan">Perawatan Rambut (Rp 50.000)</option>
            <option value="Paket">Paket Potong + Cuci + Styling (Rp 70.000)</option>
        </select>

        <button type="submit" name="submit_booking">AMBIL NOMOR ANTRIAN SEKARANG</button>
    </form>
</div>
</body>
</html>

<?php
$conn->close();
?>