<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Petugas dan admin bisa akses
isPetugasOrAdmin();

// Filter parameters
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_tanggal_dari = isset($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$filter_tanggal_sampai = isset($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';
$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$filter_tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Base query
$sql = "SELECT p.*, u.nama_lengkap as nama_peminjam, u.email, a.nama_alat, a.kode_alat, k.nama_kategori,
                pet.nama_lengkap as nama_petugas
        FROM peminjaman p 
        JOIN users u ON p.id_user = u.id 
        JOIN alat a ON p.id_alat = a.id 
        JOIN kategori k ON a.id_kategori = k.id 
        LEFT JOIN users pet ON p.id_petugas = pet.id 
        WHERE 1=1";

$params = [];
$types = '';

// Apply filters
if ($filter_status !== 'all') {
    $sql .= " AND p.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

if (!empty($filter_tanggal_dari)) {
    $sql .= " AND DATE(p.tanggal_pinjam) >= ?";
    $params[] = $filter_tanggal_dari;
    $types .= 's';
}

if (!empty($filter_tanggal_sampai)) {
    $sql .= " AND DATE(p.tanggal_pinjam) <= ?";
    $params[] = $filter_tanggal_sampai;
    $types .= 's';
}

if (!empty($filter_bulan)) {
    $sql .= " AND MONTH(p.tanggal_pinjam) = ?";
    $params[] = $filter_bulan;
    $types .= 'i';
}

if (!empty($filter_tahun)) {
    $sql .= " AND YEAR(p.tanggal_pinjam) = ?";
    $params[] = $filter_tahun;
    $types .= 'i';
}

$sql .= " ORDER BY p.tanggal_pinjam DESC, p.kode_peminjaman ASC";

// Execute query
if (!empty($params)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}

// Statistics
$stat_sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN p.status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN p.status = 'disetujui' THEN 1 END) as disetujui,
                COUNT(CASE WHEN p.status = 'dikembalikan' THEN 1 END) as dikembalikan,
                COUNT(CASE WHEN p.status = 'ditolak' THEN 1 END) as ditolak,
                SUM(p.jumlah_pinjam) as total_alat
             FROM peminjaman p 
             WHERE 1=1";

$stat_params = [];
$stat_types = '';

if ($filter_status !== 'all') {
    $stat_sql .= " AND p.status = ?";
    $stat_params[] = $filter_status;
    $stat_types .= 's';
}

if (!empty($filter_tanggal_dari)) {
    $stat_sql .= " AND DATE(p.tanggal_pinjam) >= ?";
    $stat_params[] = $filter_tanggal_dari;
    $stat_types .= 's';
}

if (!empty($filter_tanggal_sampai)) {
    $stat_sql .= " AND DATE(p.tanggal_pinjam) <= ?";
    $stat_params[] = $filter_tanggal_sampai;
    $stat_types .= 's';
}

if (!empty($filter_bulan)) {
    $stat_sql .= " AND MONTH(p.tanggal_pinjam) = ?";
    $stat_params[] = $filter_bulan;
    $stat_types .= 'i';
}

if (!empty($filter_tahun)) {
    $stat_sql .= " AND YEAR(p.tanggal_pinjam) = ?";
    $stat_params[] = $filter_tahun;
    $stat_types .= 'i';
}

if (!empty($stat_params)) {
    $stat_stmt = $conn->prepare($stat_sql);
    $stat_stmt->bind_param($stat_types, ...$stat_params);
    $stat_stmt->execute();
    $stat_result = $stat_stmt->get_result();
} else {
    $stat_result = $conn->query($stat_sql);
}

$stats = $stat_result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Peminjaman Alat</title>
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
        
        .header-actions {
            display: flex;
            gap: 10px;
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
        
        .stats {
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
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }
        
        .form-group input,
        .form-group select {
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
            position: sticky;
            top: 0;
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
        
        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .print-only {
            display: none;
        }
        
        @media print {
            body {
                padding: 0;
                background: white;
            }
            
            .container {
                box-shadow: none;
                border-radius: 0;
                padding: 0;
            }
            
            .header-actions,
            .filter-section,
            .no-print {
                display: none !important;
            }
            
            .print-only {
                display: block !important;
            }
            
            .table {
                margin-top: 0;
            }
            
            .table th,
            .table td {
                padding: 8px;
                border: 1px solid #ddd;
            }
            
            .stats {
                display: none;
            }
            
            .header {
                border-bottom: 1px solid #ddd;
                margin-bottom: 10px;
            }
            
            h1 {
                font-size: 18px;
                margin-bottom: 5px;
            }
            
            .print-info {
                margin-bottom: 20px;
                font-size: 12px;
                color: #666;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Laporan Peminjaman Alat</h1>
                <div class="print-only">
                    <p class="print-info">
                        Dicetak pada: <?php echo date('d/m/Y H:i:s'); ?><br>
                        Oleh: <?php echo $_SESSION['nama_lengkap']; ?> (<?php echo $_SESSION['role']; ?>)
                    </p>
                </div>
            </div>
            <div class="header-actions no-print">
                <button onclick="window.print()" class="btn btn-primary">🖨️ Cetak</button>
                <a href="dashboard.php" class="btn btn-warning">← Dashboard</a>
            </div>
        </div>
        
        <!-- Statistik -->
        <div class="stats no-print">
            <div class="stat-card">
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total Peminjaman</p>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #ffc107 0%, #ff8c00 100%);">
                <h3><?php echo $stats['pending']; ?></h3>
                <p>Menunggu Persetujuan</p>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                <h3><?php echo $stats['disetujui']; ?></h3>
                <p>Disetujui</p>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);">
                <h3><?php echo $stats['dikembalikan']; ?></h3>
                <p>Dikembalikan</p>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);">
                <h3><?php echo $stats['ditolak']; ?></h3>
                <p>Ditolak</p>
            </div>
            <div class="stat-card" style="background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%);">
                <h3><?php echo $stats['total_alat']; ?></h3>
                <p>Total Alat Dipinjam</p>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section no-print">
            <form method="GET" action="laporan.php" class="filter-form">
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="disetujui" <?php echo $filter_status === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                        <option value="dikembalikan" <?php echo $filter_status === 'dikembalikan' ? 'selected' : ''; ?>>Dikembalikan</option>
                        <option value="ditolak" <?php echo $filter_status === 'ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="tanggal_dari">Tanggal Dari</label>
                    <input type="date" name="tanggal_dari" id="tanggal_dari" value="<?php echo $filter_tanggal_dari; ?>">
                </div>
                
                <div class="form-group">
                    <label for="tanggal_sampai">Tanggal Sampai</label>
                    <input type="date" name="tanggal_sampai" id="tanggal_sampai" value="<?php echo $filter_tanggal_sampai; ?>">
                </div>
                
                <div class="form-group">
                    <label for="bulan">Bulan</label>
                    <select name="bulan" id="bulan">
                        <option value="">Semua Bulan</option>
                        <?php for($i=1; $i<=12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $filter_bulan == $i ? 'selected' : ''; ?>>
                                <?php echo date('F', mktime(0, 0, 0, $i, 1)); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="tahun">Tahun</label>
                    <select name="tahun" id="tahun">
                        <?php for($i=date('Y'); $i>=date('Y')-5; $i--): ?>
                            <option value="<?php echo $i; ?>" <?php echo $filter_tahun == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="laporan.php" class="btn btn-warning">Reset</a>
                </div>
            </form>
        </div>
        
        <!-- Tabel Laporan -->
        <?php if ($result->num_rows > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Peminjaman</th>
                        <th>Nama Peminjam</th>
                        <th>Alat</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Tanggal Pinjam</th>
                        <th>Tanggal Kembali</th>
                        <th>Status</th>
                        <th class="no-print">Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($row = $result->fetch_assoc()): 
                    ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($row['kode_peminjaman']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_peminjam']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
                            <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                            <td><?php echo $row['jumlah_pinjam']; ?></td>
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
                            <td class="no-print"><?php echo $row['nama_petugas'] ? htmlspecialchars($row['nama_petugas']) : '-'; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <!-- Summary untuk print -->
            <div class="print-only" style="margin-top: 30px; border-top: 1px solid #ddd; padding-top: 20px;">
                <h3>Ringkasan Laporan</h3>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 5px; border: 1px solid #ddd;"><strong>Total Peminjaman:</strong></td>
                        <td style="padding: 5px; border: 1px solid #ddd;"><?php echo $stats['total']; ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #ddd;"><strong>Menunggu Persetujuan:</strong></td>
                        <td style="padding: 5px; border: 1px solid #ddd;"><?php echo $stats['pending']; ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #ddd;"><strong>Disetujui:</strong></td>
                        <td style="padding: 5px; border: 1px solid #ddd;"><?php echo $stats['disetujui']; ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #ddd;"><strong>Dikembalikan:</strong></td>
                        <td style="padding: 5px; border: 1px solid #ddd;"><?php echo $stats['dikembalikan']; ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #ddd;"><strong>Ditolak:</strong></td>
                        <td style="padding: 5px; border: 1px solid #ddd;"><?php echo $stats['ditolak']; ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 5px; border: 1px solid #ddd;"><strong>Total Alat Dipinjam:</strong></td>
                        <td style="padding: 5px; border: 1px solid #ddd;"><?php echo $stats['total_alat']; ?></td>
                    </tr>
                </table>
            </div>
        <?php else: ?>
            <div class="no-data">
                <h3>Tidak Ada Data</h3>
                <p>Tidak ada data peminjaman yang sesuai dengan filter yang dipilih.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
