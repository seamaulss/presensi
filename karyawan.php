<?php
session_start();
require_once 'config/koneksi.php';

if (!isset($_SESSION['karyawan_id']) || $_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit();
}

// Proses Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? '';
    $nip = mysqli_real_escape_string($conn, $_POST['nip']);
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $jabatan = mysqli_real_escape_string($conn, $_POST['jabatan']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    $foto_name = 'default.jpg';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $foto_name = time() . '_' . $_FILES['foto']['name'];
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_name);
    }

    $pass_hash = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : '';

    if (empty($id)) {
        // Tambah baru
        $sql = "INSERT INTO karyawan (nip, nama, jabatan, email, password, foto, role) 
                VALUES ('$nip', '$nama', '$jabatan', '$email', '$pass_hash', '$foto_name', '$role')";
    } else {
        // Edit
        $sql = "UPDATE karyawan SET nip='$nip', nama='$nama', jabatan='$jabatan', email='$email', foto='$foto_name', role='$role'";
        if (!empty($pass_hash)) $sql .= ", password='$pass_hash'";
        $sql .= " WHERE id=$id";
    }

    if (mysqli_query($conn, $sql)) {
        $_SESSION['message'] = "Data karyawan berhasil disimpan!";
    } else {
        $_SESSION['message'] = "Error: " . mysqli_error($conn);
    }
    header("Location: karyawan.php");
    exit();
}

// Proses Hapus
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    // Hapus foto lama kalau bukan default
    $old = mysqli_fetch_assoc(mysqli_query($conn, "SELECT foto FROM karyawan WHERE id=$id"));
    if ($old['foto'] != 'default.jpg') {
        @unlink('uploads/' . $old['foto']);
    }
    mysqli_query($conn, "DELETE FROM karyawan WHERE id=$id");
    $_SESSION['message'] = "Data karyawan berhasil dihapus!";
    header("Location: karyawan.php");
    exit();
}

// Ambil data untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $result = mysqli_query($conn, "SELECT * FROM karyawan WHERE id=$id");
    $edit_data = mysqli_fetch_assoc($result);
}

// Daftar karyawan
$query = "SELECT * FROM karyawan ORDER BY id DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Karyawan - Sistem Presensi</title>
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
    </style>
</head>

<body class="bg-light">

    <!-- Navbar Top -->
    <nav class="navbar navbar-dark bg-primary fixed-top">
        <div class="container-fluid">
            <span class="navbar-brand">Sistem Presensi Karyawan</span>
            <div class="d-flex align-items-center text-white">
                <img src="uploads/<?php echo $_SESSION['foto']; ?>" class="rounded-circle me-2" width="40" height="40" alt="Foto Profil">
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
            <a class="nav-link active" href="karyawan.php"><i class="fas fa-users"></i> Kelola Karyawan</a>
            <a class="nav-link" href="laporan.php"><i class="fas fa-file-alt"></i> Laporan Absensi</a>
            <a class="nav-link" href="riwayat.php"><i class="fas fa-history"></i> Riwayat Absensi</a>
            <a class="nav-link" href="izin.php"><i class="fas fa-envelope-open-text"></i> Kelola Request Izin</a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2 class="mb-4">Kelola Data Karyawan</h2>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success"><?php echo $_SESSION['message'];
                                                unset($_SESSION['message']); ?></div>
        <?php endif; ?>

        <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#formModal">
            <i class="fas fa-plus"></i> Tambah Karyawan
        </button>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Foto</th>
                                <th>NIP</th>
                                <th>Nama</th>
                                <th>Jabatan</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td><img src="uploads/<?php echo $row['foto']; ?>" width="50" class="rounded-circle" alt="Foto"></td>
                                    <td><?php echo $row['nip']; ?></td>
                                    <td><?php echo $row['nama']; ?></td>
                                    <td><?php echo $row['jabatan']; ?></td>
                                    <td><?php echo $row['email']; ?></td>
                                    <td><span class="badge bg-<?php echo $row['role'] == 'admin' ? 'danger' : 'secondary'; ?>"><?php echo ucfirst($row['role']); ?></span></td>
                                    <td>
                                        <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#formModal">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?hapus=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus data ini?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Form Tambah/Edit -->
    <div class="modal fade" id="formModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title"><?php echo $edit_data ? 'Edit' : 'Tambah'; ?> Karyawan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" value="<?php echo $edit_data['id'] ?? ''; ?>">
                        <div class="mb-3">
                            <label>NIP</label>
                            <input type="text" name="nip" class="form-control" value="<?php echo $edit_data['nip'] ?? ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Nama</label>
                            <input type="text" name="nama" class="form-control" value="<?php echo $edit_data['nama'] ?? ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Jabatan</label>
                            <input type="text" name="jabatan" class="form-control" value="<?php echo $edit_data['jabatan'] ?? ''; ?>">
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" value="<?php echo $edit_data['email'] ?? ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label>Role</label>
                            <select name="role" class="form-select">
                                <option value="karyawan" <?php echo ($edit_data['role'] ?? '') == 'karyawan' ? 'selected' : ''; ?>>Karyawan</option>
                                <option value="admin" <?php echo ($edit_data['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Password <?php echo $edit_data ? '(kosongkan jika tidak ubah)' : ''; ?></label>
                            <input type="password" name="password" class="form-control" <?php echo !$edit_data ? 'required' : ''; ?>>
                        </div>
                        <div class="mb-3">
                            <label>Foto Profil</label>
                            <input type="file" name="foto" class="form-control" accept="image/*">
                            <?php if ($edit_data && $edit_data['foto'] != 'default.jpg'): ?>
                                <img src="uploads/<?php echo $edit_data['foto']; ?>" width="100" class="mt-2 rounded" alt="Foto Saat Ini">
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Di bawah body -->
    <script src="assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Reset modal saat ditutup
        const modalEl = document.getElementById('formModal');
        modalEl.addEventListener('hidden.bs.modal', () => {
            modalEl.querySelector('form').reset();
            modalEl.querySelector('.modal-title').textContent = 'Tambah Karyawan';
        });
    </script>
</body>

<script src="assets/js/bootstrap.bundle.min.js"></script>

</html>