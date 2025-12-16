<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Proses Approve / Reject
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action']; // approve atau reject

    // Ambil data request
    $req_query = "SELECT p.*, k.nama FROM permohonan_izin p JOIN karyawan k ON p.karyawan_id = k.id WHERE p.id = $id";
    $req_result = mysqli_query($conn, $req_query);
    $req = mysqli_fetch_assoc($req_result);

    if ($action == 'approve') {
        $status_approve = ucfirst(strtolower($req['jenis'])); // Pastikan "Izin" atau "Sakit"

        // Cek apakah sudah ada record absensi di tanggal itu
        $check = mysqli_query($conn, "SELECT id FROM absensi WHERE karyawan_id = {$req['karyawan_id']} AND tanggal = '{$req['tanggal']}'");

        if (mysqli_num_rows($check) == 0) {
            // Insert record absensi baru
            $insert = "INSERT INTO absensi (karyawan_id, tanggal, status, jam_masuk, jam_pulang, foto_selfie) 
                       VALUES ({$req['karyawan_id']}, '{$req['tanggal']}', '$status_approve', NULL, NULL, NULL)";
            mysqli_query($conn, $insert);
        } else {
            // Update status absensi yang sudah ada
            $update = "UPDATE absensi SET status = '$status_approve', jam_masuk = NULL, jam_pulang = NULL, foto_selfie = NULL 
                       WHERE karyawan_id = {$req['karyawan_id']} AND tanggal = '{$req['tanggal']}'";
            mysqli_query($conn, $update);
        }

        // Update status request jadi Approved
        mysqli_query($conn, "UPDATE permohonan_izin SET status = 'Approved' WHERE id = $id");
        $_SESSION['message'] = "Request {$req['jenis']} atas nama {$req['nama']} tanggal " . date('d/m/Y', strtotime($req['tanggal'])) . " telah di-APPROVE.";
    } else {
        // Reject
        mysqli_query($conn, "UPDATE permohonan_izin SET status = 'Rejected' WHERE id = $id");
        $_SESSION['message'] = "Request atas nama {$req['nama']} telah di-REJECT.";
    }

    header("Location: izin.php");
    exit();
}

// List semua request izin/sakit
$query = "SELECT p.*, k.nama FROM permohonan_izin p 
          JOIN karyawan k ON p.karyawan_id = k.id 
          ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Request Izin - Sistem Presensi</title>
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
                <span class="me-3">Selamat datang, <?php echo $_SESSION['nama']; ?> (Admin)</span>
                <a href="profil.php" class="btn btn-outline-light me-2"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <!-- Sidebar Kiri -->
    <div class="sidebar">
        <nav class="nav flex-column px-3">
            <a class="nav-link" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a class="nav-link" href="karyawan.php"><i class="fas fa-users"></i> Kelola Karyawan</a>
            <a class="nav-link" href="laporan.php"><i class="fas fa-file-alt"></i> Laporan Absensi</a>
            <a class="nav-link" href="riwayat.php"><i class="fas fa-history"></i> Riwayat Absensi</a>
            <a class="nav-link active" href="izin.php"><i class="fas fa-envelope-open-text"></i> Kelola Request Izin</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="mb-4">Kelola Request Izin / Sakit</h2>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $_SESSION['message'];
                unset($_SESSION['message']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama Karyawan</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                                <th>Keterangan</th>
                                <th>Bukti</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1;
                            while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><strong><?php echo $row['nama']; ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $row['jenis'] == 'Sakit' ? 'warning' : 'info'; ?>">
                                            <?php echo $row['jenis']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo nl2br(htmlspecialchars($row['keterangan'])); ?></td>
                                    <td>
                                        <?php if ($row['bukti']): ?>
                                            <a href="uploads/bukti/<?php echo $row['bukti']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i> Lihat Bukti
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php
                                                                echo $row['status'] == 'Approved' ? 'success' : ($row['status'] == 'Rejected' ? 'danger' : 'warning');
                                                                ?>">
                                            <?php echo $row['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] == 'Pending'): ?>
                                            <a href="?action=approve&id=<?php echo $row['id']; ?>"
                                                class="btn btn-success btn-sm"
                                                onclick="return confirm('Approve request ini?')">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <a href="?action=reject&id=<?php echo $row['id']; ?>"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Reject request ini?')">
                                                <i class="fas fa-times"></i> Reject
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Di bawah body -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>

</html>