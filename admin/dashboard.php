<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Hanya admin yang bisa akses
isAdmin();

// Ambil statistik untuk dashboard
$stat_alat = $conn->query("SELECT COUNT(*) as total FROM alat");
$stat_kategori = $conn->query("SELECT COUNT(*) as total FROM kategori");
$stat_users = $conn->query("SELECT COUNT(*) as total FROM users");
$stat_peminjaman = $conn->query("SELECT COUNT(*) as total FROM peminjaman");

$alat_data = $stat_alat->fetch_assoc();
$kategori_data = $stat_kategori->fetch_assoc();
$users_data = $stat_users->fetch_assoc();
$peminjaman_data = $stat_peminjaman->fetch_assoc();

// Statistik peminjaman berdasarkan status
$stat_pending = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'pending'");
$stat_disetujui = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'disetujui'");
$stat_dikembalikan = $conn->query("SELECT COUNT(*) as total FROM peminjaman WHERE status = 'dikembalikan'");

$pending_data = $stat_pending->fetch_assoc();
$disetujui_data = $stat_disetujui->fetch_assoc();
$dikembalikan_data = $stat_dikembalikan->fetch_assoc();

// Peminjaman terbaru
$recent_sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, a.nama_alat 
               FROM peminjaman p 
               JOIN users u ON p.id_user = u.id 
               JOIN alat a ON p.id_alat = a.id 
               ORDER BY p.created_at DESC 
               LIMIT 5";
$recent_result = $conn->query($recent_sql);

// Alat dengan stok terbatas
$stok_sql = "SELECT a.*, k.nama_kategori 
             FROM alat a 
             JOIN kategori k ON a.id_kategori = k.id 
             WHERE a.stok_tersedia <= 5 
             ORDER BY a.stok_tersedia ASC 
             LIMIT 5";
$stok_result = $conn->query($stok_sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Peminjaman Alat</title>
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
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info span {
            color: #666;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card.blue {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stat-card.green {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }
        
        .stat-card.orange {
            background: linear-gradient(135deg, #fc4a1a 0%, #f7b733 100%);
            color: white;
        }
        
        .stat-card.red {
            background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);
            color: white;
        }
        
        .stat-card.purple {
            background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%);
            color: white;
        }
        
        .stat-card.teal {
            background: linear-gradient(135deg, #00b09b 0%, #96c93d 100%);
            color: white;
        }
        
        .stat-card h3 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .stat-card p {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
        }
        
        .card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #eee;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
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
        
        .stok-warning {
            color: #dc3545;
            font-weight: bold;
        }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .menu-item {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            text-decoration: none;
            color: #333;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .menu-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            text-decoration: none;
            color: #333;
        }
        
        .menu-item h3 {
            margin-bottom: 5px;
            color: #007bff;
        }
        
        .menu-item p {
            color: #666;
            font-size: 14px;
        }
        
        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div>
                <h1>Dashboard Admin</h1>
                <p style="color: #666; margin-top: 5px;">Sistem Peminjaman Alat</p>
            </div>
            <div class="user-info">
                <span>👤 <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></span>
                <span>📧 <?php echo htmlspecialchars($_SESSION['email']); ?></span>
                <span>🔑 <?php echo ucfirst($_SESSION['role']); ?></span>
                <a href="../auth/logout.php" class="btn btn-danger">Logout</a>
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
        
        <!-- Menu Navigasi -->
        <div class="menu-grid">
            <a href="alat.php" class="menu-item">
                <h3>📦 Manajemen Alat</h3>
                <p>Kelola data alat dan inventaris</p>
            </a>
            <a href="users.php" class="menu-item">
                <h3>👥 Manajemen User</h3>
                <p>Kelola admin, petugas, dan peminjam</p>
            </a>
            <a href="../petugas/persetujuan.php" class="menu-item">
                <h3>✅ Persetujuan</h3>
                <p>Setujui atau tolak peminjaman</p>
            </a>
            <a href="../petugas/persetujuan_pengembalian.php" class="menu-item">
                <h3>🔄 Persetujuan Pengembalian</h3>
                <p>Setujui atau tolak pengajuan pengembalian</p>
            </a>
            <a href="../petugas/laporan.php" class="menu-item">
                <h3>📊 Laporan</h3>
                <p>Lihat laporan peminjaman</p>
            </a>
        </div>
        
        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <h3><?php echo $alat_data['total']; ?></h3>
                <p>Total Alat</p>
            </div>
            <div class="stat-card green">
                <h3><?php echo $kategori_data['total']; ?></h3>
                <p>Total Kategori</p>
            </div>
            <div class="stat-card orange">
                <h3><?php echo $users_data['total']; ?></h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card purple">
                <h3><?php echo $peminjaman_data['total']; ?></h3>
                <p>Total Peminjaman</p>
            </div>
            <div class="stat-card red">
                <h3><?php echo $pending_data['total']; ?></h3>
                <p>Menunggu Persetujuan</p>
            </div>
            <div class="stat-card teal">
                <h3><?php echo $disetujui_data['total']; ?></h3>
                <p>Sedang Dipinjam</p>
            </div>
        </div>
        
        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Peminjaman Terbaru -->
            <div class="card">
                <h2>📋 Peminjaman Terbaru</h2>
                <?php if ($recent_result->num_rows > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Peminjam</th>
                                <th>Alat</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $recent_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['kode_peminjaman']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_peminjam']); ?></td>
                                    <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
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
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 20px;">Belum ada data peminjaman.</p>
                <?php endif; ?>
            </div>
            
            <!-- Stok Terbatas -->
            <div class="card">
                <h2>⚠️ Stok Terbatas</h2>
                <?php if ($stok_result->num_rows > 0): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Alat</th>
                                <th>Stok</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $stok_result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($row['nama_alat']); ?>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars($row['nama_kategori']); ?></small>
                                    </td>
                                    <td>
                                        <span class="stok-warning"><?php echo $row['stok_tersedia']; ?></span>
                                        <br><small style="color: #666;">/ <?php echo $row['stok']; ?></small>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 20px;">Semua alat memiliki stok yang cukup.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
