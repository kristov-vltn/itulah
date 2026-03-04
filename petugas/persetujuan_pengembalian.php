<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Petugas dan admin bisa akses
isPetugasOrAdmin();

// Proses persetujuan/penolakan pengembalian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'proses_pengembalian') {
        $id_pengajuan = intval($_POST['id_pengajuan']);
        $status = $_POST['status']; // disetujui atau ditolak
        $catatan_petugas = trim($_POST['catatan_petugas']);
        
        // Ambil data pengajuan pengembalian
        $sql = "SELECT pp.*, p.id_alat, p.jumlah_pinjam, p.kode_peminjaman, a.stok_tersedia 
                FROM pengajuan_pengembalian pp 
                JOIN peminjaman p ON pp.id_peminjaman = p.id 
                JOIN alat a ON p.id_alat = a.id 
                WHERE pp.id = ? AND pp.status = 'pending'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id_pengajuan);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $pengajuan = $result->fetch_assoc();
            
            // Mulai transaction
            $conn->begin_transaction();
            
            try {
                if ($status === 'disetujui') {
                    // Update status pengajuan pengembalian
                    $update_sql = "UPDATE pengajuan_pengembalian SET status = 'disetujui', id_petugas = ?, tanggal_proses = NOW(), catatan_petugas = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("isi", $_SESSION['user_id'], $catatan_petugas, $id_pengajuan);
                    
                    if (!$update_stmt->execute()) {
                        throw new Exception('Gagal update pengajuan pengembalian: ' . $update_stmt->error);
                    }
                    
                    // Update status peminjaman menjadi dikembalikan
                    $peminjaman_sql = "UPDATE peminjaman SET status = 'dikembalikan', tanggal_pengembalian = CURDATE(), id_petugas = ? WHERE id = ?";
                    $peminjaman_stmt = $conn->prepare($peminjaman_sql);
                    $peminjaman_stmt->bind_param("ii", $_SESSION['user_id'], $pengajuan['id_peminjaman']);
                    
                    if (!$peminjaman_stmt->execute()) {
                        throw new Exception('Gagal update peminjaman: ' . $peminjaman_stmt->error);
                    }
                    
                    // Kembalikan stok tersedia
                    $stok_baru = $pengajuan['stok_tersedia'] + $pengajuan['jumlah_pinjam'];
                    $stok_sql = "UPDATE alat SET stok_tersedia = ? WHERE id = ?";
                    $stok_stmt = $conn->prepare($stok_sql);
                    $stok_stmt->bind_param("ii", $stok_baru, $pengajuan['id_alat']);
                    
                    if (!$stok_stmt->execute()) {
                        throw new Exception('Gagal update stok: ' . $stok_stmt->error);
                    }
                    
                    // Insert ke detail peminjaman untuk tracking
                    $detail_sql = "INSERT INTO detail_peminjaman (id_peminjaman, id_alat, jumlah, kondisi_pinjam, kondisi_kembali, catatan) 
                                   VALUES (?, ?, ?, 'baik', ?, ?)";
                    $detail_stmt = $conn->prepare($detail_sql);
                    $detail_stmt->bind_param("iiiss", $pengajuan['id_peminjaman'], $pengajuan['id_alat'], $pengajuan['jumlah_pinjam'], $pengajuan['kondisi_sekarang'], $catatan_petugas);
                    
                    if (!$detail_stmt->execute()) {
                        throw new Exception('Gagal insert detail peminjaman: ' . $detail_stmt->error);
                    }
                    
                    $conn->commit();
                    $_SESSION['success'] = 'Pengembalian disetujui! Alat telah dikembalikan.';
                    
                } elseif ($status === 'ditolak') {
                    // Update status pengajuan pengembalian
                    $update_sql = "UPDATE pengajuan_pengembalian SET status = 'ditolak', id_petugas = ?, tanggal_proses = NOW(), catatan_petugas = ? WHERE id = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("isi", $_SESSION['user_id'], $catatan_petugas, $id_pengajuan);
                    
                    if (!$update_stmt->execute()) {
                        throw new Exception('Gagal update pengajuan pengembalian: ' . $update_stmt->error);
                    }
                    
                    $conn->commit();
                    $_SESSION['success'] = 'Pengajuan pengembalian ditolak!';
                }
                
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error'] = 'Gagal memproses pengembalian: ' . $e->getMessage();
            }
            
        } else {
            $_SESSION['error'] = 'Data pengajuan tidak ditemukan atau sudah diproses!';
        }
        
        $stmt->close();
        header('Location: persetujuan_pengembalian.php');
        exit;
    }
}

// Ambil data pengajuan pengembalian pending
$pending_sql = "SELECT pp.*, u.nama_lengkap as nama_peminjam, u.email, a.nama_alat, a.kode_alat, k.nama_kategori,
               p.tanggal_pinjam, p.tanggal_kembali, p.kode_peminjaman, p.jumlah_pinjam
               FROM pengajuan_pengembalian pp 
               JOIN peminjaman p ON pp.id_peminjaman = p.id 
               JOIN users u ON pp.id_user = u.id 
               JOIN alat a ON p.id_alat = a.id 
               JOIN kategori k ON a.id_kategori = k.id 
               WHERE pp.status = 'pending' 
               ORDER BY pp.created_at ASC";
$pending_result = $conn->query($pending_sql);

// Ambil riwayat pengajuan pengembalian
$riwayat_sql = "SELECT pp.*, u.nama_lengkap as nama_peminjam, a.nama_alat, a.kode_alat,
               p.kode_peminjaman, pet.nama_lengkap as nama_petugas
               FROM pengajuan_pengembalian pp 
               JOIN peminjaman p ON pp.id_peminjaman = p.id 
               JOIN users u ON pp.id_user = u.id 
               JOIN alat a ON p.id_alat = a.id 
               LEFT JOIN users pet ON pp.id_petugas = pet.id 
               ORDER BY pp.created_at DESC";
$riwayat_result = $conn->query($riwayat_sql);

// Filter berdasarkan status jika ada
$filter_status = isset($_GET['filter']) ? $_GET['filter'] : '';
if (!empty($filter_status) && $filter_status !== 'all') {
    $filtered_sql = "SELECT pp.*, u.nama_lengkap as nama_peminjam, a.nama_alat, a.kode_alat,
                   p.kode_peminjaman, pet.nama_lengkap as nama_petugas
                   FROM pengajuan_pengembalian pp 
                   JOIN peminjaman p ON pp.id_peminjaman = p.id 
                   JOIN users u ON pp.id_user = u.id 
                   JOIN alat a ON p.id_alat = a.id 
                   LEFT JOIN users pet ON pp.id_petugas = pet.id 
                   WHERE pp.status = ?
                   ORDER BY pp.created_at DESC";
    $filtered_stmt = $conn->prepare($filtered_sql);
    $filtered_stmt->bind_param("s", $filter_status);
    $filtered_stmt->execute();
    $riwayat_result = $filtered_stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Persetujuan Pengembalian - Petugas</title>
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
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .filter-section select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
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
        
        .pengajuan-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background-color: #f9f9f9;
            border-left: 4px solid #ffc107;
        }
        
        .pengajuan-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .pengajuan-info p {
            margin: 0;
            color: #666;
        }
        
        .pengajuan-info strong {
            color: #333;
        }
        
        .actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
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
        
        .kondisi-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
            margin-left: 10px;
        }
        
        .kondisi-baik {
            background-color: #28a745;
            color: white;
        }
        
        .kondisi-rusak {
            background-color: #dc3545;
            color: white;
        }
        
        .kondisi-hilang {
            background-color: #6c757d;
            color: white;
        }
        
        @media (max-width: 768px) {
            .pengajuan-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Persetujuan Pengembalian</h1>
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
            <button class="tab" onclick="showTab('riwayat')">Riwayat Pengembalian</button>
        </div>
        
        <!-- Tab Menunggu Persetujuan -->
        <div id="pending" class="tab-content active">
            <h2>Pengajuan Pengembalian Menunggu Persetujuan</h2>
            
            <?php if ($pending_result->num_rows > 0): ?>
                <?php while ($row = $pending_result->fetch_assoc()): ?>
                    <div class="pengajuan-card">
                        <h3><?php echo htmlspecialchars($row['kode_peminjaman']); ?></h3>
                        
                        <div class="pengajuan-info">
                            <p><strong>Peminjam:</strong> <?php echo htmlspecialchars($row['nama_peminjam']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
                            <p><strong>Alat:</strong> <?php echo htmlspecialchars($row['nama_alat']); ?> (<?php echo htmlspecialchars($row['kode_alat']); ?>)</p>
                            <p><strong>Kategori:</strong> <?php echo htmlspecialchars($row['nama_kategori']); ?></p>
                            <p><strong>Jumlah:</strong> <?php echo $row['jumlah_pinjam']; ?></p>
                            <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></p>
                            <p><strong>Harus Kembali:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_kembali'])); ?></p>
                            <p><strong>Kondisi Saat Ini:</strong> 
                                <?php echo htmlspecialchars($row['kondisi_sekarang']); ?>
                                <?php
                                $kondisi_class = 'kondisi-baik';
                                if ($row['kondisi_sekarang'] === 'rusak_ringan' || $row['kondisi_sekarang'] === 'rusak_berat') {
                                    $kondisi_class = 'kondisi-rusak';
                                } elseif ($row['kondisi_sekarang'] === 'hilang') {
                                    $kondisi_class = 'kondisi-hilang';
                                }
                                ?>
                                <span class="kondisi-badge <?php echo $kondisi_class; ?>">
                                    <?php echo ucfirst($row['kondisi_sekarang']); ?>
                                </span>
                            </p>
                            <p><strong>Alasan:</strong> <?php echo htmlspecialchars($row['alasan']); ?></p>
                            <p><strong>Diajukan:</strong> <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></p>
                        </div>
                        
                        <div class="actions">
                            <button onclick="openModal(<?php echo $row['id']; ?>, 'disetujui')" 
                                    class="btn btn-success">✓ Setujui Pengembalian</button>
                            <button onclick="openModal(<?php echo $row['id']; ?>, 'ditolak')" 
                                    class="btn btn-danger">✗ Tolak Pengembalian</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Tidak ada pengajuan pengembalian yang menunggu persetujuan.</p>
            <?php endif; ?>
        </div>
        
        <!-- Tab Riwayat Pengembalian -->
        <div id="riwayat" class="tab-content">
            <div class="filter-section">
                <form method="GET" action="persetujuan_pengembalian.php">
                    <label for="filter">Filter Status:</label>
                    <select name="filter" id="filter" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="disetujui" <?php echo $filter_status === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                        <option value="ditolak" <?php echo $filter_status === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </form>
            </div>
            
            <h2>Riwayat Pengajuan Pengembalian</h2>
            
            <?php if ($riwayat_result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode Peminjaman</th>
                            <th>Peminjam</th>
                            <th>Alat</th>
                            <th>Kondisi</th>
                            <th>Alasan</th>
                            <th>Tanggal Ajuan</th>
                            <th>Status</th>
                            <th>Diproses Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $riwayat_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['kode_peminjaman'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_peminjam']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
                                <td>
                                    <?php
                                    $kondisi_class = 'kondisi-baik';
                                    if ($row['kondisi_sekarang'] === 'rusak_ringan' || $row['kondisi_sekarang'] === 'rusak_berat') {
                                        $kondisi_class = 'kondisi-rusak';
                                    } elseif ($row['kondisi_sekarang'] === 'hilang') {
                                        $kondisi_class = 'kondisi-hilang';
                                    }
                                    ?>
                                    <span class="kondisi-badge <?php echo $kondisi_class; ?>">
                                        <?php echo ucfirst($row['kondisi_sekarang']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars(substr($row['alasan'], 0, 50)) . (strlen($row['alasan']) > 50 ? '...' : ''); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <?php
                                    $badge_class = 'badge-warning';
                                    $status_text = 'Pending';
                                    
                                    if ($row['status'] === 'disetujui') {
                                        $badge_class = 'badge-success';
                                        $status_text = 'Disetujui';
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
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Belum ada riwayat pengajuan pengembalian.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Proses Pengembalian -->
    <div id="prosesModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('prosesModal')">&times;</span>
            <h2 id="modalTitle">Proses Pengembalian</h2>
            <form method="POST" action="persetujuan_pengembalian.php">
                <input type="hidden" name="action" value="proses_pengembalian">
                <input type="hidden" id="modalId" name="id_pengajuan">
                <input type="hidden" id="modalStatus" name="status">
                
                <div class="form-group">
                    <label for="catatan_petugas">Catatan (Opsional)</label>
                    <textarea id="catatan_petugas" name="catatan_petugas" placeholder="Tambahkan catatan untuk peminjam..."></textarea>
                </div>
                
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
        
        function openModal(id, status) {
            document.getElementById('modalId').value = id;
            document.getElementById('modalStatus').value = status;
            
            const modalTitle = document.getElementById('modalTitle');
            const submitBtn = document.getElementById('submitBtn');
            
            if (status === 'disetujui') {
                modalTitle.textContent = 'Setujui Pengembalian';
                submitBtn.textContent = 'Setujui';
                submitBtn.className = 'btn btn-success';
            } else {
                modalTitle.textContent = 'Tolak Pengembalian';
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
