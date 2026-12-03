<?php
require_once 'config/config.php';
requireRole(['admin', 'gudang']);

require_once 'models/Barang.php';
require_once 'models/KategoriBarang.php';

$database = new Database();
$db = $database->getConnection();

$barang = new Barang($db);
$kategori = new KategoriBarang($db);

$message = '';
$message_type = '';

// Handle form submission
if ($_POST) {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $barang->kode_barang = sanitizeInput($_POST['kode_barang']);
                $barang->nama_barang = sanitizeInput($_POST['nama_barang']);
                $barang->kategori_id = sanitizeInput($_POST['kategori_id']);
                $barang->satuan = sanitizeInput($_POST['satuan']);
                $barang->harga_beli = sanitizeInput($_POST['harga_beli']);
                $barang->harga_jual = sanitizeInput($_POST['harga_jual']);
                $barang->diskon = sanitizeInput($_POST['diskon'] ?? 0);
                $barang->stok = sanitizeInput($_POST['stok']);
                $barang->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $barang->tanggal_expired = sanitizeInput($_POST['tanggal_expired']);
                $barang->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($barang->create()) {
                    $message = 'Data barang berhasil ditambahkan!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menambahkan data barang!';
                    $message_type = 'error';
                }
                break;

            case 'update':
                $barang->id = sanitizeInput($_POST['id']);
                $barang->kode_barang = sanitizeInput($_POST['kode_barang']);
                $barang->nama_barang = sanitizeInput($_POST['nama_barang']);
                $barang->kategori_id = sanitizeInput($_POST['kategori_id']);
                $barang->satuan = sanitizeInput($_POST['satuan']);
                $barang->harga_beli = sanitizeInput($_POST['harga_beli']);
                $barang->harga_jual = sanitizeInput($_POST['harga_jual']);
                $barang->diskon = sanitizeInput($_POST['diskon'] ?? 0);
                $barang->stok = sanitizeInput($_POST['stok']);
                $barang->stok_minimum = sanitizeInput($_POST['stok_minimum']);
                $barang->tanggal_expired = sanitizeInput($_POST['tanggal_expired']);
                $barang->deskripsi = sanitizeInput($_POST['deskripsi']);

                if ($barang->update()) {
                    $message = 'Data barang berhasil diperbarui!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal memperbarui data barang!';
                    $message_type = 'error';
                }
                break;

            case 'delete':
                $barang->id = sanitizeInput($_POST['id']);
                if ($barang->delete()) {
                    $message = 'Data barang berhasil dihapus!';
                    $message_type = 'success';
                } else {
                    $message = 'Gagal menghapus data barang!';
                    $message_type = 'error';
                }
                break;
        }
    }
}

// Get all barang
$stmt = $barang->readAll();

// Get all kategori for dropdown
$kategori_stmt = $kategori->readAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Barang - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .barang-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            width: 100%;
        }

        .barang-toolbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .barang-count-badge {
            font-size: 12.5px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 9999px;
        }

        .barang-toolbar-right {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .table-search-box {
            position: relative;
        }

        .table-search-box input {
            padding: 8px 14px 8px 34px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13.5px;
            background: #f8fafc;
            color: #0f172a;
            min-width: 230px;
        }

        .table-search-box input:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--color-primary, #4f46e5);
        }

        .table-search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            display: inline-flex;
            pointer-events: none;
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .barang-table th,
        .barang-table td {
            padding: 12px 14px;
            vertical-align: middle;
        }

        .barang-table th {
            white-space: nowrap;
            font-size: 13px;
        }

        .nowrap-cell {
            white-space: nowrap;
        }

        .item-name-cell {
            font-weight: 600;
            color: #0f172a;
        }

        .action-buttons {
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .action-buttons .btn-sm {
            min-width: auto;
            padding: 6px 12px;
            font-size: 12px;
            border-radius: 6px;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(4px);
            z-index: 1000;
            padding: 20px;
            overflow-y: auto;
        }

        .modal-card {
            margin: 24px auto;
            background: #ffffff;
            padding: 26px 28px;
            border-radius: 16px;
            width: 100%;
            max-width: 640px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
        }

        .modal-header h2 {
            font-size: 19px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .modal-close {
            background: #f1f5f9;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Sidebar -->
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; ?>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Top Navigation -->
            <header class="top-nav">
                <h1>Data Barang</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></div>
                        <div class="user-role"><?php echo htmlspecialchars(ucfirst($_SESSION['user_role'])); ?></div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Data Barang Table -->
                <?php $barang_list = $stmt->fetchAll(PDO::FETCH_ASSOC); ?>
                <div class="table-container">
                    <div class="table-header">
                        <div class="barang-toolbar">
                            <div class="barang-toolbar-left">
                                <h3 class="table-title">Daftar Barang</h3>
                                <span class="barang-count-badge" id="barangCount"><?php echo count($barang_list); ?> Item</span>
                            </div>
                            <div class="barang-toolbar-right">
                                <div class="table-search-box">
                                    <span class="table-search-icon" aria-hidden="true">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="11" cy="11" r="8"></circle>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                        </svg>
                                    </span>
                                    <input type="text" id="tableSearch" placeholder="Cari kode, nama, kategori..." onkeyup="filterBarangTable()">
                                </div>
                                <button type="button" class="btn btn-primary" onclick="openAddModal()">+ Tambah Barang</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-scroll">
                        <table class="table barang-table" id="barangTable">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th>Satuan</th>
                                    <th>Harga Beli</th>
                                    <th>Harga Jual</th>
                                    <th>Diskon</th>
                                    <th>Stok</th>
                                    <th>Stok Min</th>
                                    <th>Expired</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($barang_list)): ?>
                                    <tr>
                                        <td colspan="11" style="text-align: center; padding: 30px; color: #64748b;">Belum ada data barang.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($barang_list as $row): ?>
                                    <tr>
                                        <td class="nowrap-cell"><?php echo htmlspecialchars($row['kode_barang']); ?></td>
                                        <td class="item-name-cell"><?php echo htmlspecialchars($row['nama_barang']); ?></td>
                                        <td><?php echo htmlspecialchars($row['nama_kategori']); ?></td>
                                        <td class="nowrap-cell"><?php echo htmlspecialchars($row['satuan']); ?></td>
                                        <td class="nowrap-cell"><?php echo formatCurrency($row['harga_beli']); ?></td>
                                        <td class="nowrap-cell"><?php echo formatCurrency($row['harga_jual']); ?></td>
                                        <td class="nowrap-cell"><?php echo formatCurrency($row['diskon'] ?? 0); ?></td>
                                        <td class="nowrap-cell">
                                            <span class="badge <?php echo $row['stok'] <= $row['stok_minimum'] ? 'badge-danger' : 'badge-success'; ?>">
                                                <?php echo $row['stok']; ?>
                                            </span>
                                        </td>
                                        <td class="nowrap-cell"><?php echo $row['stok_minimum']; ?></td>
                                        <td class="nowrap-cell">
                                            <?php 
                                            if ($row['tanggal_expired']) {
                                                $expired = strtotime($row['tanggal_expired']);
                                                $now = time();
                                                $days_left = ($expired - $now) / (60 * 60 * 24);
                                                
                                                if ($days_left < 0) {
                                                    echo '<span class="badge badge-danger">Expired</span>';
                                                } elseif ($days_left <= 30) {
                                                    echo '<span class="badge badge-warning">' . date('d/m/Y', $expired) . '</span>';
                                                } else {
                                                    echo date('d/m/Y', $expired);
                                                }
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" onclick="editbarang(<?php echo htmlspecialchars(json_encode($row)); ?>)" 
                                                        class="btn btn-warning btn-sm">Edit</button>
                                                <button type="button" onclick="deletebarang(<?php echo (int)$row['id']; ?>)" 
                                                        class="btn btn-danger btn-sm">Hapus</button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Modal -->
    <div id="addModal" class="modal-overlay">
        <div class="modal-card">
            <div class="modal-header">
                <h2>Tambah Barang Baru</h2>
                <button type="button" class="modal-close" onclick="closeAddModal()" aria-label="Tutup">×</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="kode_barang">Kode Barang</label>
                        <input type="text" id="kode_barang" name="kode_barang" required>
                    </div>
                    <div class="form-group">
                        <label for="nama_barang">Nama Barang</label>
                        <input type="text" id="nama_barang" name="nama_barang" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="kategori_id">Kategori</label>
                        <select id="kategori_id" name="kategori_id" required>
                            <option value="">Pilih Kategori</option>
                            <?php while ($row = $kategori_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['nama_kategori']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="satuan">Satuan</label>
                        <input type="text" id="satuan" name="satuan" required placeholder="cth: pcs, botol, sachet, kg">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="harga_beli">Harga Beli</label>
                        <input type="number" id="harga_beli" name="harga_beli" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="harga_jual">Harga Jual</label>
                        <input type="number" id="harga_jual" name="harga_jual" required min="0" step="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="diskon">Diskon Default (Rp)</label>
                        <input type="number" id="diskon" name="diskon" min="0" step="100" value="0">
                    </div>
                    <div class="form-group">
                        <label for="tanggal_expired">Tanggal Expired</label>
                        <input type="date" id="tanggal_expired" name="tanggal_expired">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="stok">Stok</label>
                        <input type="number" id="stok" name="stok" required min="0">
                    </div>
                    <div class="form-group">
                        <label for="stok_minimum">Stok Minimum</label>
                        <input type="number" id="stok_minimum" name="stok_minimum" required min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeAddModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Barang</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal-overlay">
        <div class="modal-card">
            <div class="modal-header">
                <h2>Edit Barang</h2>
                <button type="button" class="modal-close" onclick="closeEditModal()" aria-label="Tutup">×</button>
            </div>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kode_barang">Kode Barang</label>
                        <input type="text" id="edit_kode_barang" name="kode_barang" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_nama_barang">Nama Barang</label>
                        <input type="text" id="edit_nama_barang" name="nama_barang" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_kategori_id">Kategori</label>
                        <select id="edit_kategori_id" name="kategori_id" required>
                            <?php 
                            $kategori_stmt = $kategori->readAll();
                            while ($row = $kategori_stmt->fetch(PDO::FETCH_ASSOC)): 
                            ?>
                                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['nama_kategori']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_satuan">Satuan</label>
                        <input type="text" id="edit_satuan" name="satuan" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_harga_beli">Harga Beli</label>
                        <input type="number" id="edit_harga_beli" name="harga_beli" required min="0" step="100">
                    </div>
                    <div class="form-group">
                        <label for="edit_harga_jual">Harga Jual</label>
                        <input type="number" id="edit_harga_jual" name="harga_jual" required min="0" step="100">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_diskon">Diskon Default (Rp)</label>
                        <input type="number" id="edit_diskon" name="diskon" min="0" step="100" value="0">
                    </div>
                    <div class="form-group">
                        <label for="edit_tanggal_expired">Tanggal Expired</label>
                        <input type="date" id="edit_tanggal_expired" name="tanggal_expired">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_stok">Stok</label>
                        <input type="number" id="edit_stok" name="stok" required min="0">
                    </div>
                    <div class="form-group">
                        <label for="edit_stok_minimum">Stok Minimum</label>
                        <input type="number" id="edit_stok_minimum" name="stok_minimum" required min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_deskripsi">Deskripsi</label>
                    <textarea id="edit_deskripsi" name="deskripsi" rows="3"></textarea>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary">Batal</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }

        function editbarang(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_kode_barang').value = data.kode_barang;
            document.getElementById('edit_nama_barang').value = data.nama_barang;
            document.getElementById('edit_kategori_id').value = data.kategori_id;
            document.getElementById('edit_satuan').value = data.satuan;
            document.getElementById('edit_harga_beli').value = data.harga_beli;
            document.getElementById('edit_harga_jual').value = data.harga_jual;
            document.getElementById('edit_diskon').value = data.diskon || 0;
            document.getElementById('edit_stok').value = data.stok;
            document.getElementById('edit_stok_minimum').value = data.stok_minimum;
            document.getElementById('edit_tanggal_expired').value = data.tanggal_expired || '';
            document.getElementById('edit_deskripsi').value = data.deskripsi || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function filterBarangTable() {
            const filter = document.getElementById('tableSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#barangTable tbody tr');
            let visibleCount = 0;

            rows.forEach(row => {
                if (row.cells.length === 1) return;
                const text = row.textContent.toLowerCase();
                const isMatch = text.includes(filter);
                row.style.display = isMatch ? '' : 'none';
                if (isMatch) visibleCount++;
            });

            document.getElementById('barangCount').textContent = `${visibleCount} Item`;
        }

        function deletebarang(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data barang ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modals when clicking outside
        window.addEventListener('click', function(e) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (e.target === addModal) closeAddModal();
            if (e.target === editModal) closeEditModal();
        });
    </script>
</body>
</html>
