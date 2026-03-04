<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Hanya peminjam yang bisa akses
cekRole('peminjam');

// Ambil semua riwayat peminjaman user
$riwayat_sql = "SELECT p.*, a.nama_alat, a.kode_alat, k.nama_kategori,
                pet.nama_lengkap as nama_petugas,
                dp.kondisi_kembali, dp.catatan as catatan_pengembalian
                FROM peminjaman p 
                JOIN alat a ON p.id_alat = a.id 
                JOIN kategori k ON a.id_kategori = k.id 
                LEFT JOIN users pet ON p.id_petugas = pet.id 
                LEFT JOIN detail_peminjaman dp ON p.id = dp.id_peminjaman 
                WHERE p.id_user = ? 
                ORDER BY p.created_at DESC";
$riwayat_stmt = $conn->prepare($riwayat_sql);
$riwayat_stmt->bind_param("i", $_SESSION['user_id']);
$riwayat_stmt->execute();
$riwayat_result = $riwayat_stmt->get_result();

// Filter berdasarkan status
$filter_status = isset($_GET['filter']) ? $_GET['filter'] : '';
if (!empty($filter_status) && $filter_status !== 'all') {
    $filtered_sql = "SELECT p.*, a.nama_alat, a.kode_alat, k.nama_kategori,
                    pet.nama_lengkap as nama_petugas,
                    dp.kondisi_kembali, dp.catatan as catatan_pengembalian
                    FROM peminjaman p 
                    JOIN alat a ON p.id_alat = a.id 
                    JOIN kategori k ON a.id_kategori = k.id 
                    LEFT JOIN users pet ON p.id_petugas = pet.id 
                    LEFT JOIN detail_peminjaman dp ON p.id = dp.id_peminjaman 
                    WHERE p.id_user = ? AND p.status = ?
                    ORDER BY p.created_at DESC";
    $filtered_stmt = $conn->prepare($filtered_sql);
    $filtered_stmt->bind_param("is", $_SESSION['user_id'], $filter_status);
    $filtered_stmt->execute();
    $riwayat_result = $filtered_stmt->get_result();
}

// Statistik
$stat_sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN p.status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN p.status = 'disetujui' THEN 1 END) as disetujui,
                COUNT(CASE WHEN p.status = 'dikembalikan' THEN 1 END) as dikembalikan,
                COUNT(CASE WHEN p.status = 'ditolak' THEN 1 END) as ditolak
             FROM peminjaman p 
             WHERE p.id_user = ?";
$stat_stmt = $conn->prepare($stat_sql);
$stat_stmt->bind_param("i", $_SESSION['user_id']);
$stat_stmt->execute();
$stat_result = $stat_stmt->get_result();
$stats = $stat_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Peminjam</title>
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
        
        .stat-card h3 {
            font-size: 2rem;
            margin-bottom: 5px;
        }
        
        .stat-card p {
            margin: 0;
            opacity: 0.9;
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
        
        .detail-btn {
            background: none;
            border: 1px solid #007bff;
            color: #007bff;
            padding: 4px 8px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        
        .detail-btn:hover {
            background-color: #007bff;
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
            max-width: 600px;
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
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 4px;
        }
        
        .detail-item strong {
            display: block;
            margin-bottom: 5px;
            color: #333;
        }
        
        .terlambat {
            color: #dc3545;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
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
            <h1>Riwayat Peminjaman Saya</h1>
            <a href="dashboard.php" class="btn btn-primary">← Dashboard</a>
        </div>
        
        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Peminjaman</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $stats['pending']; ?></h3>
                <p>Menunggu Persetujuan</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $stats['disetujui']; ?></h3>
                <p>Sedang Dipinjam</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $stats['dikembalikan']; ?></h3>
                <p>Selesai</p>
            </div>
            <div class="stat-card red">
                <h3><?php echo $stats['ditolak']; ?></h3>
                <p>Ditolak</p>
            </div>
        </div>
        
        <!-- Filter -->
        <div class="filter-section">
            <form method="GET" action="riwayat.php">
                <label for="filter">Filter Status:</label>
                <select name="filter" id="filter" onchange="this.form.submit()">
                    <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Menunggu Persetujuan</option>
                    <option value="disetujui" <?php echo $filter_status === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                    <option value="dikembalikan" <?php echo $filter_status === 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                    <option value="ditolak" <?php echo $filter_status === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                </select>
            </form>
        </div>
        
        <!-- Tabel Riwayat -->
        <?php if ($riwayat_result->num_rows > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Alat</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $riwayat_result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['kode_peminjaman']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($row['nama_alat']); ?>
                                <br><small style="color: #666;"><?php echo htmlspecialchars($row['kode_alat']); ?></small>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                            <td>
                                <?php 
                                if ($row['tanggal_kembali']) {
                                    echo date('d/m/Y', strtotime($row['tanggal_kembali']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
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
                            <td>
                                <button onclick="showDetail(<?php echo $row['id']; ?>)" class="detail-btn">Detail</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 40px;">Belum ada riwayat peminjaman.</p>
        <?php endif; ?>
    </div>
    
    <!-- Modal Detail -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('detailModal')">&times;</span>
            <h2>Detail Peminjaman</h2>
            <div id="detailContent"></div>
        </div>
    </div>
    
    <script>
        function showDetail(id) {
            // Data detail (dalam aplikasi nyata, ini akan diambil via AJAX)
            const details = {
                <?php 
                $riwayat_result->data_seek(0);
                while ($row = $riwayat_result->fetch_assoc()): 
                ?>
                <?php echo $row['id']; ?>: {
                    kode: '<?php echo htmlspecialchars($row['kode_peminjaman']); ?>',
                    alat: '<?php echo htmlspecialchars($row['nama_alat']); ?>',
                    kode_alat: '<?php echo htmlspecialchars($row['kode_alat']); ?>',
                    kategori: '<?php echo htmlspecialchars($row['nama_kategori']); ?>',
                    jumlah: '<?php echo $row['jumlah_pinjam']; ?>',
                    tanggal_pinjam: '<?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?>',
                    tanggal_kembali: '<?php echo $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-'; ?>',
                    tanggal_pengembalian: '<?php echo $row['tanggal_pengembalian'] ? date('d/m/Y', strtotime($row['tanggal_pengembalian'])) : '-'; ?>',
                    status: '<?php echo $row['status']; ?>',
                    keterangan: '<?php echo htmlspecialchars($row['keterangan'] ?? ''); ?>',
                    petugas: '<?php echo htmlspecialchars($row['nama_petugas'] ?? '-'); ?>',
                    kondisi_kembali: '<?php echo htmlspecialchars($row['kondisi_kembali'] ?? '-'); ?>',
                    catatan_pengembalian: '<?php echo htmlspecialchars($row['catatan_pengembalian'] ?? ''); ?>'
                },
                <?php endwhile; ?>
            };
            
            const detail = details[id];
            if (detail) {
                let statusBadge = '';
                let statusText = 'Pending';
                
                if (detail.status === 'disetujui') {
                    statusBadge = 'badge-info';
                    statusText = 'Disetujui';
                } else if (detail.status === 'dikembalikan') {
                    statusBadge = 'badge-success';
                    statusText = 'Dikembalikan';
                } else if (detail.status === 'ditolak') {
                    statusBadge = 'badge-danger';
                    statusText = 'Ditolak';
                }
                
                let terlambatInfo = '';
                if (detail.status === 'disetujui' && detail.tanggal_kembali !== '-') {
                    const today = new Date();
                    const kembali = new Date(detail.tanggal_kembali.split('/').reverse().join('-'));
                    if (today > kembali) {
                        const diffDays = Math.floor((today - kembali) / (1000 * 60 * 60 * 24));
                        terlambatInfo = `<p class="terlambat">Terlambat: ${diffDays} hari</p>`;
                    }
                }
                
                document.getElementById('detailContent').innerHTML = `
                    <div class="detail-grid">
                        <div class="detail-item">
                            <strong>Kode Peminjaman</strong>
                            ${detail.kode}
                        </div>
                        <div class="detail-item">
                            <strong>Status</strong>
                            <span class="badge ${statusBadge}">${statusText}</span>
                            ${terlambatInfo}
                        </div>
                        <div class="detail-item">
                            <strong>Alat</strong>
                            ${detail.alat} (${detail.kode_alat})
                        </div>
                        <div class="detail-item">
                            <strong>Kategori</strong>
                            ${detail.kategori}
                        </div>
                        <div class="detail-item">
                            <strong>Jumlah</strong>
                            ${detail.jumlah}
                        </div>
                        <div class="detail-item">
                            <strong>Tanggal Pinjam</strong>
                            ${detail.tanggal_pinjam}
                        </div>
                        <div class="detail-item">
                            <strong>Estimasi Kembali</strong>
                            ${detail.tanggal_kembali}
                        </div>
                        <div class="detail-item">
                            <strong>Tanggal Pengembalian</strong>
                            ${detail.tanggal_pengembalian}
                        </div>
                        ${detail.keterangan ? `
                        <div class="detail-item" style="grid-column: span 2;">
                            <strong>Keterangan</strong>
                            ${detail.keterangan}
                        </div>
                        ` : ''}
                        ${detail.petugas !== '-' ? `
                        <div class="detail-item">
                            <strong>Diproses Oleh</strong>
                            ${detail.petugas}
                        </div>
                        ` : ''}
                        ${detail.kondisi_kembali !== '-' ? `
                        <div class="detail-item">
                            <strong>Kondisi Saat Dikembalikan</strong>
                            ${detail.kondisi_kembali}
                        </div>
                        ` : ''}
                        ${detail.catatan_pengembalian ? `
                        <div class="detail-item" style="grid-column: span 2;">
                            <strong>Catatan Pengembalian</strong>
                            ${detail.catatan_pengembalian}
                        </div>
                        ` : ''}
                    </div>
                `;
                
                document.getElementById('detailModal').style.display = 'block';
            }
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('detailModal');
            if (event.target === modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
