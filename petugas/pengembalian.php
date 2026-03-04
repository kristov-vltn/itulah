<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Petugas dan admin bisa akses
isPetugasOrAdmin();

// Redirect ke halaman persetujuan pengembalian yang baru
header('Location: persetujuan_pengembalian.php');
exit;

// NOTE: Halaman ini sudah tidak digunakan lagi
// Proses pengembalian sekarang melalui pengajuan dari peminjam
// Petugas hanya bisa menyetujui/menolak pengajuan pengembalian

// Ambil data peminjaman yang disetujui (belum dikembalikan)
$aktif_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, u.email, a.nama_alat, a.kode_alat, k.nama_kategori 
              FROM peminjaman p 
              JOIN users u ON p.id_user = u.id 
              JOIN alat a ON p.id_alat = a.id 
              JOIN kategori k ON a.id_kategori = k.id 
              WHERE p.status = 'disetujui' 
              ORDER BY p.tanggal_kembali ASC";
$aktif_result = $conn->query($aktif_sql);

// Ambil data peminjaman untuk proses spesifik (jika ada parameter id)
$proses_peminjaman = null;
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $proses_id = intval($_GET['id']);
    $proses_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, u.email, a.nama_alat, a.kode_alat, k.nama_kategori 
                   FROM peminjaman p 
                   JOIN users u ON p.id_user = u.id 
                   JOIN alat a ON p.id_alat = a.id 
                   JOIN kategori k ON a.id_kategori = k.id 
                   WHERE p.id = ? AND p.status = 'disetujui'";
    $proses_stmt = $conn->prepare($proses_sql);
    $proses_stmt->bind_param("i", $proses_id);
    $proses_stmt->execute();
    $proses_result = $proses_stmt->get_result();
    $proses_peminjaman = $proses_result->fetch_assoc();
    $proses_stmt->close();
}

// Ambil riwayat pengembalian
$riwayat_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, a.nama_alat, a.kode_alat, k.nama_kategori,
                pet.nama_lengkap as nama_petugas, dp.kondisi_kembali, dp.catatan as catatan_pengembalian
                FROM peminjaman p 
                JOIN users u ON p.id_user = u.id 
                JOIN alat a ON p.id_alat = a.id 
                JOIN kategori k ON a.id_kategori = k.id 
                LEFT JOIN users pet ON p.id_petugas = pet.id 
                LEFT JOIN detail_peminjaman dp ON p.id = dp.id_peminjaman 
                WHERE p.status = 'dikembalikan' 
                ORDER BY p.tanggal_pengembalian DESC";
$riwayat_result = $conn->query($riwayat_sql);

// Statistik
$stat_sql = "SELECT 
                COUNT(*) as total_aktif,
                COUNT(CASE WHEN p.tanggal_kembali < CURDATE() THEN 1 END) as terlambat,
                SUM(p.jumlah_pinjam) as total_alat_dipinjam
             FROM peminjaman p 
             WHERE p.status = 'disetujui'";
$stat_result = $conn->query($stat_sql);
$stats = $stat_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Alat - Petugas</title>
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
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            color: white;
        }
        
        .stat-card.blue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .stat-card.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        }
        
        .stat-card.orange {
            background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%);
        }
        
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            margin: 0;
            opacity: 0.9;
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
        
        .alert-warning {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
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
        
        .peminjaman-card h3 {
            margin-bottom: 15px;
            color: #333;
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
        
        .proses-section {
            background-color: #e8f5e8;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .terlambat-text {
            color: #dc3545;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Pengembalian Alat</h1>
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
        <div class="stats">
            <div class="stat-card blue">
                <h3><?php echo $stats['total_aktif']; ?></h3>
                <p>Peminjaman Aktif</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $stats['terlambat']; ?></h3>
                <p>Peminjaman Terlambat</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $stats['total_alat_dipinjam']; ?></h3>
                <p>Total Alat Dipinjam</p>
            </div>
        </div>
        
        <!-- Proses Pengembalian Spesifik -->
        <?php if ($proses_peminjaman): ?>
            <div class="proses-section">
                <h2>Proses Pengembalian: <?php echo htmlspecialchars($proses_peminjaman['kode_peminjaman']); ?></h2>
                
                <div class="peminjaman-info">
                    <p><strong>Peminjam:</strong> <?php echo htmlspecialchars($proses_peminjaman['nama_peminjam']); ?></p>
                    <p><strong>Alat:</strong> <?php echo htmlspecialchars($proses_peminjaman['nama_alat']); ?></p>
                    <p><strong>Jumlah:</strong> <?php echo $proses_peminjaman['jumlah_pinjam']; ?></p>
                    <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y', strtotime($proses_peminjaman['tanggal_pinjam'])); ?></p>
                    <p><strong>Harus Kembali:</strong> <?php echo date('d/m/Y', strtotime($proses_peminjaman['tanggal_kembali'])); ?></p>
                    <?php 
                    $terlambat = strtotime($proses_peminjaman['tanggal_kembali']) < strtotime(date('Y-m-d'));
                    if ($terlambat): 
                        $selisih = floor((strtotime(date('Y-m-d')) - strtotime($proses_peminjaman['tanggal_kembali'])) / (60 * 60 * 24));
                    ?>
                        <p class="terlambat-text">Terlambat: <?php echo $selisih; ?> hari</p>
                    <?php endif; ?>
                </div>
                
                <form method="POST" action="pengembalian.php">
                    <input type="hidden" name="action" value="kembalikan">
                    <input type="hidden" name="id_peminjaman" value="<?php echo $proses_peminjaman['id']; ?>">
                    
                    <div class="form-group">
                        <label for="kondisi_kembali">Kondisi Alat Saat Dikembalikan</label>
                        <select id="kondisi_kembali" name="kondisi_kembali" required>
                            <option value="">-- Pilih Kondisi --</option>
                            <option value="baik">Baik</option>
                            <option value="rusak_ringan">Rusak Ringan</option>
                            <option value="rusak_berat">Rusak Berat</option>
                            <option value="hilang">Hilang</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="catatan">Catatan Pengembalian</label>
                        <textarea id="catatan" name="catatan" placeholder="Catatan kondisi alat, kerusakan, dll..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-success">Proses Pengembalian</button>
                    <a href="pengembalian.php" class="btn btn-danger">Batal</a>
                </form>
            </div>
        <?php endif; ?>
        
        <div class="tabs">
            <button class="tab active" onclick="showTab('aktif')">Peminjaman Aktif</button>
            <button class="tab" onclick="showTab('riwayat')">Riwayat Pengembalian</button>
        </div>
        
        <!-- Tab Peminjaman Aktif -->
        <div id="aktif" class="tab-content active">
            <h2>Peminjaman Aktif (Belum Dikembalikan)</h2>
            
            <?php if ($aktif_result->num_rows > 0): ?>
                <?php while ($row = $aktif_result->fetch_assoc()): ?>
                    <?php 
                    $terlambat = strtotime($row['tanggal_kembali']) < strtotime(date('Y-m-d'));
                    $card_class = $terlambat ? 'peminjaman-card terlambat' : 'peminjaman-card';
                    ?>
                    
                    <div class="<?php echo $card_class; ?>">
                        <h3><?php echo htmlspecialchars($row['kode_peminjaman']); ?></h3>
                        
                        <div class="peminjaman-info">
                            <p><strong>Peminjam:</strong> <?php echo htmlspecialchars($row['nama_peminjam']); ?></p>
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
                            <p><strong>Alat:</strong> <?php echo htmlspecialchars($row['nama_alat']); ?> (<?php echo htmlspecialchars($row['kode_alat']); ?>)</p>
                            <p><strong>Kategori:</strong> <?php echo htmlspecialchars($row['nama_kategori']); ?></p>
                            <p><strong>Jumlah:</strong> <?php echo $row['jumlah_pinjam']; ?></p>
                            <p><strong>Tanggal Pinjam:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></p>
                            <p><strong>Harus Kembali:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_kembali'])); ?></p>
                            <?php if ($terlambat): 
                                $selisih = floor((strtotime(date('Y-m-d')) - strtotime($row['tanggal_kembali'])) / (60 * 60 * 24));
                            ?>
                                <p class="terlambat-text">Terlambat: <?php echo $selisih; ?> hari</p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="actions">
                            <a href="pengembalian.php?id=<?php echo $row['id']; ?>" class="btn btn-success">Proses Pengembalian</a>
                            <?php if ($row['keterangan']): ?>
                                <button onclick="alert('Keterangan: <?php echo htmlspecialchars($row['keterangan']); ?>')" 
                                        class="btn btn-primary">Lihat Keterangan</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>Tidak ada peminjaman aktif saat ini.</p>
            <?php endif; ?>
        </div>
        
        <!-- Tab Riwayat Pengembalian -->
        <div id="riwayat" class="tab-content">
            <h2>Riwayat Pengembalian</h2>
            
            <?php if ($riwayat_result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Peminjam</th>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Kondisi</th>
                            <th>Diproses Oleh</th>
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
                                <td><?php echo date('d/m/Y', strtotime($row['tanggal_pengembalian'])); ?></td>
                                <td>
                                    <?php
                                    $kondisi_text = $row['kondisi_kembali'] ? ucfirst($row['kondisi_kembali']) : 'Baik';
                                    $badge_class = 'badge-success';
                                    if ($row['kondisi_kembali'] === 'rusak_ringan') $badge_class = 'badge-warning';
                                    if ($row['kondisi_kembali'] === 'rusak_berat' || $row['kondisi_kembali'] === 'hilang') $badge_class = 'badge-danger';
                                    ?>
                                    <span class="badge <?php echo $badge_class; ?>">
                                        <?php echo $kondisi_text; ?>
                                    </span>
                                </td>
                                <td><?php echo $row['nama_petugas'] ? htmlspecialchars($row['nama_petugas']) : '-'; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Belum ada riwayat pengembalian.</p>
            <?php endif; ?>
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
    </script>
</body>
</html>
