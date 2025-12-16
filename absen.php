<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id']) || $_SESSION['role'] != 'karyawan') {
    header("Location: login.php");
    exit();
}

$karyawan_id = $_SESSION['karyawan_id'];
$tanggal = date('Y-m-d');
$jam_sekarang = date('H:i:s');
$tipe = $_GET['tipe'] ?? ''; // masuk atau pulang
$message = '';

if (!in_array($tipe, ['masuk', 'pulang'])) {
    header("Location: dashboard.php");
    exit();
}

// Cek record absen hari ini
$query = "SELECT * FROM absensi WHERE karyawan_id = $karyawan_id AND tanggal = '$tanggal'";
$result = mysqli_query($conn, $query);
$absen = mysqli_fetch_assoc($result);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $foto_name = '';
    if (isset($_POST['foto_data']) && !empty($_POST['foto_data'])) {
        $foto_data = $_POST['foto_data'];
        $foto_data = str_replace('data:image/jpeg;base64,', '', $foto_data);
        $foto_data = base64_decode($foto_data);
        $foto_name = 'selfie_' . $karyawan_id . '_' . $tanggal . '_' . $tipe . '.jpg';
        file_put_contents('uploads/selfie/' . $foto_name, $foto_data);
    }

    if (!$absen) {
        // Insert baru (absen masuk)
        $status = (date('H:i:s') > '08:00:00') ? 'Telat' : 'Hadir';
        $query_insert = "INSERT INTO absensi (karyawan_id, tanggal, jam_masuk, status, foto_selfie) 
                         VALUES ($karyawan_id, '$tanggal', '$jam_sekarang', '$status', '$foto_name')";
        mysqli_query($conn, $query_insert);
        $message = "Absen masuk berhasil! " . ($status == 'Telat' ? "(Telat)" : "");
    } else {
        if ($tipe == 'pulang' && $absen['jam_pulang'] == NULL) {
            // Update jam pulang
            $query_update = "UPDATE absensi SET jam_pulang = '$jam_sekarang', foto_selfie = '$foto_name' WHERE id = " . $absen['id'];
            mysqli_query($conn, $query_update);
            $message = "Absen pulang berhasil!";
        } else {
            $message = "Sudah absen " . $tipe . " hari ini!";
        }
    }

    // Redirect ke dashboard dengan pesan
    $_SESSION['message'] = $message;
    header("Location: dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absen <?php echo ucfirst($tipe); ?> - Sistem Presensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        #video { width: 100%; max-width: 500px; border-radius: 10px; }
        #canvas { display: none; }
        .jam-besar { font-size: 4rem; font-weight: bold; }
    </style>
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width: 600px;">
            <div class="card-header text-center bg-primary text-white">
                <h3>Konfirmasi Absen <?php echo ucfirst($tipe); ?></h3>
            </div>
            <div class="card-body text-center">
                <h4><?php echo $_SESSION['nama']; ?></h4>
                <p class="text-muted"><?php echo date('l, d F Y'); ?></p>
                <h1 class="jam-besar"><?php echo date('H:i:s'); ?></h1>

                <div class="my-4">
                    <video id="video" autoplay></video>
                    <canvas id="canvas"></canvas>
                    <br>
                    <button id="capture" class="btn btn-info mt-3">Ambil Selfie</button>
                </div>

                <form method="POST">
                    <input type="hidden" name="foto_data" id="foto_data">
                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="fas fa-check"></i> Konfirmasi Absen <?php echo ucfirst($tipe); ?> Sekarang
                    </button>
                </form>

                <a href="dashboard.php" class="btn btn-secondary mt-3">Batal</a>
            </div>
        </div>
    </div>

    <script>
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const capture = document.getElementById('capture');
        const foto_data = document.getElementById('foto_data');
        let stream;

        navigator.mediaDevices.getUserMedia({ video: true })
            .then(s => {
                stream = s;
                video.srcObject = stream;
            })
            .catch(err => alert("Kamera tidak tersedia atau izin ditolak. Absen tetap bisa tanpa foto."));

        capture.addEventListener('click', () => {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            foto_data.value = canvas.toDataURL('image/jpeg');
            alert("Selfie berhasil diambil!");
        });

        // Update jam real-time
        setInterval(() => {
            const now = new Date();
            document.querySelector('.jam-besar').textContent = now.toLocaleTimeString('id-ID');
        }, 1000);
    </script>
</body>
</html>