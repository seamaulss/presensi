<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['role'];
$current_id = $_SESSION['karyawan_id'];

// Filter bulan & tahun (default bulan dan tahun sekarang)
$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$periode = "$tahun-$bulan";

// Tentukan karyawan yang dilihat
$selected_id = $_GET['karyawan_id'] ?? '';
if ($role != 'admin') {
    $selected_id = $current_id;
}

// Ambil nama karyawan untuk judul (kalau bukan semua karyawan)
$nama_karyawan = '';
if (!empty($selected_id)) {
    $nama_query = mysqli_query($conn, "SELECT nama FROM karyawan WHERE id = '$selected_id'");
    $nama_row = mysqli_fetch_assoc($nama_query);
    $nama_karyawan = $nama_row['nama'] ?? $_SESSION['nama'];
}

// Query absensi
if ($role == 'admin' && empty($selected_id)) {
    $query = "SELECT a.*, k.nama FROM absensi a 
              JOIN karyawan k ON a.karyawan_id = k.id 
              WHERE a.tanggal LIKE '$periode%' 
              ORDER BY a.tanggal DESC, k.nama ASC";
} else {
    $query = "SELECT a.*, k.nama FROM absensi a 
              JOIN karyawan k ON a.karyawan_id = k.id 
              WHERE a.karyawan_id = '$selected_id' AND a.tanggal LIKE '$periode%' 
              ORDER BY a.tanggal DESC";
}
$result = mysqli_query($conn, $query) or die("Query error: " . mysqli_error($conn));

// List karyawan untuk dropdown admin
$karyawan_list = [];
if ($role == 'admin') {
    $list_query = "SELECT id, nama FROM karyawan ORDER BY nama";
    $list_result = mysqli_query($conn, $list_query);
    while ($row = mysqli_fetch_assoc($list_result)) {
        $karyawan_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Absensi - Sistem Presensi</title>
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
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>

<body class="bg-light">

    <!-- Navbar Top -->
    <nav class="navbar navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <span class="navbar-brand">Sistem Presensi Karyawan</span>
            <div class="d-flex align-items-center text-white">
                <img src="uploads/<?php echo $_SESSION['foto']; ?>" class="rounded-circle me-2" width="40" height="40" alt="Foto">
                <span class="me-3">Selamat datang, <?php echo $_SESSION['nama']; ?> (<?php echo ucfirst($role); ?>)</span>
                <a href="profil.php" class="btn btn-outline-light me-2"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Sidebar Kiri (hanya admin) -->
    <?php if ($role == 'admin'): ?>
        <div class="sidebar">
            <nav class="nav flex-column px-3">
                <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a class="nav-link" href="karyawan.php"><i class="fas fa-users"></i> Kelola Karyawan</a>
                <a class="nav-link" href="laporan.php"><i class="fas fa-file-alt"></i> Laporan Absensi</a>
                <a class="nav-link active" href="riwayat.php"><i class="fas fa-history"></i> Riwayat Absensi</a>
                <a class="nav-link" href="izin.php"><i class="fas fa-envelope-open-text"></i> Kelola Request Izin</a>
            </nav>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="<?php echo $role == 'admin' ? 'main-content' : 'container mt-5'; ?>">
        <h2 class="mb-4">Riwayat Absensi</h2>

        <form method="GET" class="mb-4">
            <div class="row g-3">
                <?php if ($role == 'admin'): ?>
                    <div class="col-md-4">
                        <label>Pilih Karyawan</label>
                        <select name="karyawan_id" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Semua Karyawan --</option>
                            <?php foreach ($karyawan_list as $k): ?>
                                <option value="<?php echo $k['id']; ?>" <?php echo $selected_id == $k['id'] ? 'selected' : ''; ?>>
                                    <?php echo $k['nama']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="col-md-3">
                    <label>Bulan</label>
                    <select name="bulan" class="form-select">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo sprintf('%02d', $m); ?>" <?php echo $m == $bulan ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label>Tahun</label>
                    <input type="number" name="tahun" class="form-control" value="<?php echo $tahun; ?>" min="2020">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0">
                    Riwayat Absensi Bulan <?php echo date('F Y', strtotime("$periode-01")); ?>
                    <?php if ($role == 'admin' && empty($selected_id)): ?>
                        (Semua Karyawan)
                    <?php elseif (!empty($nama_karyawan)): ?>
                        - <?php echo $nama_karyawan; ?>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <?php if ($role == 'admin' && empty($selected_id)): ?>
                                    <th>Nama Karyawan</th>
                                <?php endif; ?>
                                <th>Tanggal</th>
                                <th>Jam Masuk</th>
                                <th>Jam Pulang</th>
                                <th>Status</th>
                                <th>Foto Selfie</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) == 0): ?>
                                <tr>
                                    <td colspan="<?php echo ($role == 'admin' && empty($selected_id)) ? '6' : '5'; ?>" class="text-center">
                                        Belum ada data absensi
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <?php if ($role == 'admin' && empty($selected_id)): ?>
                                            <td><strong><?php echo $row['nama']; ?></strong></td>
                                        <?php endif; ?>
                                        <td><?php echo date('d F Y', strtotime($row['tanggal'])); ?></td>
                                        <td><?php echo $row['jam_masuk'] ?? '-'; ?></td>
                                        <td><?php echo $row['jam_pulang'] ?? '-'; ?></td>
                                        <td>
                                            <span class="badge bg-<?php
                                                                    echo $row['status'] == 'Hadir' ? 'success' : ($row['status'] == 'Telat' ? 'warning' : ($row['status'] == 'Sakit' ? 'info' : ($row['status'] == 'Izin' ? 'primary' : 'danger')));
                                                                    ?>">
                                                <?php echo $row['status']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($row['foto_selfie']): ?>
                                                <a href="uploads/selfie/<?php echo $row['foto_selfie']; ?>" target="_blank">
                                                    <img src="uploads/selfie/<?php echo $row['foto_selfie']; ?>" width="50" class="rounded" alt="Selfie">
                                                </a>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-3 text-center">
            <a href="dashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>

</html>