<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Hanya admin yang bisa akses
cekRole('admin');

// Proses CRUD users
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'tambah') {
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $email = trim($_POST['email']);
        $nomor_telepon = trim($_POST['nomor_telepon']);
        $role = $_POST['role'];
        $status = $_POST['status'];
        
        // Validasi
        if (empty($username) || empty($password) || empty($nama_lengkap) || empty($email) || empty($nomor_telepon)) {
            $_SESSION['error'] = 'Semua field harus diisi!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Format email tidak valid!';
        } elseif (!in_array($role, ['admin', 'petugas', 'peminjam'])) {
            $_SESSION['error'] = 'Role tidak valid!';
        } elseif (!in_array($status, ['aktif', 'nonaktif'])) {
            $_SESSION['error'] = 'Status tidak valid!';
        } else {
            // Cek username dan email sudah ada
            $cek_sql = "SELECT COUNT(*) as total FROM users WHERE username = ? OR email = ?";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("ss", $username, $email);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            $cek_data = $cek_result->fetch_assoc();
            
            if ($cek_data['total'] > 0) {
                $_SESSION['error'] = 'Username atau email sudah digunakan!';
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert user
                $sql = "INSERT INTO users (username, password, nama_lengkap, email, nomor_telepon, role, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sssssss", $username, $hashed_password, $nama_lengkap, $email, $nomor_telepon, $role, $status);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'User berhasil ditambahkan!';
                } else {
                    $_SESSION['error'] = 'Gagal menambahkan user: ' . $conn->error;
                }
                $stmt->close();
            }
            $cek_stmt->close();
        }
        header('Location: users.php');
        exit;
    }
    
    if ($_POST['action'] === 'edit') {
        $id = intval($_POST['id']);
        $username = trim($_POST['username']);
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $email = trim($_POST['email']);
        $nomor_telepon = trim($_POST['nomor_telepon']);
        $role = $_POST['role'];
        $status = $_POST['status'];
        $password = $_POST['password']; // bisa kosong
        
        // Validasi
        if (empty($username) || empty($nama_lengkap) || empty($email) || empty($nomor_telepon)) {
            $_SESSION['error'] = 'Semua field harus diisi!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'Format email tidak valid!';
        } elseif (!in_array($role, ['admin', 'petugas', 'peminjam'])) {
            $_SESSION['error'] = 'Role tidak valid!';
        } elseif (!in_array($status, ['aktif', 'nonaktif'])) {
            $_SESSION['error'] = 'Status tidak valid!';
        } else {
            // Cek username dan email sudah ada (kecuali user ini sendiri)
            $cek_sql = "SELECT COUNT(*) as total FROM users WHERE (username = ? OR email = ?) AND id != ?";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("ssi", $username, $email, $id);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            $cek_data = $cek_result->fetch_assoc();
            
            if ($cek_data['total'] > 0) {
                $_SESSION['error'] = 'Username atau email sudah digunakan!';
            } else {
                // Update user
                if (!empty($password)) {
                    // Update dengan password baru
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "UPDATE users SET username = ?, password = ?, nama_lengkap = ?, email = ?, nomor_telepon = ?, role = ?, status = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sssssssi", $username, $hashed_password, $nama_lengkap, $email, $nomor_telepon, $role, $status, $id);
                } else {
                    // Update tanpa password
                    $sql = "UPDATE users SET username = ?, nama_lengkap = ?, email = ?, nomor_telepon = ?, role = ?, status = ? WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ssssssi", $username, $nama_lengkap, $email, $nomor_telepon, $role, $status, $id);
                }
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'User berhasil diperbarui!';
                } else {
                    $_SESSION['error'] = 'Gagal memperbarui user: ' . $conn->error;
                }
                $stmt->close();
            }
            $cek_stmt->close();
        }
        header('Location: users.php');
        exit;
    }
    
    if ($_POST['action'] === 'hapus') {
        $id = intval($_POST['id']);
        
        // Cek apakah user yang akan dihapus bukan admin yang sedang login
        if ($id === $_SESSION['user_id']) {
            $_SESSION['error'] = 'Tidak bisa menghapus akun yang sedang digunakan!';
        } else {
            // Cek apakah user memiliki peminjaman aktif
            $cek_sql = "SELECT COUNT(*) as total FROM peminjaman WHERE id_user = ? AND status IN ('pending', 'disetujui')";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("i", $id);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            $cek_data = $cek_result->fetch_assoc();
            
            if ($cek_data['total'] > 0) {
                $_SESSION['error'] = 'User tidak bisa dihapus karena memiliki peminjaman aktif!';
            } else {
                // Hapus user
                $sql = "DELETE FROM users WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'User berhasil dihapus!';
                } else {
                    $_SESSION['error'] = 'Gagal menghapus user: ' . $conn->error;
                }
                $stmt->close();
            }
            $cek_stmt->close();
        }
        header('Location: users.php');
        exit;
    }
}

// Ambil data users
$users_sql = "SELECT id, username, nama_lengkap, email, nomor_telepon, role, status, created_at 
              FROM users 
              ORDER BY created_at DESC";
$users_result = $conn->query($users_sql);

// Filter berdasarkan role jika ada
$filter_role = isset($_GET['filter']) ? $_GET['filter'] : '';
if (!empty($filter_role) && $filter_role !== 'all') {
    $filtered_sql = "SELECT id, username, nama_lengkap, email, nomor_telepon, role, status, created_at 
                   FROM users 
                   WHERE role = ? 
                   ORDER BY created_at DESC";
    $filtered_stmt = $conn->prepare($filtered_sql);
    $filtered_stmt->bind_param("s", $filter_role);
    $filtered_stmt->execute();
    $users_result = $filtered_stmt->get_result();
}

// Statistik
$stat_sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN role = 'admin' THEN 1 END) as admin,
                COUNT(CASE WHEN role = 'petugas' THEN 1 END) as petugas,
                COUNT(CASE WHEN role = 'peminjam' THEN 1 END) as peminjam,
                COUNT(CASE WHEN status = 'aktif' THEN 1 END) as aktif,
                COUNT(CASE WHEN status = 'nonaktif' THEN 1 END) as nonaktif
             FROM users";
$stat_result = $conn->query($stat_sql);
$stats = $stat_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - Admin</title>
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
            max-width: 1400px;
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        .stat-card.orange {
            background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%);
        }
        
        .stat-card.red {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
        }
        
        .stat-card.blue {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
        }
        
        .stat-card.purple {
            background: linear-gradient(135deg, #9C27B0 0%, #7B1FA2 100%);
        }
        
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            margin: 0;
            opacity: 0.9;
        }
        
        .actions-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .filter-section {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-section select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
            margin-right: 5px;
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
        
        .badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .badge-admin {
            background-color: #dc3545;
            color: white;
        }
        
        .badge-petugas {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-peminjam {
            background-color: #28a745;
            color: white;
        }
        
        .badge-aktif {
            background-color: #28a745;
            color: white;
        }
        
        .badge-nonaktif {
            background-color: #6c757d;
            color: white;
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
            max-height: 90vh;
            overflow-y: auto;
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
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #007bff;
        }
        
        .form-group small {
            color: #666;
            font-size: 12px;
        }
        
        @media (max-width: 768px) {
            .actions-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-section {
                justify-content: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Manajemen User</h1>
            <a href="dashboard.php" class="btn btn-primary">← Dashboard</a>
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
        
        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card red">
                <h3><?php echo $stats['admin']; ?></h3>
                <p>Admin</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $stats['petugas']; ?></h3>
                <p>Petugas</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $stats['peminjam']; ?></h3>
                <p>Peminjam</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['aktif']; ?></h3>
                <p>Aktif</p>
            </div>
            <div class="stat-card purple">
                <h3><?php echo $stats['nonaktif']; ?></h3>
                <p>Nonaktif</p>
            </div>
        </div>
        
        <!-- Actions -->
        <div class="actions-section">
            <button onclick="openModal()" class="btn btn-primary">+ Tambah User</button>
            
            <div class="filter-section">
                <label for="filter">Filter Role:</label>
                <select name="filter" id="filter" onchange="this.form.submit()">
                    <option value="all" <?php echo $filter_role === 'all' ? 'selected' : ''; ?>>Semua Role</option>
                    <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="petugas" <?php echo $filter_role === 'petugas' ? 'selected' : ''; ?>>Petugas</option>
                    <option value="peminjam" <?php echo $filter_role === 'peminjam' ? 'selected' : ''; ?>>Peminjam</option>
                </select>
            </div>
        </div>
        
        <!-- Tabel Users -->
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>Email</th>
                    <th>No. Telepon</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tanggal Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users_result->num_rows > 0): ?>
                    <?php while ($row = $users_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_lengkap']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['nomor_telepon'] ?? '-'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $row['role']; ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?php echo $row['status']; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                            <td>
                                <button onclick="editModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['username']); ?>', '<?php echo htmlspecialchars($row['nama_lengkap']); ?>', '<?php echo htmlspecialchars($row['email']); ?>', '<?php echo htmlspecialchars($row['nomor_telepon']); ?>', '<?php echo $row['role']; ?>', '<?php echo $row['status']; ?>')" 
                                        class="btn btn-warning">Edit</button>
                                <?php if ($row['id'] !== $_SESSION['user_id']): ?>
                                    <button onclick="hapusModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['username']); ?>')" 
                                            class="btn btn-danger">Hapus</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 40px; color: #666;">
                            Tidak ada data user.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Modal Tambah/Edit User -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('userModal')">&times;</span>
            <h2 id="modalTitle">Tambah User</h2>
            <form method="POST" action="users.php" id="userForm">
                <input type="hidden" name="action" id="formAction" value="tambah">
                <input type="hidden" name="id" id="userId">
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" required>
                    <small>Username untuk login</small>
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required>
                    <small>Kosongkan jika tidak ingin mengubah password</small>
                </div>
                
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email *</label>
                    <input type="email" id="email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="nomor_telepon">Nomor Telepon *</label>
                    <input type="text" id="nomor_telepon" name="nomor_telepon" required>
                </div>
                
                <div class="form-group">
                    <label for="role">Role *</label>
                    <select id="role" name="role" required>
                        <option value="">-- Pilih Role --</option>
                        <option value="admin">Admin</option>
                        <option value="petugas">Petugas</option>
                        <option value="peminjam">Peminjam</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="status">Status *</label>
                    <select id="status" name="status" required>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-success" id="submitBtn">Simpan</button>
                <button type="button" onclick="closeModal('userModal')" class="btn btn-danger">Batal</button>
            </form>
        </div>
    </div>
    
    <!-- Modal Hapus User -->
    <div id="hapusModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('hapusModal')">&times;</span>
            <h2>Hapus User</h2>
            <p style="margin: 20px 0;">Apakah Anda yakin ingin menghapus user <strong id="hapusUsername"></strong>?</p>
            <p style="color: #dc3545; font-size: 14px;">⚠️ Tindakan ini tidak dapat dibatalkan!</p>
            
            <form method="POST" action="users.php">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" id="hapusId" name="id">
                
                <button type="submit" class="btn btn-danger">Hapus</button>
                <button type="button" onclick="closeModal('hapusModal')" class="btn btn-primary">Batal</button>
            </form>
        </div>
    </div>
    
    <script>
        function openModal(id = null, username = '', nama_lengkap = '', email = '', nomor_telepon = '', role = '', status = '') {
            const modal = document.getElementById('userModal');
            const form = document.getElementById('userForm');
            const title = document.getElementById('modalTitle');
            const submitBtn = document.getElementById('submitBtn');
            const passwordField = document.getElementById('password');
            
            if (id) {
                // Edit mode
                title.textContent = 'Edit User';
                submitBtn.textContent = 'Update';
                document.getElementById('formAction').value = 'edit';
                document.getElementById('userId').value = id;
                document.getElementById('username').value = username;
                document.getElementById('nama_lengkap').value = nama_lengkap;
                document.getElementById('email').value = email;
                document.getElementById('nomor_telepon').value = nomor_telepon;
                document.getElementById('role').value = role;
                document.getElementById('status').value = status;
                passwordField.required = false;
                passwordField.placeholder = 'Kosongkan jika tidak ingin mengubah password';
            } else {
                // Add mode
                title.textContent = 'Tambah User';
                submitBtn.textContent = 'Simpan';
                document.getElementById('formAction').value = 'tambah';
                document.getElementById('userId').value = '';
                form.reset();
                passwordField.required = true;
                passwordField.placeholder = '';
            }
            
            modal.style.display = 'block';
        }
        
        function editModal(id, username, nama_lengkap, email, nomor_telepon, role, status) {
            openModal(id, username, nama_lengkap, email, nomor_telepon, role, status);
        }
        
        function hapusModal(id, username) {
            document.getElementById('hapusId').value = id;
            document.getElementById('hapusUsername').textContent = username;
            document.getElementById('hapusModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const userModal = document.getElementById('userModal');
            const hapusModal = document.getElementById('hapusModal');
            
            if (event.target === userModal) {
                userModal.style.display = 'none';
            }
            if (event.target === hapusModal) {
                hapusModal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
