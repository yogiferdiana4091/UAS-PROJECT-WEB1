<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';

$database = new Database();
$db = $database->getConnection();

$penjualan = new Penjualan($db);

// Get filter parameters
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get laporan data
$stmt = $penjualan->getLaporanPenjualan($start_date, $end_date);

// Calculate summary
$total_penjualan = 0;
$total_diskon = 0;
$total_transaksi = 0;
$laporan_data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $total_penjualan += $row['total_harga'];
    $total_diskon += $row['diskon'] ?? 0;
    $total_transaksi++;
    $laporan_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .filter-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            padding: 20px 24px;
            margin-bottom: 24px;
        }

        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .filter-header h3 {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .preset-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .preset-btn {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            color: #475569;
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .preset-btn:hover {
            background: #eef2ff;
            border-color: var(--color-primary, #4f46e5);
            color: var(--color-primary, #4f46e5);
        }

        .filter-form {
            display: flex;
            gap: 14px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .filter-form .form-group {
            margin-bottom: 0;
            min-width: 190px;
            flex: 1;
            max-width: 240px;
        }

        .filter-form .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .filter-form input[type="date"] {
            padding: 10px 12px;
            border: 1.5px solid #e2e8f0;
            border-radius: 9px;
            background: #f8fafc;
            font-size: 13.5px;
            color: #0f172a;
        }

        .filter-form input[type="date"]:focus {
            background: #ffffff;
            border-color: var(--color-primary, #4f46e5);
        }

        .filter-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-actions .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            padding: 10px 18px;
            border-radius: 9px;
            min-width: 110px;
            font-weight: 600;
        }

        .laporan-summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .laporan-summary-grid .card-value {
            font-size: 24px;
        }

        .laporan-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            width: 100%;
        }

        .laporan-toolbar-left {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .periode-badge {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            padding: 4px 10px;
            border-radius: 9999px;
        }

        .table-search-box {
            position: relative;
        }

        .table-search-box input {
            padding: 8px 14px 8px 34px;
            border: 1.5px solid #cbd5e1;
            border-radius: 8px;
            font-size: 13px;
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

        .laporan-table th,
        .laporan-table td {
            padding: 13px 16px;
            white-space: nowrap;
            vertical-align: middle;
        }

        .trx-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-weight: 600;
            font-size: 13px;
            color: #0f172a;
            background: #f1f5f9;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .price-strong {
            font-weight: 700;
            color: #0f172a;
        }

        .btn-struk {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .print-only-header {
            display: none;
        }

        @media (max-width: 1150px) {
            .laporan-summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .laporan-summary-grid {
                grid-template-columns: 1fr;
            }

            .filter-form .form-group {
                max-width: none;
                width: 100%;
            }
        }

        @media print {
            .sidebar,
            .top-nav,
            .filter-card,
            .laporan-summary-grid,
            .table-search-box,
            .col-aksi {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                background: #ffffff !important;
            }

            .content {
                padding: 0 !important;
            }

            .print-only-header {
                display: block;
                margin-bottom: 16px;
                padding-bottom: 10px;
                border-bottom: 2px solid #000000;
            }

            .print-only-header h2 {
                margin: 0 0 4px;
                font-size: 18px;
            }

            .print-only-header p {
                margin: 0;
                font-size: 12px;
                color: #333333;
            }

            .table-container {
                box-shadow: none !important;
                border: 1px solid #cbd5e1 !important;
            }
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
                <h1>Laporan Penjualan</h1>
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
                <div class="print-only-header">
                    <h2>Laporan Penjualan - <?php echo htmlspecialchars(APP_NAME); ?></h2>
                    <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></p>
                </div>

                <!-- Filter Section -->
                <div class="filter-card">
                    <div class="filter-header">
                        <h3>Filter Laporan</h3>
                        <div class="preset-buttons">
                            <button type="button" class="preset-btn" onclick="setDatePreset('today')">Hari Ini</button>
                            <button type="button" class="preset-btn" onclick="setDatePreset('week')">7 Hari Terakhir</button>
                            <button type="button" class="preset-btn" onclick="setDatePreset('month')">Bulan Ini</button>
                        </div>
                    </div>
                    <form method="GET" id="filterForm" class="filter-form">
                        <div class="form-group">
                            <label for="start_date">Tanggal Mulai</label>
                            <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
                        </div>
                        <div class="form-group">
                            <label for="end_date">Tanggal Selesai</label>
                            <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                                <span>Filter</span>
                            </button>
                            <button type="button" onclick="window.print()" class="btn btn-secondary">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 6 2 18 2 18 9"></polyline>
                                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                                    <rect x="6" y="14" width="12" height="8"></rect>
                                </svg>
                                <span>Cetak</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Summary Cards -->
                <div class="laporan-summary-grid">
                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon primary" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="6" width="20" height="12" rx="2"></rect>
                                    <circle cx="12" cy="12" r="2"></circle>
                                    <path d="M6 12h.01M18 12h.01"></path>
                                </svg>
                            </div>
                            <div class="card-title">Total Penjualan</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_penjualan); ?></div>
                        <div class="card-subtitle">Periode: <?php echo date('d/m/Y', strtotime($start_date)) . ' - ' . date('d/m/Y', strtotime($end_date)); ?></div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon success" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                    <polyline points="14 2 14 8 20 8"></polyline>
                                    <line x1="16" y1="13" x2="8" y2="13"></line>
                                    <line x1="16" y1="17" x2="8" y2="17"></line>
                                </svg>
                            </div>
                            <div class="card-title">Total Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo $total_transaksi; ?></div>
                        <div class="card-subtitle">Jumlah transaksi dalam periode</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon warning" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                                    <polyline points="17 6 23 6 23 12"></polyline>
                                </svg>
                            </div>
                            <div class="card-title">Rata-rata Transaksi</div>
                        </div>
                        <div class="card-value"><?php echo $total_transaksi > 0 ? formatCurrency($total_penjualan / $total_transaksi) : 'Rp 0'; ?></div>
                        <div class="card-subtitle">Nilai rata-rata per transaksi</div>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-header">
                            <div class="card-icon danger" aria-hidden="true">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                                </svg>
                            </div>
                            <div class="card-title">Total Diskon</div>
                        </div>
                        <div class="card-value"><?php echo formatCurrency($total_diskon); ?></div>
                        <div class="card-subtitle">Total diskon diberikan</div>
                    </div>
                </div>

                <!-- Laporan Table -->
                <div class="table-container">
                    <div class="table-header">
                        <div class="laporan-toolbar">
                            <div class="laporan-toolbar-left">
                                <h3 class="table-title">Detail Laporan Penjualan</h3>
                                <span class="periode-badge" id="laporanCount"><?php echo $total_transaksi; ?> Transaksi</span>
                            </div>
                            <div class="table-search-box">
                                <span class="table-search-icon" aria-hidden="true">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </span>
                                <input type="text" id="laporanSearch" placeholder="Cari no. transaksi atau kasir..." onkeyup="filterLaporanTable()">
                            </div>
                        </div>
                    </div>
                    <div class="table-scroll">
                        <table class="table laporan-table" id="laporanTable">
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Kasir</th>
                                    <th>Diskon</th>
                                    <th>Total Harga</th>
                                    <th>Total Bayar</th>
                                    <th>Kembalian</th>
                                    <th>Tanggal</th>
                                    <th class="col-aksi">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($laporan_data)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 30px; color: #64748b;">
                                            Tidak ada data penjualan untuk periode yang dipilih
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($laporan_data as $row): ?>
                                    <tr>
                                        <td><span class="trx-code"><?php echo htmlspecialchars($row['no_transaksi']); ?></span></td>
                                        <td><?php echo htmlspecialchars($row['kasir']); ?></td>
                                        <td><?php echo formatCurrency($row['diskon'] ?? 0); ?></td>
                                        <td class="price-strong"><?php echo formatCurrency($row['total_harga']); ?></td>
                                        <td><?php echo formatCurrency($row['total_bayar']); ?></td>
                                        <td><?php echo formatCurrency($row['kembalian']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_penjualan'])); ?></td>
                                        <td class="col-aksi">
                                            <a href="struk.php?id=<?php echo (int)$row['id']; ?>" 
                                               class="btn btn-info btn-sm btn-struk" target="_blank">
                                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                    <polyline points="14 2 14 8 20 8"></polyline>
                                                </svg>
                                                <span>Struk</span>
                                            </a>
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

    <script>
        function formatDateInput(date) {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        }

        function setDatePreset(type) {
            const today = new Date();
            let start = new Date(today);

            if (type === 'week') {
                start.setDate(today.getDate() - 6);
            } else if (type === 'month') {
                start = new Date(today.getFullYear(), today.getMonth(), 1);
            }

            document.getElementById('start_date').value = formatDateInput(start);
            document.getElementById('end_date').value = formatDateInput(today);
            document.getElementById('filterForm').submit();
        }

        function filterLaporanTable() {
            const filter = document.getElementById('laporanSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#laporanTable tbody tr');
            let visibleCount = 0;

            rows.forEach(row => {
                if (row.cells.length === 1) return;
                const text = row.textContent.toLowerCase();
                const isMatch = text.includes(filter);
                row.style.display = isMatch ? '' : 'none';
                if (isMatch) visibleCount++;
            });

            document.getElementById('laporanCount').textContent = `${visibleCount} Transaksi`;
        }
    </script>
</body>
</html>
