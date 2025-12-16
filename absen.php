<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id']) || $_SESSION['role'] != 'karyawan') {
    header("Location: login.php");
    exit();
}

// Titik koordinat kantor
define('KANTOR_LAT', -7.400522);
define('KANTOR_LON', 109.238981);
define('RADIUS_MAX', 500);

$karyawan_id = $_SESSION['karyawan_id'];
$tanggal = date('Y-m-d');
$jam_sekarang = date('H:i:s');
$tipe = $_GET['tipe'] ?? '';

if (!in_array($tipe, ['masuk', 'pulang'])) {
    header("Location: dashboard.php");
    exit();
}

// Cek record absen hari ini
$query = "SELECT * FROM absensi WHERE karyawan_id = $karyawan_id AND tanggal = '$tanggal'";
$result = mysqli_query($conn, $query);
$absen = mysqli_fetch_assoc($result);

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $foto_name = '';
    if (isset($_POST['foto_data']) && !empty($_POST['foto_data'])) {
        $foto_data = $_POST['foto_data'];
        $foto_data = str_replace('data:image/jpeg;base64,', '', $foto_data);
        $foto_data = base64_decode($foto_data);
        $foto_name = 'selfie_' . $karyawan_id . '_' . $tanggal . '_' . $tipe . '.jpg';
        file_put_contents('uploads/selfie/' . $foto_name, $foto_data);
    }

    $latitude = $_POST['latitude'] ?? NULL;
    $longitude = $_POST['longitude'] ?? NULL;
    $jarak = $_POST['jarak'] ?? NULL;

    if (!$absen) {
        // Absen masuk pertama kali
        $status = ($tipe == 'masuk' && date('H:i:s') > '08:00:00') ? 'Telat' : 'Hadir';
        $insert = "INSERT INTO absensi 
                   (karyawan_id, tanggal, jam_masuk, status, foto_selfie_masuk, latitude, longitude, jarak_meter) 
                   VALUES ($karyawan_id, '$tanggal', '$jam_sekarang', '$status', '$foto_name', '$latitude', '$longitude', '$jarak')";
        mysqli_query($conn, $insert);
        $message = "Absen masuk berhasil!" . ($status == 'Telat' ? " (Telat)" : "");
    } else {
        if ($tipe == 'pulang' && $absen['jam_pulang'] == NULL) {
            $update = "UPDATE absensi SET 
                       jam_pulang = '$jam_sekarang', 
                       foto_selfie_pulang = '$foto_name',
                       latitude = '$latitude', 
                       longitude = '$longitude', 
                       jarak_meter = '$jarak' 
                       WHERE id = {$absen['id']}";
            mysqli_query($conn, $update);
            $message = "Absen pulang berhasil!";
        } else {
            $message = "Sudah absen $tipe hari ini!";
        }
    }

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
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }

        .card {
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        #video {
            width: 100%;
            max-width: 500px;
            border-radius: 15px;
            border: 3px solid #007bff;
        }

        #canvas {
            display: none;
        }

        .jam-besar {
            font-size: 4rem;
            font-weight: bold;
            color: #343a40;
        }

        .btn-capture {
            font-size: 1.2rem;
        }
    </style>
</head>

<body>
    <div class="container mt-5 pt-5">
        <div class="card mx-auto" style="max-width: 600px;">
            <div class="card-header text-center bg-primary text-white py-4">
                <h3><i class="fas fa-fingerprint me-2"></i> Konfirmasi Absen <?php echo ucfirst($tipe); ?></h3>
            </div>
            <div class="card-body text-center p-4">
                <h4 class="mb-1"><?php echo $_SESSION['nama']; ?></h4>
                <p class="text-muted mb-4"><?php echo date('l, d F Y'); ?></p>
                <h1 class="jam-besar mb-4" id="jam"><?php echo date('H:i:s'); ?></h1>

                <div class="my-4">
                    <video id="video" autoplay playsinline muted></video>
                    <canvas id="canvas"></canvas>
                    <div id="status-lokasi" class="mt-3 fw-bold"></div>
                </div>

                <button id="capture" class="btn btn-info btn-lg btn-capture mb-3" disabled>
                    <i class="fas fa-camera me-2"></i> Ambil Selfie
                </button>

                <form method="POST" id="form-absen">
                    <input type="hidden" name="foto_data" id="foto_data">
                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">
                    <input type="hidden" name="jarak" id="jarak">
                    <button type="submit" id="btn-submit" class="btn btn-success btn-lg w-100" disabled>
                        <i class="fas fa-check me-2"></i> Konfirmasi Absen <?php echo ucfirst($tipe); ?> Sekarang
                    </button>
                </form>

                <a href="dashboard.php" class="btn btn-secondary btn-lg w-100 mt-3">
                    <i class="fas fa-arrow-left me-2"></i> Batal
                </a>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        const video = document.getElementById('video');
        const canvas = document.getElementById('canvas');
        const capture = document.getElementById('capture');
        const foto_data = document.getElementById('foto_data');
        const statusLokasi = document.getElementById('status-lokasi');
        const btnSubmit = document.getElementById('btn-submit');
        let stream;

        setInterval(() => {
            const now = new Date();
            document.getElementById('jam').textContent = now.toLocaleTimeString('id-ID');
        }, 1000);

        function hitungJarak(lat1, lon1, lat2, lon2) {
            const R = 6371000;
            const dLat = (lat2 - lat1) * Math.PI / 180;
            const dLon = (lon2 - lon1) * Math.PI / 180;
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: "user"
                }
            })
            .then(s => {
                stream = s;
                video.srcObject = stream;
                capture.disabled = false;
            })
            .catch(err => {
                statusLokasi.innerHTML = '<div class="alert alert-danger">Gagal akses kamera: ' + err.message + '</div>';
            });

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(pos => {
                const userLat = pos.coords.latitude;
                const userLon = pos.coords.longitude;
                const jarak = hitungJarak(userLat, userLon, <?php echo KANTOR_LAT; ?>, <?php echo KANTOR_LON; ?>);

                document.getElementById('latitude').value = userLat;
                document.getElementById('longitude').value = userLon;
                document.getElementById('jarak').value = Math.round(jarak);

                if (jarak > <?php echo RADIUS_MAX; ?>) {
                    statusLokasi.innerHTML = `<div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> Di luar area! Jarak: ${Math.round(jarak)} m (maks <?php echo RADIUS_MAX; ?> m)
                    </div>`;
                    btnSubmit.disabled = true;
                    btnSubmit.textContent = 'Di Luar Area Absen';
                } else {
                    statusLokasi.innerHTML = `<div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> Lokasi valid! Jarak: ${Math.round(jarak)} m
                    </div>`;
                    btnSubmit.disabled = false;
                }
            }, err => {
                statusLokasi.innerHTML = '<div class="alert alert-danger">Gagal lokasi: ' + err.message + '</div>';
                btnSubmit.disabled = true;
            });
        }

        capture.addEventListener('click', () => {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            foto_data.value = canvas.toDataURL('image/jpeg');
            alert("Selfie berhasil diambil!");
            btnSubmit.disabled = false;
        });
    </script>
</body>

</html>