<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Filter bulan & tahun
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-$bulan";

// Hitung jumlah hari kerja (Senin-Jumat) di bulan tersebut
$first_day = "$periode-01";
$last_day = date('Y-m-t', strtotime($first_day));
$total_hari_kerja_bulan = 0;
$current = strtotime($first_day);
$end = strtotime($last_day);

while ($current <= $end) {
    $day_of_week = date('N', $current); // 1=Senin ... 7=Minggu
    if ($day_of_week <= 5) { // Senin sampai Jumat
        $total_hari_kerja_bulan++;
    }
    $current = strtotime('+1 day', $current);
}

// Query rekap akurat
$query = "SELECT 
    k.id, 
    k.nama,
    $total_hari_kerja_bulan AS total_hari_kerja,
    COALESCE(SUM(CASE WHEN a.status IN ('Hadir', 'Telat') THEN 1 ELSE 0 END), 0) AS hadir,
    COALESCE(SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END), 0) AS sakit,
    COALESCE(SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END), 0) AS izin,
    ($total_hari_kerja_bulan - 
     COALESCE(SUM(CASE WHEN a.status IN ('Hadir', 'Telat') THEN 1 ELSE 0 END), 0) - 
     COALESCE(SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END), 0) - 
     COALESCE(SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END), 0)) AS alpha
FROM karyawan k
LEFT JOIN absensi a ON k.id = a.karyawan_id AND a.tanggal LIKE '$periode%'
GROUP BY k.id, k.nama
ORDER BY k.nama";

$result = mysqli_query($conn, $query);

// Export ke CSV
if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_absensi_' . $periode . '.csv"');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Nama Karyawan', 'Total Hari Kerja', 'Hadir/Telat', 'Sakit', 'Izin', 'Alpha', 'Persentase Kehadiran (%)']);

    while ($row = mysqli_fetch_assoc($result)) {
        $persen = $row['total_hari_kerja'] > 0 ? round(($row['hadir'] / $row['total_hari_kerja']) * 100, 2) : 0;
        fputcsv($output, [
            $row['nama'],
            $row['total_hari_kerja'],
            $row['hadir'],
            $row['sakit'],
            $row['izin'],
            $row['alpha'],
            $persen
        ]);
    }
    mysqli_data_seek($result, 0); // reset untuk tabel HTML
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - Sistem Presensi</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 56px;
        }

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

        @media (max-width: 576px) {
            .sidebar {
                position: static;
                width: 100%;
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>

<body class="bg-light">

    <!-- Navbar & Sidebar Admin (sama seperti file lain) -->
    <nav class="navbar navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <span class="navbar-brand">Sistem Presensi Karyawan</span>
            <div class="d-flex align-items-center text-white">
                <img src="uploads/<?php echo $_SESSION['foto']; ?>" class="rounded-circle me-2" width="40" height="40">
                <span class="me-3">Selamat datang, <?php echo $_SESSION['nama']; ?> (Admin)</span>
                <a href="profil.php" class="btn btn-outline-light me-2"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="sidebar">
        <nav class="nav flex-column px-3">
            <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a class="nav-link" href="karyawan.php"><i class="fas fa-users"></i> Kelola Karyawan</a>
            <a class="nav-link active" href="laporan.php"><i class="fas fa-file-alt"></i> Laporan Absensi</a>
            <a class="nav-link" href="riwayat.php"><i class="fas fa-history"></i> Riwayat Absensi</a>
            <a class="nav-link" href="izin.php"><i class="fas fa-envelope-open-text"></i> Kelola Request Izin</a>
        </nav>
    </div>

    <div class="main-content">
        <h2 class="mb-4">Laporan Rekap Absensi Bulanan</h2>

        <form method="GET" class="mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-auto">
                    <label class="form-label">Bulan</label>
                    <select name="bulan" class="form-select">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo sprintf('%02d', $m); ?>" <?php echo $m == $bulan ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <label class="form-label">Tahun</label>
                    <input type="number" name="tahun" class="form-control" value="<?php echo $tahun; ?>" min="2020" max="2030">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Tampilkan</button>
                </div>
                <div class="col-auto">
                    <a href="?export=1&bulan=<?php echo $bulan; ?>&tahun=<?php echo $tahun; ?>" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5>Rekap Absensi Bulan <?php echo date('F Y', strtotime($periode . '-01')); ?>
                    (Total Hari Kerja: <?php echo $total_hari_kerja_bulan; ?> hari)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama Karyawan</th>
                                <th>Hadir/Telat</th>
                                <th>Sakit</th>
                                <th>Izin</th>
                                <th>Alpha</th>
                                <th>Persentase Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1;
                            while ($row = mysqli_fetch_assoc($result)): ?>
                                <?php
                                $persen = $row['total_hari_kerja'] > 0 ? round(($row['hadir'] / $row['total_hari_kerja']) * 100, 2) : 0;
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo $row['nama']; ?></td>
                                    <td><span class="badge bg-success"><?php echo $row['hadir']; ?></span></td>
                                    <td><span class="badge bg-warning"><?php echo $row['sakit']; ?></span></td>
                                    <td><span class="badge bg-info"><?php echo $row['izin']; ?></span></td>
                                    <td><span class="badge bg-danger"><?php echo $row['alpha']; ?></span></td>
                                    <td><strong><?php echo $persen; ?>%</strong></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>

</html>