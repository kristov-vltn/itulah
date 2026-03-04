<?php
require_once '../middleware/auth.php';
require_once '../config/database.php';

// Hanya peminjam yang bisa akses
cekRole('peminjam');

// Proses ajukan peminjaman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'ajukan') {
        $id_alat = intval($_POST['id_alat']);
        $jumlah_pinjam = intval($_POST['jumlah_pinjam']);
        $tanggal_pinjam = $_POST['tanggal_pinjam'];
        $tanggal_kembali = $_POST['tanggal_kembali'];
        $keterangan = trim($_POST['keterangan']);
        
        // Validasi
        if (empty($id_alat) || $jumlah_pinjam <= 0 || empty($tanggal_pinjam) || empty($tanggal_kembali)) {
            $_SESSION['error'] = 'Data tidak lengkap atau tidak valid!';
        } elseif (strtotime($tanggal_kembali) <= strtotime($tanggal_pinjam)) {
            $_SESSION['error'] = 'Tanggal kembali harus setelah tanggal pinjam!';
        } else {
            // Cek ketersediaan alat
            $cek_sql = "SELECT stok_tersedia FROM alat WHERE id = ?";
            $cek_stmt = $conn->prepare($cek_sql);
            $cek_stmt->bind_param("i", $id_alat);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            $alat_data = $cek_result->fetch_assoc();
            
            if ($alat_data['stok_tersedia'] < $jumlah_pinjam) {
                $_SESSION['error'] = 'Stok tidak mencukupi! Tersedia: ' . $alat_data['stok_tersedia'];
            } else {
                // Generate kode peminjaman
                $kode_peminjaman = 'PJ' . date('Ymd') . sprintf('%03d', rand(1, 999));
                
                // Insert peminjaman
                $sql = "INSERT INTO peminjaman (kode_peminjaman, id_user, id_alat, jumlah_pinjam, tanggal_pinjam, tanggal_kembali, keterangan, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("siissss", $kode_peminjaman, $_SESSION['user_id'], $id_alat, $jumlah_pinjam, $tanggal_pinjam, $tanggal_kembali, $keterangan);
                
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'Pengajuan peminjaman berhasil! Kode: ' . $kode_peminjaman;
                } else {
                    $_SESSION['error'] = 'Gagal mengajukan peminjaman: ' . $conn->error;
                }
                $stmt->close();
            }
            $cek_stmt->close();
        }
        header('Location: ajukan.php');
        exit;
    }
}

// Ambil data alat yang tersedia
$alat_sql = "SELECT a.*, k.nama_kategori FROM alat a 
             JOIN kategori k ON a.id_kategori = k.id 
             WHERE a.stok_tersedia > 0 AND a.kondisi = 'baik'
             ORDER BY a.nama_alat ASC";
$alat_result = $conn->query($alat_sql);

// Ambil riwayat peminjaman user
$riwayat_sql = "SELECT p.*, a.nama_alat, a.kode_alat, k.nama_kategori 
                FROM peminjaman p 
                JOIN alat a ON p.id_alat = a.id 
                JOIN kategori k ON a.id_kategori = k.id 
                WHERE p.id_user = ? 
                ORDER BY p.created_at DESC";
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
    <title>Ajukan Peminjaman - Peminjam</title>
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
        
        .alat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .alat-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background: #f9f9f9;
        }
        
        .alat-card h3 {
            margin-bottom: 10px;
            color: #333;
        }
        
        .alat-card p {
            margin-bottom: 5px;
            color: #666;
        }
        
        .alat-card .stok {
            font-weight: bold;
            color: #28a745;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Ajukan Peminjaman</h1>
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
            <button class="tab active" onclick="showTab('daftar')">Daftar Alat</button>
            <button class="tab" onclick="showTab('form')">Form Pengajuan</button>
            <button class="tab" onclick="showTab('riwayat')">Riwayat Peminjaman</button>
        </div>
        
        <!-- Tab Daftar Alat -->
        <div id="daftar" class="tab-content active">
            <h2>Alat Tersedia</h2>
            <?php if ($alat_result->num_rows > 0): ?>
                <div class="alat-grid">
                    <?php while ($alat = $alat_result->fetch_assoc()): ?>
                        <div class="alat-card">
                            <h3><?php echo htmlspecialchars($alat['nama_alat']); ?></h3>
                            <p><strong>Kode:</strong> <?php echo htmlspecialchars($alat['kode_alat']); ?></p>
                            <p><strong>Kategori:</strong> <?php echo htmlspecialchars($alat['nama_kategori']); ?></p>
                            <p><strong>Stok Tersedia:</strong> <span class="stok"><?php echo $alat['stok_tersedia']; ?></span></p>
                            <p><strong>Kondisi:</strong> <?php echo ucfirst($alat['kondisi']); ?></p>
                            <?php if ($alat['deskripsi']): ?>
                                <p><strong>Deskripsi:</strong> <?php echo htmlspecialchars($alat['deskripsi']); ?></p>
                            <?php endif; ?>
                            <button onclick="pilihAlat(<?php echo $alat['id']; ?>, '<?php echo htmlspecialchars($alat['nama_alat']); ?>', <?php echo $alat['stok_tersedia']; ?>)" 
                                    class="btn btn-success" style="margin-top: 10px;">Pilih</button>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p>Belum ada alat yang tersedia untuk dipinjam.</p>
            <?php endif; ?>
        </div>
        
        <!-- Tab Form Pengajuan -->
        <div id="form" class="tab-content">
            <h2>Form Pengajuan Peminjaman</h2>
            <form method="POST" action="ajukan.php">
                <input type="hidden" name="action" value="ajukan">
                
                <div class="form-group">
                    <label for="id_alat">Pilih Alat</label>
                    <select id="id_alat" name="id_alat" required onchange="updateStok()">
                        <option value="">-- Pilih Alat --</option>
                        <?php 
                        $alat_result->data_seek(0);
                        while ($alat = $alat_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $alat['id']; ?>" data-stok="<?php echo $alat['stok_tersedia']; ?>">
                                <?php echo htmlspecialchars($alat['nama_alat']); ?> (Tersedia: <?php echo $alat['stok_tersedia']; ?>)
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="jumlah_pinjam">Jumlah Pinjam</label>
                    <input type="number" id="jumlah_pinjam" name="jumlah_pinjam" min="1" required>
                    <small id="stok_info" style="color: #666;"></small>
                </div>
                
                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Pinjam</label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" required>
                </div>
                
                <div class="form-group">
                    <label for="tanggal_kembali">Tanggal Kembali (Estimasi)</label>
                    <input type="date" id="tanggal_kembali" name="tanggal_kembali" required>
                </div>
                
                <div class="form-group">
                    <label for="keterangan">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" placeholder="Jelaskan keperluan peminjaman..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-success">Ajukan Peminjaman</button>
            </form>
        </div>
        
        <!-- Tab Riwayat Peminjaman -->
        <div id="riwayat" class="tab-content">
            <h2>Riwayat Peminjaman Saya</h2>
            <?php if ($riwayat_result->num_rows > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Alat</th>
                            <th>Jumlah</th>
                            <th>Tanggal Pinjam</th>
                            <th>Tanggal Kembali</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $riwayat_result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['kode_peminjaman']); ?></td>
                                <td><?php echo htmlspecialchars($row['nama_alat']); ?></td>
                                <td><?php echo $row['jumlah_pinjam']; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($row['tanggal_pinjam'])); ?></td>
                                <td>
                                    <?php 
                                    echo $row['tanggal_kembali'] ? date('d/m/Y', strtotime($row['tanggal_kembali'])) : '-';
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
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Belum ada riwayat peminjaman.</p>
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
        
        function pilihAlat(id, nama, stok) {
            document.getElementById('id_alat').value = id;
            document.getElementById('jumlah_pinjam').max = stok;
            document.getElementById('stok_info').textContent = 'Stok tersedia: ' + stok;
            
            // Switch to form tab
            const tabs = document.querySelectorAll('.tab-content');
            tabs.forEach(tab => tab.classList.remove('active'));
            document.getElementById('form').classList.add('active');
            
            const tabButtons = document.querySelectorAll('.tab');
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabButtons[1].classList.add('active');
        }
        
        function updateStok() {
            const select = document.getElementById('id_alat');
            const selectedOption = select.options[select.selectedIndex];
            const stok = selectedOption.getAttribute('data-stok');
            
            if (stok) {
                document.getElementById('jumlah_pinjam').max = stok;
                document.getElementById('stok_info').textContent = 'Stok tersedia: ' + stok;
            }
        }
        
        // Set minimum date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('tanggal_pinjam').min = today;
        document.getElementById('tanggal_kembali').min = today;
        
        // Update min date for tanggal_kembali when tanggal_pinjam changes
        document.getElementById('tanggal_pinjam').addEventListener('change', function() {
            document.getElementById('tanggal_kembali').min = this.value;
        });
    </script>
</body>
</html>
