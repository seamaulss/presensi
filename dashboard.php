<?php
session_start();
require_once 'config/koneksi.php';

// Proteksi: kalau belum login, redirect ke login
if (!isset($_SESSION['karyawan_id'])) {
    header("Location: login.php");
    exit();
}

$karyawan_id = $_SESSION['karyawan_id'];
$role = $_SESSION['role'];
$tanggal_hari_ini = date('Y-m-d');

// Query status absen hari ini (untuk karyawan)
$query_absen = "SELECT * FROM absensi WHERE karyawan_id = $karyawan_id AND tanggal = '$tanggal_hari_ini'";
$result_absen = mysqli_query($conn, $query_absen);
$absen_hari_ini = mysqli_fetch_assoc($result_absen);
$sudah_masuk = $absen_hari_ini && $absen_hari_ini['jam_masuk'] != NULL;
$sudah_pulang = $absen_hari_ini && $absen_hari_ini['jam_pulang'] != NULL;

// Ringkasan bulan ini (untuk karyawan)
$bulan_ini = date('Y-m');
$query_ringkasan = "SELECT 
    SUM(CASE WHEN status = 'Hadir' OR status = 'Telat' THEN 1 ELSE 0 END) AS hadir,
    SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
    SUM(CASE WHEN status = 'Izin' THEN 1 ELSE 0 END) AS izin
    FROM absensi WHERE karyawan_id = $karyawan_id AND tanggal LIKE '$bulan_ini%'";
$result_ringkasan = mysqli_query($conn, $query_ringkasan);
$ringkasan = mysqli_fetch_assoc($result_ringkasan);

// Untuk Admin: statistik hari ini
if ($role == 'admin') {
    $query_total_karyawan = "SELECT COUNT(*) AS total FROM karyawan";
    $total_karyawan = mysqli_fetch_assoc(mysqli_query($conn, $query_total_karyawan))['total'];

    $query_hadir_hari_ini = "SELECT COUNT(DISTINCT karyawan_id) AS hadir FROM absensi WHERE tanggal = '$tanggal_hari_ini' AND (status = 'Hadir' OR status = 'Telat')";
    $hadir_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, $query_hadir_hari_ini))['hadir'];

    // Absen terbaru
    $query_terbaru = "SELECT a.*, k.nama FROM absensi a JOIN karyawan k ON a.karyawan_id = k.id ORDER BY a.tanggal DESC, a.jam_masuk DESC LIMIT 10";
    $result_terbaru = mysqli_query($conn, $query_terbaru);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Presensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        .jam-sekarang {
            font-size: 3rem;
            font-weight: bold;
        }

        .btn-absen {
            font-size: 1.5rem;
            padding: 20px;
        }
    </style>
</head>

<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <span class="navbar-brand">Sistem Presensi Karyawan</span>
            <div class="d-flex align-items-center text-white">
                <img src="uploads/<?php echo $_SESSION['foto']; ?>" class="rounded-circle me-2" width="40" height="40">
                <span>Selamat datang, <?php echo $_SESSION['nama']; ?> (<?php echo ucfirst($role); ?>)</span>
                <a href="logout.php" class="btn btn-outline-light ms-3">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success text-center"><?php echo $_SESSION['message'];
                                                            unset($_SESSION['message']); ?></div>
        <?php endif; ?>

        <?php if ($role == 'karyawan'): ?>
            <!-- Dashboard Karyawan -->
            <div class="text-center mb-5">
                <h1 class="jam-sekarang" id="jam"></h1>
                <p class="text-muted"><?php echo date('l, d F Y'); ?></p>
            </div>

            <div class="row justify-content-center mb-5">
                <div class="col-md-6">
                    <?php if (!$sudah_masuk): ?>
                        <a href="absen.php?tipe=masuk" class="btn btn-success btn-absen w-100 mb-3">
                            <i class="fas fa-sign-in-alt"></i> Absen Masuk
                        </a>
                    <?php else: ?>
                        <div class="alert alert-success">Sudah Absen Masuk pukul <?php echo $absen_hari_ini['jam_masuk']; ?></div>
                    <?php endif; ?>

                    <?php if ($sudah_masuk && !$sudah_pulang): ?>
                        <a href="absen.php?tipe=pulang" class="btn btn-danger btn-absen w-100">
                            <i class="fas fa-sign-out-alt"></i> Absen Pulang
                        </a>
                    <?php elseif ($sudah_pulang): ?>
                        <div class="alert alert-info">Sudah Absen Pulang pukul <?php echo $absen_hari_ini['jam_pulang']; ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <h4 class="text-center">Ringkasan Bulan Ini</h4>
            <div class="row text-center">
                <div class="col">
                    <div class="card p-3">
                        <h5><?php echo $ringkasan['hadir'] ?? 0; ?></h5>Hadir/Telat
                    </div>
                </div>
                <div class="col">
                    <div class="card p-3">
                        <h5><?php echo $ringkasan['sakit'] ?? 0; ?></h5>Sakit
                    </div>
                </div>
                <div class="col">
                    <div class="card p-3">
                        <h5><?php echo $ringkasan['izin'] ?? 0; ?></h5>Izin
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Dashboard Admin -->
            <h2 class="mb-4">Dashboard Administrator</h2>
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-center p-4 bg-primary text-white">
                        <h4><?php echo $total_karyawan; ?></h4>Total Karyawan
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center p-4 bg-success text-white">
                        <h4><?php echo $hadir_hari_ini; ?></h4>Hadir Hari Ini
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-center p-4 bg-warning text-white">
                        <h4><?php echo $total_karyawan - $hadir_hari_ini; ?></h4>Belum Absen
                    </div>
                </div>
            </div>

            <h4>Absen Terbaru</h4>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nama</th>
                        <th>Masuk</th>
                        <th>Pulang</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result_terbaru)): ?>
                        <tr>
                            <td><?php echo $row['tanggal']; ?></td>
                            <td><?php echo $row['nama']; ?></td>
                            <td><?php echo $row['jam_masuk'] ?? '-'; ?></td>
                            <td><?php echo $row['jam_pulang'] ?? '-'; ?></td>
                            <td><span class="badge bg-<?php echo $row['status'] == 'Hadir' ? 'success' : 'warning'; ?>"><?php echo $row['status']; ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <a href="karyawan.php" class="btn btn-primary">Kelola Karyawan</a>
            <a href="laporan.php" class="btn btn-info ms-2">Lihat Laporan</a>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateJam() {
            const now = new Date();
            document.getElementById('jam').textContent = now.toLocaleTimeString('id-ID');
        }
        setInterval(updateJam, 1000);
        updateJam();
    </script>
</body>

</html>