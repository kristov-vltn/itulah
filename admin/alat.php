<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Hanya admin yang bisa akses
isAdmin();

// Proses tambah alat
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'tambah') {
        $kode_alat = trim($_POST['kode_alat']);
        $nama_alat = trim($_POST['nama_alat']);
        $id_kategori = intval($_POST['id_kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        $stok = intval($_POST['stok']);
        $kondisi = $_POST['kondisi'];
        
        // Validasi
        if (empty($kode_alat) || empty($nama_alat) || $stok < 0) {
            $_SESSION['error'] = 'Data tidak lengkap atau tidak valid!';
        } else {
            // Cek kode alat sudah ada
            $cek_sql = "SELECT id FROM alat WHERE kode_alat = ?";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("s", $kode_alat);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            
            if ($cek_result->num_rows > 0) {
                $_SESSION['error'] = 'Kode alat sudah digunakan!';
            } else {
                // Insert alat baru
                $sql = "INSERT INTO alat (kode_alat, nama_alat, id_kategori, deskripsi, stok, stok_tersedia, kondisi) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssisiis", $kode_alat, $nama_alat, $id_kategori, $deskripsi, $stok, $stok, $kondisi);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'Alat berhasil ditambahkan!';
                } else {
                    $_SESSION['error'] = 'Gagal menambahkan alat: ' . $conn->error;
                }
                $stmt->close();
            }
            $cek_stmt->close();
        }
        header('Location: alat.php');
        exit;
    }
    
    // Proses edit alat
    if ($_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $kode_alat = trim($_POST['kode_alat']);
        $nama_alat = trim($_POST['nama_alat']);
        $id_kategori = intval($_POST['id_kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        $stok = intval($_POST['stok']);
        $kondisi = $_POST['kondisi'];
        
        // Validasi
        if (empty($kode_alat) || empty($nama_alat) || $stok < 0) {
            $_SESSION['error'] = 'Data tidak lengkap atau tidak valid!';
        } else {
            // Cek kode alat sudah ada (kecuali data ini sendiri)
            $cek_sql = "SELECT id FROM alat WHERE kode_alat = ? AND id != ?";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("si", $kode_alat, $id);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            
            if ($cek_result->num_rows > 0) {
                $_SESSION['error'] = 'Kode alat sudah digunakan!';
            } else {
                // Update alat
                $sql = "UPDATE alat SET kode_alat = ?, nama_alat = ?, id_kategori = ?, deskripsi = ?, 
                        stok = ?, kondisi = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssisii", $kode_alat, $nama_alat, $id_kategori, $deskripsi, $stok, $kondisi, $id);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'Alat berhasil diperbarui!';
                } else {
                    $_SESSION['error'] = 'Gagal memperbarui alat: ' . $conn->error;
                }
                $stmt->close();
            }
            $cek_stmt->close();
        }
        header('Location: alat.php');
        exit;
    }
}

// Proses hapus alat
if (isset($_GET['action']) && $_GET['action'] === 'hapus' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Cek apakah alat sedang dipinjam
    $cek_sql = "SELECT COUNT(*) as total FROM peminjaman WHERE id_alat = ? AND status IN ('pending', 'disetujui')";
    $cek_stmt = $conn->prepare($cek_sql);
    $cek_stmt->bind_param("i", $id);
    $cek_stmt->execute();
    $cek_result = $cek_stmt->get_result();
    $cek_data = $cek_result->fetch_assoc();
    
    if ($cek_data['total'] > 0) {
        $_SESSION['error'] = 'Alat tidak dapat dihapus karena sedang dipinjam!';
    } else {
        // Hapus alat
        $sql = "DELETE FROM alat WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $_SESSION['success'] = 'Alat berhasil dihapus!';
        } else {
            $_SESSION['error'] = 'Gagal menghapus alat: ' . $conn->error;
        }
        $stmt->close();
    }
    $cek_stmt->close();
    header('Location: alat.php');
    exit;
}

// Ambil data alat
$alat_sql = "SELECT a.*, k.nama_kategori FROM alat a 
             JOIN kategori k ON a.id_kategori = k.id 
             ORDER BY a.nama_alat ASC";
$alat_result = $conn->query($alat_sql);

// Ambil data kategori untuk dropdown
$kategori_sql = "SELECT * FROM kategori ORDER BY nama_kategori ASC";
$kategori_result = $conn->query($kategori_sql);

// Ambil data alat untuk edit (jika ada parameter edit)
$edit_alat = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $edit_id = intval($_GET['id']);
    $edit_sql = "SELECT * FROM alat WHERE id = ?";
    $edit_stmt = $conn->prepare($edit_sql);
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_result = $edit_stmt->get_result();
    $edit_alat = $edit_result->fetch_assoc();
    $edit_stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Alat - Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
        
        .header h1 {
            color: #333;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }
        
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        
        .btn-success {
            background-color: #28a745;
            color: white;
        }
        
        .btn-warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.8;
        }
        
        .alert {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group textarea {
            height: 80px;
            resize: vertical;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
        }
        
        .table tr:hover {
            background-color: #f5f5f5;
        }
        
        .actions {
            display: flex;
            gap: 5px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: black;
        }
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-success {
            background-color: #28a745;
            color: white;
        }
        
        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Manajemen Alat</h1>
            <div>
                <a href="dashboard.php" class="btn btn-primary">← Dashboard</a>
                <button onclick="openModal('tambahModal')" class="btn btn-success">+ Tambah Alat</button>
            </div>
        </div>
        
        <?php
        if (isset($_SESSION['error'])) {
            echo '<div class="alert alert-error">' . $_SESSION['error'] . '</div>';
            unset($_SESSION['error']);
        }
        
        if (isset($_SESSION['success'])) {
            echo '<div class="alert alert-success">' . $_SESSION['success'] . '</div>';
            unset($_SESSION['success']);
        }
        ?>
        
        <table class="table">
            <thead>
                <tr>
                    <th>Kode Alat</th>
                    <th>Nama Alat</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Tersedia</th>
                    <th>Kondisi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($alat_result->num_rows > 0): ?>
                    <?php while ($row = $alat_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['kode_alat']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                            <td><?php echo $row['stok']; ?></td>
                            <td><?php echo $row['stok_tersedia']; ?></td>
                            <td>
                                <?php
                                $badge_class = 'badge-success';
                                if ($row['kondisi'] === 'rusak_ringan') $badge_class = 'badge-warning';
                                if ($row['kondisi'] === 'rusak_berat') $badge_class = 'badge-danger';
                                ?>
                                <span class="badge <?php echo $badge_class; ?>">
                                    <?php echo ucfirst($row['kondisi']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-warning">Edit</a>
                                    <a href="?action=hapus&id=<?php echo $row['id']; ?>" 
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus alat ini?')" 
                                       class="btn btn-danger">Hapus</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Belum ada data alat</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Modal Tambah Alat -->
    <div id="tambahModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('tambahModal')">&times;</span>
            <h2>Tambah Alat Baru</h2>
            <form method="POST" action="alat.php">
                <input type="hidden" name="action" value="tambah">
                
                <div class="form-group">
                    <label for="kode_alat">Kode Alat</label>
                    <input type="text" id="kode_alat" name="kode_alat" required>
                </div>
                
                <div class="form-group">
                    <label for="nama_alat">Nama Alat</label>
                    <input type="text" id="nama_alat" name="nama_alat" required>
                </div>
                
                <div class="form-group">
                    <label for="id_kategori">Kategori</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php while ($kategori = $kategori_result->fetch_assoc()): ?>
                            <option value="<?php echo $kategori['id']; ?>">
                                <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="stok">Stok</label>
                    <input type="number" id="stok" name="stok" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="kondisi">Kondisi</label>
                    <select id="kondisi" name="kondisi" required>
                        <option value="baik">Baik</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-success">Simpan</button>
                <button type="button" onclick="closeModal('tambahModal')" class="btn btn-danger">Batal</button>
            </form>
        </div>
    </div>
    
    <!-- Modal Edit Alat -->
    <?php if ($edit_alat): ?>
        <div id="editModal" class="modal" style="display: block;">
            <div class="modal-content">
                <span class="close" onclick="closeModal('editModal')">&times;</span>
                <h2>Edit Alat</h2>
                <form method="POST" action="alat.php">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?php echo $edit_alat['id']; ?>">
                    
                    <div class="form-group">
                        <label for="edit_kode_alat">Kode Alat</label>
                        <input type="text" id="edit_kode_alat" name="kode_alat" 
                               value="<?php echo htmlspecialchars($edit_alat['kode_alat']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_nama_alat">Nama Alat</label>
                        <input type="text" id="edit_nama_alat" name="nama_alat" 
                               value="<?php echo htmlspecialchars($edit_alat['nama_alat']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_id_kategori">Kategori</label>
                        <select id="edit_id_kategori" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php 
                            // Reset pointer kategori result
                            $kategori_result->data_seek(0);
                            while ($kategori = $kategori_result->fetch_assoc()): 
                                $selected = $kategori['id'] == $edit_alat['id_kategori'] ? 'selected' : '';
                            ?>
                                <option value="<?php echo $kategori['id']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_deskripsi">Deskripsi</label>
                        <textarea id="edit_deskripsi" name="deskripsi"><?php echo htmlspecialchars($edit_alat['deskripsi']); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_stok">Stok</label>
                        <input type="number" id="edit_stok" name="stok" 
                               value="<?php echo $edit_alat['stok']; ?>" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_kondisi">Kondisi</label>
                        <select id="edit_kondisi" name="kondisi" required>
                            <option value="baik" <?php echo $edit_alat['kondisi'] === 'baik' ? 'selected' : ''; ?>>Baik</option>
                            <option value="rusak_ringan" <?php echo $edit_alat['kondisi'] === 'rusak_ringan' ? 'selected' : ''; ?>>Rusak Ringan</option>
                            <option value="rusak_berat" <?php echo $edit_alat['kondisi'] === 'rusak_berat' ? 'selected' : ''; ?>>Rusak Berat</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Update</button>
                    <a href="alat.php" class="btn btn-danger">Batal</a>
                </form>
            </div>
        </div>
    <?php endif; ?>
    
    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            }
        }
    </script>
</body>
</html>
