<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id'])) {
    header("Location: login.php");
    exit();
}

$karyawan_id = $_SESSION['karyawan_id'];

// Ambil data profil saat ini
$query = "SELECT * FROM karyawan WHERE id = $karyawan_id";
$result = mysqli_query($conn, $query);
$profil = mysqli_fetch_assoc($result);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $foto_name = $profil['foto'];
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $foto_name = time() . '_' . $_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_name);
    }

    $sql = "UPDATE karyawan SET nama='$nama', jabatan='$jabatan', email='$email', foto='$foto_name'";
    if (!empty($password)) {
        $pass_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql .= ", password='$pass_hash'";
    }
    $sql .= " WHERE id=$karyawan_id";

    if (mysqli_query($conn, $sql)) {
        $_SESSION['nama'] = $nama;
        $_SESSION['foto'] = $foto_name;
        $_SESSION['message'] = "Profil berhasil diperbarui!";
    } else {
        $_SESSION['message'] = "Error: " . mysqli_error($conn);
    }
    header("Location: profil.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil - Sistem Presensi</title>
    <link href="assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/all.min.css" rel="stylesheet">

</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="card mx-auto" style="max-width: 600px;">
            <div class="card-header bg-primary text-white text-center">
                <h4>Edit Profil</h4>
            </div>
            <div class="card-body">
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-success"><?php echo $_SESSION['message'];
                                                        unset($_SESSION['message']); ?></div>
                <?php endif; ?>

                <div class="text-center mb-4">
                    <img src="uploads/<?php echo $profil['foto']; ?>" class="rounded-circle" width="150" height="150">
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label>Nama</label>
                        <input type="text" name="nama" class="form-control" value="<?php echo $profil['nama']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Jabatan</label>
                        <input type="text" name="jabatan" class="form-control" value="<?php echo $profil['jabatan']; ?>">
                    </div>
                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $profil['email']; ?>" required>
                    </div>
                    <div class="mb-3">
                        <label>Password Baru (kosongkan jika tidak ubah)</label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label>Ganti Foto Profil</label>
                        <input type="file" name="foto" class="form-control" accept="image/*">
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-lg">Simpan Perubahan</button>
                    </div>
                </form>

                <div class="text-center mt-3">
                    <a href="dashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</body>

<script src="assets/js/bootstrap.bundle.min.js"></script>

</html>