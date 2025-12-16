<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id']) || $_SESSION['role'] != 'karyawan') {
    header("Location: dashboard.php");
    exit();
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tanggal = $_POST['tanggal'];
    $jenis = $_POST['jenis'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);

    // Validasi tanggal tidak boleh mundur
    if ($tanggal < date('Y-m-d')) {
        $error = "Tanggal tidak boleh di masa lalu!";
    } else {
        $bukti = NULL;
        if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0) {
            // Buat folder kalau belum ada
            if (!is_dir('uploads/bukti')) {
                mkdir('uploads/bukti', 0777, true);
            }
            $bukti = time() . '_' . $_FILES['bukti']['name'];
            move_uploaded_file($_FILES['bukti']['tmp_name'], 'uploads/bukti/' . $bukti);
        }

        $karyawan_id = $_SESSION['karyawan_id'];
        $sql = "INSERT INTO permohonan_izin (karyawan_id, tanggal, jenis, keterangan, bukti) 
                VALUES ($karyawan_id, '$tanggal', '$jenis', '$keterangan', '$bukti')";

        if (mysqli_query($conn, $sql)) {
            $_SESSION['message'] = "Request $jenis untuk tanggal " . date('d F Y', strtotime($tanggal)) . " berhasil dikirim! Menunggu approval admin.";
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Gagal mengirim request: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Izin / Sakit - Sistem Presensi</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding-top: 56px;
            background: #f8f9fa;
        }

        .card {
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>

<body>

    <!-- Navbar Top (sama seperti dashboard karyawan) -->
    <nav class="navbar navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <span class="navbar-brand">Sistem Presensi Karyawan</span>
            <div class="d-flex align-items-center text-white">
                <img src="uploads/<?php echo $_SESSION['foto']; ?>" class="rounded-circle me-2" width="40" height="40" alt="Foto Profil">
                <span class="me-3">Selamat datang, <?php echo $_SESSION['nama']; ?> (Karyawan)</span>
                <a href="profil.php" class="btn btn-outline-light me-2"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5 pt-4">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0">
                    <div class="card-header bg-warning text-dark text-center py-4">
                        <h3 class="mb-0"><i class="fas fa-envelope me-2"></i> Form Request Izin / Sakit</h3>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger text-center"><strong>Gagal!</strong> <?= $error ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Tanggal Request</label>
                                <input type="date" name="tanggal" class="form-control form-control-lg"
                                    min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                                <small class="text-muted">Pilih tanggal yang ingin di-izin/sakit</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Jenis Request</label>
                                <select name="jenis" class="form-select form-select-lg" required>
                                    <option value="Izin">Izin</option>
                                    <option value="Sakit">Sakit</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-bold">Keterangan</label>
                                <textarea name="keterangan" class="form-control" rows="5" placeholder="Jelaskan alasan izin/sakit..." required></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-bold">Upload Bukti <span class="text-muted">(opsional)</span></label>
                                <input type="file" name="bukti" class="form-control" accept="image/*,application/pdf">
                                <small class="text-muted">Foto surat dokter atau keterangan resmi (JPG, PNG, PDF)</small>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="fas fa-paper-plane me-2"></i> Kirim Request
                                </button>
                                <a href="dashboard.php" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-arrow-left me-2"></i> Kembali ke Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>

</html>