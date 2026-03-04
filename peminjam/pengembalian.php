<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Hanya peminjam yang bisa akses
cekRole('peminjam');

// Proses ajukan pengembalian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'ajukan_pengembalian') {
        $id_peminjaman = intval($_POST['id_peminjaman']);
        $alasan = trim($_POST['alasan']);
        $kondisi_sekarang = $_POST['kondisi_sekarang'];
        
        // Validasi
        if (empty($id_peminjaman) || empty($alasan) || empty($kondisi_sekarang)) {
            $_SESSION['error'] = 'Data tidak lengkap!';
        } else {
            // Cek apakah peminjaman milik user dan status disetujui
            $cek_sql = "SELECT p.*, a.nama_alat FROM peminjaman p 
                       JOIN alat a ON p.id_alat = a.id 
                       WHERE p.id = ? AND p.id_user = ? AND p.status = 'disetujui'";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("ii", $id_peminjaman, $_SESSION['user_id']);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            
            if ($cek_result->num_rows === 1) {
                $peminjaman = $cek_result->fetch_assoc();
                
                // Cek apakah sudah ada pengajuan pengembalian
                $cek_ajuan_sql = "SELECT COUNT(*) as total FROM pengajuan_pengembalian 
                                   WHERE id_peminjaman = ? AND status = 'pending'";
                $cek_ajuan_stmt = $conn->prepare($cek_ajuan_sql);
                $cek_ajuan_stmt->bind_param("i", $id_peminjaman);
                $cek_ajuan_stmt->execute();
                $cek_ajuan_result = $cek_ajuan_stmt->get_result();
                $sudah_ajukan = $cek_ajuan_result->fetch_assoc();
                
                if ($sudah_ajukan['total'] > 0) {
                    $_SESSION['error'] = 'Anda sudah mengajukan pengembalian untuk peminjaman ini!';
                } else {
                    // Insert pengajuan pengembalian
                    $sql = "INSERT INTO pengajuan_pengembalian (id_peminjaman, id_user, alasan, kondisi_sekarang, status) 
                            VALUES (?, ?, ?, ?, 'pending')";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("iiss", $id_peminjaman, $_SESSION['user_id'], $alasan, $kondisi_sekarang);
                    
                    if ($stmt->execute()) {
                        $_SESSION['success'] = 'Pengajuan pengembalian berhasil dikirim!';
                    } else {
                        $_SESSION['error'] = 'Gagal mengajukan pengembalian: ' . $conn->error;
                    }
                    $stmt->close();
                }
                $cek_ajuan_stmt->close();
            } else {
                $_SESSION['error'] = 'Data peminjaman tidak valid atau tidak bisa dikembalikan!';
            }
            $cek_stmt->close();
        }
        header('Location: pengembalian.php');
        exit;
    }
}

// Ambil data peminjaman yang sedang dipinjam
$peminjaman_sql = "SELECT p.*, a.nama_alat, a.kode_alat, k.nama_kategori,
                   pp.status as status_pengajuan, pp.alasan, pp.kondisi_sekarang,
                   pp.created_at as tanggal_ajuan_pengembalian
                   FROM peminjaman p 
                   JOIN alat a ON p.id_alat = a.id 
                   JOIN kategori k ON a.id_kategori = k.id 
                   LEFT JOIN pengajuan_pengembalian pp ON p.id = pp.id_peminjaman 
                   WHERE p.id_user = ? AND p.status = 'disetujui'
                   ORDER BY p.tanggal_kembali ASC";
$peminjaman_stmt = $conn->prepare($peminjaman_sql);
$peminjaman_stmt->bind_param("i", $_SESSION['user_id']);
$peminjaman_stmt->execute();
$peminjaman_result = $peminjaman_stmt->get_result();

// Ambil riwayat pengajuan pengembalian
$riwayat_sql = "SELECT pp.*, p.kode_peminjaman, a.nama_alat, a.kode_alat,
                 pet.nama_lengkap as nama_petugas, pp.tanggal_proses, pp.catatan_petugas
                 FROM pengajuan_pengembalian pp 
                 JOIN peminjaman p ON pp.id_peminjaman = p.id 
                 JOIN alat a ON p.id_alat = a.id 
                 LEFT JOIN users pet ON pp.id_petugas = pet.id 
                 WHERE pp.id_user = ? 
                 ORDER BY pp.created_at DESC";
$riwayat_stmt = $conn->prepare($riwayat_sql);
$riwayat_stmt->bind_param("i", $_SESSION['user_id']);
$riwayat_stmt->execute();
$riwayat_result = $riwayat_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Pengembalian - Peminjam</title>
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
        
        .peminjaman-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            background-color: #f9f9f9;
        }
        
        .peminjaman-card.terlambat {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        
        .peminjaman-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .peminjaman-info p {
            margin: 0;
            color: #666;
        }
        
        .peminjaman-info strong {
            color: #333;
        }
        
        .actions {
            margin-top: 15px;
            display: flex;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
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
        
        .terlambat-text {
            color: #dc3545;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .peminjaman-info {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Ajukan Pengembalian Alat</h1>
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
            <button class="tab active" onclick="showTab('ajukan')">Ajukan Pengembalian</button>
            <button class="tab" onclick="showTab('riwayat')">Riwayat Pengembalian</button>
        </div>
        
        <!-- Tab Ajukan Pengembalian -->
        <div id="ajukan" class="tab-content active">
            <h2>Alat yang Sedang Dipinjam</h2>
            
            <?php if ($peminjaman_result->num_rows > 0): ?>
                <?php while ($row = $peminjaman_result->fetch_assoc()): ?>
                    <?php 
                    $terlambat = strtotime($row['tanggal_kembali']) < strtotime(date('Y-m-d'));
                    $card_class = $terlambat ? 'peminjaman-card terlambat' : 'peminjaman-card';
                    ?>
                    
                    <div class="<?php echo $card_class; ?>">
                        <h3><?php echo htmlspecialchars($row['kode_peminjaman']); ?></h3>
                        
                        <div class="peminjaman-info">
                            <p><strong>Alat:</strong> <?php echo htmlspecialchars($row['nama_alat']); ?> (<?php echo htmlspecialchars($row['kode_alat']); ?>)</p>
                            <p><strong>Kategori:</strong> <?php echo htmlspecialchars($row['nama_kategori']); ?></p>
                            <p><strong>Jumlah:</strong> <?php echo $row['jumlah_pinjam']; ?></p>
                            <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></p>
                            <p><strong>Harus Kembali:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_kembali'])); ?></p>
                            <?php if ($terlambat): ?>
                                <p class="terlambat-text">Terlambat: <?php echo floor((strtotime(date('Y-m-d')) - strtotime($row['tanggal_kembali'])) / (60 * 60 * 24)); ?> hari</p>
                            <?php endif; ?>
                            <?php if ($row['status_pengajuan'] === 'pending'): ?>
                                <p><strong>Status Ajuan:</strong> <span class="badge badge-warning">Menunggu Persetujuan</span></p>
                            <?php elseif ($row['status_pengajuan'] === 'disetujui'): ?>
                                <p><strong>Status Ajuan:</strong> <span class="badge badge-success">Disetujui</span></p>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($row['status_pengajuan'] !== 'pending'): ?>
                            <div class="actions">
                                <button onclick="openModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama_alat']); ?>')" 
                                        class="btn btn-success">Ajukan Pengembalian</button>
                            </div>
                        <?php else: ?>
                            <div class="actions">
                                <button disabled class="btn btn-warning" title="Sudah mengajukan pengembalian">Sedang Diproses</button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 40px;">Tidak ada alat yang sedang dipinjam.</p>
            <?php endif; ?>
        </div>
        
        <!-- Tab Riwayat Pengembalian -->
        <div id="riwayat" class="tab-content">
            <h2>Riwayat Ajukan Pengembalian</h2>
            
            <?php if ($riwayat_result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode Peminjaman</th>
                            <th>Alat</th>
                            <th>Alasan</th>
                            <th>Tanggal Ajuan</th>
                            <th>Status</th>
                            <th>Diproses Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $riwayat_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['kode_peminjaman']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
                                <td><?php echo htmlspecialchars($row['alasan']); ?></td>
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
                <p style="text-align: center; color: #666; padding: 40px;">Belum ada riwayat pengajuan pengembalian.</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Ajukan Pengembalian -->
    <div id="pengembalianModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('pengembalianModal')">&times;</span>
            <h2>Ajukan Pengembalian Alat</h2>
            <p style="margin-bottom: 15px; color: #666;">Alat: <strong id="modalAlat"></strong></p>
            
            <form method="POST" action="pengembalian.php">
                <input type="hidden" name="action" value="ajukan_pengembalian">
                <input type="hidden" id="modalId" name="id_peminjaman">
                
                <div class="form-group">
                    <label for="kondisi_sekarang">Kondisi Alat Saat Ini</label>
                    <select id="kondisi_sekarang" name="kondisi_sekarang" required>
                        <option value="">-- Pilih Kondisi --</option>
                        <option value="baik">Baik</option>
                        <option value="rusak_ringan">Rusak Ringan</option>
                        <option value="rusak_berat">Rusak Berat</option>
                        <option value="hilang">Hilang</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="alasan">Alasan Pengembalian</label>
                    <textarea id="alasan" name="alasan" required placeholder="Jelaskan alasan pengembalian alat..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-success">Ajukan Pengembalian</button>
                <button type="button" onclick="closeModal('pengembalianModal')" class="btn btn-danger">Batal</button>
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
        
        function openModal(id, namaAlat) {
            document.getElementById('modalId').value = id;
            document.getElementById('modalAlat').textContent = namaAlat;
            document.getElementById('pengembalianModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('pengembalianModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
