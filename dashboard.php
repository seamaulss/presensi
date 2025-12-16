<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id'])) {
    header("Location: login.php");
    exit();
}

$karyawan_id = $_SESSION['karyawan_id'];
$role = $_SESSION['role'];
$tanggal_hari_ini = date('Y-m-d');

// Query status absen hari ini
$query_absen = "SELECT * FROM absensi WHERE karyawan_id = $karyawan_id AND tanggal = '$tanggal_hari_ini'";
$result_absen = mysqli_query($conn, $query_absen);
$absen_hari_ini = mysqli_fetch_assoc($result_absen);
$sudah_masuk = $absen_hari_ini && $absen_hari_ini['jam_masuk'] != NULL;
$sudah_pulang = $absen_hari_ini && $absen_hari_ini['jam_pulang'] != NULL;

// Ringkasan bulan ini
$bulan_ini = date('Y-m');
$query_ringkasan = "SELECT 
    SUM(CASE WHEN status = 'Hadir' OR status = 'Telat' THEN 1 ELSE 0 END) AS hadir,
    SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
    SUM(CASE WHEN status = 'Izin' THEN 1 ELSE 0 END) AS izin
    FROM absensi WHERE karyawan_id = $karyawan_id AND tanggal LIKE '$bulan_ini%'";
$result_ringkasan = mysqli_query($conn, $query_ringkasan);
$ringkasan = mysqli_fetch_assoc($result_ringkasan);

// Untuk Admin
if ($role == 'admin') {
    $query_total_karyawan = "SELECT COUNT(*) AS total FROM karyawan";
    $total_karyawan = mysqli_fetch_assoc(mysqli_query($conn, $query_total_karyawan))['total'];

    $query_hadir_hari_ini = "SELECT COUNT(DISTINCT karyawan_id) AS hadir FROM absensi WHERE tanggal = '$tanggal_hari_ini' AND (status = 'Hadir' OR status = 'Telat')";
    $hadir_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, $query_hadir_hari_ini))['hadir'];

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
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/all.min.css" rel="stylesheet">


    <style>
        body {
            padding-top: 56px;
        }

        /* Agar konten tidak tertutup navbar */
        .sidebar {
            position: fixed;
            top: 56px;
            bottom: 0;
            left: 0;
            width: 250px;
            background: #343a40;
            padding-top: 20px;
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: #ddd;
            padding: 12px 20px;
            border-radius: 0;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: #495057;
            color: white;
        }

        .sidebar .nav-link i {
            width: 25px;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
            }
        }

        @media (max-width: 576px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }
        }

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

    <!-- Navbar Top -->
    <nav class="navbar navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <span class="navbar-brand">Sistem Presensi Karyawan</span>
            <div class="d-flex align-items-center text-white">
                <img src="uploads/<?php echo $_SESSION['foto']; ?>" class="rounded-circle me-2" width="40" height="40" alt="Foto Profil">
                <span class="me-3">Selamat datang, <?php echo $_SESSION['nama']; ?> (<?php echo ucfirst($role); ?>)</span>
                <a href="profil.php" class="btn btn-outline-light me-2"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Sidebar Kiri (hanya untuk Admin) -->
    <?php if ($role == 'admin'): ?>
        <div class="sidebar">
            <nav class="nav flex-column px-3">
                <a class="nav-link active" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a class="nav-link" href="karyawan.php"><i class="fas fa-users"></i> Kelola Karyawan</a>
                <a class="nav-link" href="laporan.php"><i class="fas fa-file-alt"></i> Laporan Absensi</a>
                <a class="nav-link" href="riwayat.php"><i class="fas fa-history"></i> Riwayat Absensi</a>
                <a class="nav-link" href="izin.php"><i class="fas fa-envelope-open-text"></i> Kelola Request Izin</a>
            </nav>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="<?php echo $role == 'admin' ? 'main-content' : 'container mt-5'; ?>">

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success text-center"><?php echo $_SESSION['message'];
                                                            unset($_SESSION['message']); ?></div>
        <?php endif; ?>

        <?php if ($role == 'karyawan'): ?>
            <!-- Dashboard Karyawan tetap seperti semula -->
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

                <div class="text-center mt-3">
                    <a href="request_izin.php" class="btn btn-warning btn-lg">
                        <i class="fas fa-envelope"></i> Request Izin / Sakit
                    </a>
                </div>

            </div>

            <h4 class="text-center">Ringkasan Bulan Ini</h4>
            <div class="row text-center mb-4">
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

            <div class="text-center">
                <a href="riwayat.php" class="btn btn-info btn-lg"><i class="fas fa-history"></i> Lihat Riwayat Absensi</a>
            </div>

        <?php else: ?>
            <!-- Dashboard Admin -->
            <h2 class="mb-4">Dashboard Administrator</h2>
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="card text-center p-4 bg-primary text-white">
                        <h4><?php echo $total_karyawan; ?></h4>Total Karyawan
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center p-4 bg-success text-white">
                        <h4><?php echo $hadir_hari_ini; ?></h4>Hadir Hari Ini
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center p-4 bg-warning text-white">
                        <h4><?php echo $total_karyawan - $hadir_hari_ini; ?></h4>Belum Absen
                    </div>
                </div>
            </div>

            <h4>Absen Terbaru</h4>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="table-dark">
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
            </div>
        <?php endif; ?>
    </div>

    <!-- Di bawah body -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateJam() {
            const now = new Date();
            document.getElementById('jam').textContent = now.toLocaleTimeString('id-ID');
        }
        <?php if ($role == 'karyawan'): ?>
            setInterval(updateJam, 1000);
            updateJam();
        <?php endif; ?>
    </script>
</body>

</html>