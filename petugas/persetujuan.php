<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Petugas dan admin bisa akses
isPetugasOrAdmin();

// Proses persetujuan/penolakan peminjaman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'proses') {
        $id_peminjaman = intval($_POST['id_peminjaman']);
        $status = $_POST['status']; // disetujui atau ditolak
        
        // Debug: Tampilkan data yang diterima
        error_log("Processing peminjaman: ID=$id_peminjaman, Status=$status");
        
        // Ambil data peminjaman
        $sql = "SELECT p.*, a.stok_tersedia FROM peminjaman p 
                JOIN alat a ON p.id_alat = a.id 
                WHERE p.id = ? AND p.status = 'pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_peminjaman);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $peminjaman = $result->fetch_assoc();
            
            // Mulai transaction
            $conn->begin_transaction();
            
            try {
                if ($status === 'disetujui') {
                    // Cek stok lagi untuk memastikan masih tersedia
                    if ($peminjaman['stok_tersedia'] >= $peminjaman['jumlah_pinjam']) {
                        // Update status peminjaman
                        $update_sql = "UPDATE peminjaman SET status = 'disetujui', id_petugas = ? WHERE id = ?";
                        $update_stmt = $conn->prepare($update_sql);
                        $update_stmt->bind_param("ii", $_SESSION['user_id'], $id_peminjaman);
                        
                        if (!$update_stmt->execute()) {
                            throw new Exception('Gagal update peminjaman: ' . $update_stmt->error);
                        }
                        
                        // Kurangi stok tersedia
                        $stok_baru = $peminjaman['stok_tersedia'] - $peminjaman['jumlah_pinjam'];
                        $stok_sql = "UPDATE alat SET stok_tersedia = ? WHERE id = ?";
                        $stok_stmt = $conn->prepare($stok_sql);
                        $stok_stmt->bind_param("ii", $stok_baru, $peminjaman['id_alat']);
                        
                        if (!$stok_stmt->execute()) {
                            throw new Exception('Gagal update stok: ' . $stok_stmt->error);
                        }
                        
                        $conn->commit();
                        $_SESSION['success'] = 'Peminjaman berhasil disetujui!';
                        error_log("Peminjaman $id_peminjaman berhasil disetujui");
                    } else {
                        throw new Exception('Stok tidak mencukupi untuk persetujuan ini.');
                    }
                } elseif ($status === 'ditolak') {
                    // Update status peminjaman
                    $update_sql = "UPDATE peminjaman SET status = 'ditolak', id_petugas = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("ii", $_SESSION['user_id'], $id_peminjaman);
                    
                    if (!$update_stmt->execute()) {
                        throw new Exception('Gagal update peminjaman: ' . $update_stmt->error);
                    }
                    
                    $conn->commit();
                    $_SESSION['success'] = 'Peminjaman berhasil ditolak!';
                    error_log("Peminjaman $id_peminjaman berhasil ditolak");
                }
                
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error'] = 'Gagal memproses peminjaman: ' . $e->getMessage();
                error_log("Error processing peminjaman: " . $e->getMessage());
            }
            
        } else {
            $_SESSION['error'] = 'Data peminjaman tidak ditemukan atau sudah diproses!';
            error_log("Peminjaman tidak ditemukan: ID=$id_peminjaman");
        }
        
        $stmt->close();
        header('Location: persetujuan.php');
        exit;
    }
}

// Ambil data peminjaman pending
$pending_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, u.email, a.nama_alat, a.kode_alat, k.nama_kategori 
                FROM peminjaman p 
                JOIN users u ON p.id_user = u.id 
                JOIN alat a ON p.id_alat = a.id 
                JOIN kategori k ON a.id_kategori = k.id 
                WHERE p.status = 'pending' 
                ORDER BY p.created_at ASC";
$pending_result = $conn->query($pending_sql);

// Ambil data semua peminjaman untuk riwayat
$filter_status = isset($_GET['filter']) ? $_GET['filter'] : '';

// Filter berdasarkan status jika ada
if (!empty($filter_status) && $filter_status !== 'all') {
    $riwayat_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, a.nama_alat, a.kode_alat, k.nama_kategori,
                    pet.nama_lengkap as nama_petugas
                    FROM peminjaman p 
                    JOIN users u ON p.id_user = u.id 
                    JOIN alat a ON p.id_alat = a.id 
                    JOIN kategori k ON a.id_kategori = k.id 
                    LEFT JOIN users pet ON p.id_petugas = pet.id 
                    WHERE p.status = ?
                    ORDER BY p.created_at DESC";
    $riwayat_stmt = $conn->prepare($riwayat_sql);
    $riwayat_stmt->bind_param("s", $filter_status);
    $riwayat_stmt->execute();
    $riwayat_result = $riwayat_stmt->get_result();
} else {
    $riwayat_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, a.nama_alat, a.kode_alat, k.nama_kategori,
                    pet.nama_lengkap as nama_petugas
                    FROM peminjaman p 
                    JOIN users u ON p.id_user = u.id 
                    JOIN alat a ON p.id_alat = a.id 
                    JOIN kategori k ON a.id_kategori = k.id 
                    LEFT JOIN users pet ON p.id_petugas = pet.id 
                    ORDER BY p.created_at DESC";
    $riwayat_result = $conn->query($riwayat_sql);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Peminjaman - Petugas</title>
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
        
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        
        .tab {
            padding: 10px 20px;
            cursor: pointer;
            border: none;
            background: none;
            font-size: 16px;
            border-bottom: 2px solid transparent;
        }
        
        .tab.active {
            border-bottom-color: #007bff;
            color: #007bff;
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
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
        
        .filter-section {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        
        .filter-section select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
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
        
        .badge-warning {
            background-color: #ffc107;
            color: #212529;
        }
        
        .badge-success {
            background-color: #28a745;
            color: white;
        }
        
        .badge-info {
            background-color: #17a2b8;
            color: white;
        }
        
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
        
        .pending-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background-color: #fff9e6;
            border-left: 4px solid #ffc107;
        }
        
        .pending-card h3 {
            margin-bottom: 15px;
            color: #333;
        }
        
        .pending-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .pending-info p {
            margin: 0;
            color: #666;
        }
        
        .pending-info strong {
            color: #333;
        }
        
        .actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-group textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            height: 60px;
            resize: vertical;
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
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            margin: 0;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Persetujuan Peminjaman</h1>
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
        
        <div class="tabs">
            <button class="tab active" onclick="showTab('pending')">Menunggu Persetujuan</button>
            <button class="tab" onclick="showTab('riwayat')">Riwayat Peminjaman</button>
        </div>
        
        <!-- Tab Menunggu Persetujuan -->
        <div id="pending" class="tab-content active">
            <h2>Peminjaman Menunggu Persetujuan</h2>
            
            <?php if ($pending_result->num_rows > 0): ?>
                <?php while ($row = $pending_result->fetch_assoc()): ?>
                    <div class="pending-card">
                        <h3><?php echo htmlspecialchars($row['kode_peminjaman']); ?></h3>
                        
                        <div class="pending-info">
                            <p><strong>Peminjam:</strong> <?php echo htmlspecialchars($row['nama_peminjam']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
                            <p><strong>Alat:</strong> <?php echo htmlspecialchars($row['nama_alat']); ?> (<?php echo htmlspecialchars($row['kode_alat']); ?>)</p>
                            <p><strong>Kategori:</strong> <?php echo htmlspecialchars($row['nama_kategori']); ?></p>
                            <p><strong>Jumlah:</strong> <?php echo $row['jumlah_pinjam']; ?></p>
                            <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></p>
                            <p><strong>Tanggal Kembali:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_kembali'])); ?></p>
                            <p><strong>Diajukan:</strong> <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></p>
                        </div>
                        
                        <?php if ($row['keterangan']): ?>
                            <p><strong>Keterangan:</strong> <?php echo htmlspecialchars($row['keterangan']); ?></p>
                        <?php endif; ?>
                        
                        <div class="actions">
                            <button onclick="openProsesModal(<?php echo $row['id']; ?>, 'disetujui')" 
                                    class="btn btn-success">✓ Setujui</button>
                            <button onclick="openProsesModal(<?php echo $row['id']; ?>, 'ditolak')" 
                                    class="btn btn-danger">✗ Tolak</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Tidak ada peminjaman yang menunggu persetujuan.</p>
            <?php endif; ?>
        </div>
        
        <!-- Tab Riwayat Peminjaman -->
        <div id="riwayat" class="tab-content">
            <div class="filter-section">
                <form method="GET" action="persetujuan.php">
                    <label for="filter">Filter Status:</label>
                    <select name="filter" id="filter" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Semua</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="disetujui" <?php echo $filter_status === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                        <option value="dikembalikan" <?php echo $filter_status === 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                        <option value="ditolak" <?php echo $filter_status === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </form>
            </div>
            
            <h2>Riwayat Semua Peminjaman</h2>
            
            <?php if ($riwayat_result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Peminjam</th>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Status</th>
                            <th>Diproses Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $riwayat_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['kode_peminjaman']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_peminjam']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
                                <td><?php echo $row['jumlah_pinjam']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-warning';
                                    $status_text = 'Pending';
                                    
                                    if ($row['status'] === 'disetujui') {
                                        $badge_class = 'badge-info';
                                        $status_text = 'Disetujui';
                                    } elseif ($row['status'] === 'dikembalikan') {
                                        $badge_class = 'badge-success';
                                        $status_text = 'Dikembalikan';
                                    } elseif ($row['status'] === 'ditolak') {
                                        $badge_class = 'badge-danger';
                                        $status_text = 'Ditolak';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['nama_petugas'] ? htmlspecialchars($row['nama_petugas']) : '-'; ?></td>
                                <td>
                                    <?php if ($row['status'] === 'disetujui'): ?>
                                        <span class="badge badge-info">Menunggu Pengajuan Pengembalian</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Belum ada data peminjaman.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Proses Peminjaman -->
    <div id="prosesModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('prosesModal')">&times;</span>
            <h2 id="modalTitle">Proses Peminjaman</h2>
            <form method="POST" action="persetujuan.php">
                <input type="hidden" name="action" value="proses">
                <input type="hidden" id="modalId" name="id_peminjaman">
                <input type="hidden" id="modalStatus" name="status">
                
                <p style="margin-bottom: 15px; color: #666;">Apakah Anda yakin ingin memproses peminjaman ini?</p>
                
                <button type="submit" class="btn btn-success" id="submitBtn">Proses</button>
                <button type="button" onclick="closeModal('prosesModal')" class="btn btn-danger">Batal</button>
            </form>
        </div>
    </div>
    
    <script>
        function showTab(tabName) {
            // Hide all tabs
            const tabs = document.querySelectorAll('.tab-content');
            tabs.forEach(tab => tab.classList.remove('active'));
            
            // Remove active class from all tab buttons
            const tabButtons = document.querySelectorAll('.tab');
            tabButtons.forEach(btn => btn.classList.remove('active'));
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.classList.add('active');
        }
        
        function openProsesModal(id, status) {
            document.getElementById('modalId').value = id;
            document.getElementById('modalStatus').value = status;
            
            const modalTitle = document.getElementById('modalTitle');
            const submitBtn = document.getElementById('submitBtn');
            
            if (status === 'disetujui') {
                modalTitle.textContent = 'Setujui Peminjaman';
                submitBtn.textContent = 'Setujui';
                submitBtn.className = 'btn btn-success';
            } else {
                modalTitle.textContent = 'Tolak Peminjaman';
                submitBtn.textContent = 'Tolak';
                submitBtn.className = 'btn btn-danger';
            }
            
            document.getElementById('prosesModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('prosesModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
