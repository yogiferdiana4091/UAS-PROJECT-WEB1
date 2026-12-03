<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Barang.php';
require_once 'models/Penjualan.php';
require_once 'models/Customer.php';
require_once 'models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();

$barang = new Barang($db);
$penjualan = new Penjualan($db);
$customer = new Customer($db);
$pengaturan = new Pengaturan($db);

// Get PPN setting
$ppn_persen = floatval($pengaturan->get('ppn_persen') ?? 10);

$message = '';
$message_type = '';

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'search_barang':
            $keyword = sanitizeInput($_GET['keyword']);
            $stmt = $barang->search($keyword);
            $results = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $results[] = $row;
            }
            echo json_encode($results);
            exit;
            
        case 'get_barang':
            $barang_id = sanitizeInput($_GET['barang_id']);
            $barang->id = $barang_id;
            if ($barang->readOne()) {
                echo json_encode([
                    'id' => $barang->id,
                    'kode_barang' => $barang->kode_barang,
                    'nama_barang' => $barang->nama_barang,
                    'harga_jual' => $barang->harga_jual,
                    'diskon' => $barang->diskon ?? 0,
                    'stok' => $barang->stok
                ]);
            } else {
                echo json_encode(['error' => 'barang tidak ditemukan']);
            }
            exit;
    }
}

// Handle transaction submission
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'process_transaction') {
    try {
        $db->beginTransaction();
        
        // Create penjualan record
        $penjualan->no_transaksi = $penjualan->generateNoTransaksi();
        $penjualan->user_id = $_SESSION['user_id'];
        $penjualan->customer_id = !empty($_POST['customer_id']) ? sanitizeInput($_POST['customer_id']) : null;
        $penjualan->diskon = sanitizeInput($_POST['diskon']);
        $penjualan->ppn = sanitizeInput($_POST['ppn']);
        $penjualan->total_harga = sanitizeInput($_POST['total_harga']);
        $penjualan->total_bayar = sanitizeInput($_POST['total_bayar']);
        $penjualan->kembalian = sanitizeInput($_POST['kembalian']);
        $penjualan->note = !empty($_POST['note']) ? sanitizeInput($_POST['note']) : null;
        
        if (!$penjualan->create()) {
            throw new Exception('Gagal membuat transaksi');
        }
        
        $penjualan_id = $db->lastInsertId();
        
        // Process detail penjualan
        $items = json_decode($_POST['items'], true);
        foreach ($items as $item) {
            // Insert detail penjualan
            $detail_query = "INSERT INTO detail_penjualan (penjualan_id, barang_id, jumlah, harga_satuan, diskon, subtotal) 
                             VALUES (:penjualan_id, :barang_id, :jumlah, :harga_satuan, :diskon, :subtotal)";
            $detail_stmt = $db->prepare($detail_query);
            $detail_stmt->bindParam(':penjualan_id', $penjualan_id);
            $detail_stmt->bindParam(':barang_id', $item['id']);
            $detail_stmt->bindParam(':jumlah', $item['quantity']);
            $detail_stmt->bindParam(':harga_satuan', $item['price']);
            $item_diskon = isset($item['diskon']) ? $item['diskon'] : 0;
            $detail_stmt->bindParam(':diskon', $item_diskon);
            $detail_stmt->bindParam(':subtotal', $item['subtotal']);
            
            if (!$detail_stmt->execute()) {
                throw new Exception('Gagal menyimpan detail penjualan');
            }
            
            // Update stok barang
            $barang->updateStok($item['id'], -$item['quantity']);
        }
        
        $db->commit();
        
        // Redirect to receipt
        header('Location: struk.php?id=' . $penjualan_id);
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $message = 'Error: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Get all customer for dropdown
$customer_stmt = $customer->readAll();
$customer_stmt->execute();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penjualan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .pos-container {
            display: grid;
            grid-template-columns: 1fr 410px;
            gap: 20px;
            align-items: start;
        }

        .product-section {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            padding: 20px;
            min-height: calc(100vh - 135px);
        }

        .product-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .search-box {
            position: relative;
            flex: 1;
            min-width: 220px;
        }

        .search-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            display: inline-flex;
            pointer-events: none;
        }

        .search-box input {
            width: 100%;
            padding: 11px 38px 11px 42px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14.5px;
            color: #0f172a;
            transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
        }

        .search-box input:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--color-primary, #4f46e5);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12);
        }

        .search-clear {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: #e2e8f0;
            color: #475569;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 12px;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .product-count {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            background: #f1f5f9;
            padding: 7px 12px;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(185px, 1fr));
            gap: 14px;
        }

        .product-card {
            position: relative;
            background: #ffffff;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            cursor: pointer;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
        }

        .product-card:hover {
            transform: translateY(-2px);
            border-color: var(--color-primary, #4f46e5);
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.12);
        }

        .product-card.in-cart {
            border-color: #10b981;
            background: #f0fdf4;
        }

        .product-card.out-of-stock {
            opacity: 0.58;
            background: #f8fafc;
            cursor: not-allowed;
        }

        .product-card.out-of-stock:hover {
            transform: none;
            border-color: #e2e8f0;
            box-shadow: none;
        }

        .product-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 6px;
        }

        .product-name {
            font-weight: 600;
            font-size: 14.5px;
            color: #0f172a;
            line-height: 1.35;
        }

        .cart-qty-badge {
            background: #10b981;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .product-price {
            color: #059669;
            font-weight: 700;
            font-size: 15.5px;
        }

        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 6px;
        }

        .product-stock {
            font-size: 12px;
            color: #64748b;
        }

        .stock-pill {
            font-size: 11px;
            font-weight: 600;
            padding: 2px 7px;
            border-radius: 9999px;
        }

        .stock-pill.ok { background: #dcfce7; color: #166534; }
        .stock-pill.low { background: #fef3c7; color: #92400e; }
        .stock-pill.empty { background: #fee2e2; color: #991b1b; }

        /* Cart Panel */
        .cart-section {
            position: sticky;
            top: 86px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            max-height: calc(100vh - 106px);
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 12px;
            border-bottom: 1px solid #e2e8f0;
            margin-bottom: 12px;
        }

        .cart-header h3 {
            font-size: 16.5px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .btn-clear-cart {
            background: transparent;
            border: 1px solid #fecaca;
            color: #dc2626;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s ease;
        }

        .btn-clear-cart:hover {
            background: #fef2f2;
        }

        .cart-items {
            flex: 1;
            overflow-y: auto;
            min-height: 110px;
            margin-bottom: 12px;
            padding-right: 4px;
        }

        .cart-items::-webkit-scrollbar {
            width: 5px;
        }

        .cart-items::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 10px;
        }

        .cart-items::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .cart-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 10px;
        }

        .item-header-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 8px;
        }

        .item-info {
            flex: 1;
            min-width: 0;
        }

        .item-name {
            font-weight: 600;
            font-size: 13.5px;
            color: #0f172a;
            margin-bottom: 3px;
            word-wrap: break-word;
        }

        .item-price-row {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            font-size: 12px;
            color: #64748b;
        }

        .item-diskon-badge {
            background: #fee2e2;
            color: #b91c1c;
            padding: 1px 7px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
        }

        .item-subtotal {
            font-weight: 700;
            color: #059669;
            font-size: 13.5px;
            white-space: nowrap;
        }

        .item-controls-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-top: 8px;
            border-top: 1px dashed #e2e8f0;
        }

        .quantity-control {
            display: inline-flex;
            align-items: center;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 2px;
        }

        .quantity-control button {
            width: 26px;
            height: 26px;
            border: none;
            background: #f1f5f9;
            cursor: pointer;
            border-radius: 6px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .quantity-control button:hover {
            background: #e2e8f0;
        }

        .quantity-control input {
            width: 38px;
            text-align: center;
            border: none;
            padding: 2px;
            font-size: 13px;
            font-weight: 600;
            background: transparent;
        }

        .diskon-input-group {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 3px 8px;
            font-size: 11.5px;
            color: #64748b;
        }

        .diskon-input-group input {
            width: 62px;
            border: none;
            padding: 2px;
            font-size: 12px;
            text-align: right;
            background: transparent;
            color: #0f172a;
        }

        .btn-remove {
            padding: 6px 9px;
            background: #fee2e2;
            color: #dc2626;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: background 0.2s ease;
        }

        .btn-remove:hover {
            background: #fecaca;
        }

        .empty-cart {
            text-align: center;
            padding: 26px 12px;
            color: #64748b;
        }

        .empty-cart-icon {
            font-size: 32px;
            margin-bottom: 6px;
            opacity: 0.7;
        }

        .cart-bottom {
            border-top: 1px solid #e2e8f0;
            padding-top: 12px;
            overflow-y: auto;
        }

        .cart-summary {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 12px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            color: #475569;
            margin-bottom: 5px;
        }

        .summary-row:last-child {
            margin-bottom: 0;
        }

        .summary-row.total {
            font-weight: 700;
            font-size: 16px;
            color: #0f172a;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
            margin-top: 6px;
        }

        .payment-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 8px;
        }

        .payment-section .field-group {
            margin-bottom: 8px;
        }

        .payment-section label {
            display: block;
            margin-bottom: 4px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
        }

        .payment-section input,
        .payment-section select {
            width: 100%;
            padding: 9px 11px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 8px;
            font-size: 13.5px;
            color: #0f172a;
        }

        .payment-section input:focus,
        .payment-section select:focus {
            outline: none;
            background: #ffffff;
            border-color: var(--color-primary, #4f46e5);
        }

        .quick-cash {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 8px;
        }

        .quick-cash-btn {
            flex: 1;
            min-width: 68px;
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #334155;
            border-radius: 7px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }

        .quick-cash-btn:hover {
            background: #eef2ff;
            border-color: var(--color-primary, #4f46e5);
            color: var(--color-primary, #4f46e5);
        }

        .change-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 700;
            color: #166534;
            margin-bottom: 8px;
        }

        .btn-process {
            width: 100%;
            padding: 12px 16px;
            background: #10b981;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.15s ease;
        }

        .btn-process:hover:not(:disabled) {
            background: #059669;
            transform: translateY(-1px);
        }

        .btn-process:disabled {
            background: #cbd5e1;
            color: #64748b;
            cursor: not-allowed;
        }

        @media (max-width: 1024px) {
            .pos-container {
                grid-template-columns: 1fr;
            }

            .cart-section {
                position: static;
                max-height: none;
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
                <h1>Point of Sale (POS)</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['nama_lengkap'], 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></div>
                        <div class="user-role"><?php echo ucfirst($_SESSION['user_role']); ?></div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="content">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

                <div class="pos-container">
                    <!-- Product Section -->
                    <div class="product-section">
                        <div class="product-toolbar">
                            <div class="search-box">
                                <span class="search-icon" aria-hidden="true">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <circle cx="11" cy="11" r="8"></circle>
                                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                </span>
                                <input type="text" id="searchInput" placeholder="Cari nama atau kode barang..." onkeyup="handleSearchInput()">
                                <button type="button" class="search-clear" id="searchClearBtn" onclick="clearSearch()" aria-label="Hapus pencarian">✕</button>
                            </div>
                            <span class="product-count" id="productCount">0 Barang</span>
                        </div>

                        <div id="productGrid" class="product-grid">
                            <!-- Products will be loaded here -->
                        </div>
                    </div>

                    <!-- Cart Section -->
                    <div class="cart-section">
                        <div class="cart-header">
                            <h3>Keranjang Belanja</h3>
                            <button type="button" class="btn-clear-cart" id="clearCartBtn" onclick="clearCart()" style="display: none;">
                                Kosongkan
                            </button>
                        </div>

                        <div class="cart-items" id="cartItems">
                            <div class="empty-cart">
                                <div class="empty-cart-icon">🛒</div>
                                <p style="font-size: 14px; margin: 0;">Keranjang kosong</p>
                            </div>
                        </div>

                        <div class="cart-bottom">
                            <div class="cart-summary">
                                <div class="summary-row">
                                    <span>Subtotal</span>
                                    <span id="subtotal">Rp 0</span>
                                </div>
                                <div class="summary-row">
                                    <span>Diskon</span>
                                    <span id="diskonDisplay">Rp 0</span>
                                </div>
                                <div class="summary-row">
                                    <span>PPN (<?php echo $ppn_persen; ?>%)</span>
                                    <span id="ppn">Rp 0</span>
                                </div>
                                <div class="summary-row total">
                                    <span>Total</span>
                                    <span id="total">Rp 0</span>
                                </div>
                            </div>

                            <div class="payment-section">
                                <div class="payment-row-2">
                                    <div class="field-group">
                                        <label for="customer_id">Customer</label>
                                        <select id="customer_id" name="customer_id">
                                            <option value="">Umum / Pilih</option>
                                            <?php 
                                            while ($row = $customer_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                                <option value="<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['nama_customer']); ?></option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="field-group">
                                        <label for="diskonInput">Diskon (Rp)</label>
                                        <input type="number" id="diskonInput" placeholder="0" value="0" min="0" onkeyup="updateSummary()" onchange="updateSummary()">
                                    </div>
                                </div>

                                <div class="field-group">
                                    <label for="paymentInput">Jumlah Bayar</label>
                                    <input type="number" id="paymentInput" placeholder="Masukkan nominal bayar" min="0" onkeyup="calculateChange()" onchange="calculateChange()">
                                </div>

                                <div class="quick-cash">
                                    <button type="button" class="quick-cash-btn" onclick="setExactPayment()">Uang Pas</button>
                                    <button type="button" class="quick-cash-btn" onclick="setPaymentAmount(20000)">20.000</button>
                                    <button type="button" class="quick-cash-btn" onclick="setPaymentAmount(50000)">50.000</button>
                                    <button type="button" class="quick-cash-btn" onclick="setPaymentAmount(100000)">100.000</button>
                                </div>

                                <div class="change-row">
                                    <span>Kembalian</span>
                                    <span id="change">Rp 0</span>
                                </div>

                                <div class="field-group">
                                    <input type="text" id="note" placeholder="Catatan transaksi (opsional)">
                                </div>

                                <button class="btn-process" id="processBtn" onclick="processTransaction()" disabled>
                                    Proses Transaksi
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        let cart = [];
        let products = [];

        // Load products on page load
        window.onload = function() {
            searchProducts();
        };

        function handleSearchInput() {
            const input = document.getElementById('searchInput');
            const clearBtn = document.getElementById('searchClearBtn');
            clearBtn.style.display = input.value.trim() ? 'inline-flex' : 'none';
            searchProducts();
        }

        function clearSearch() {
            const input = document.getElementById('searchInput');
            input.value = '';
            document.getElementById('searchClearBtn').style.display = 'none';
            searchProducts();
            input.focus();
        }

        function searchProducts() {
            const keyword = document.getElementById('searchInput').value;
            
            fetch(`penjualan.php?action=search_barang&keyword=${encodeURIComponent(keyword)}`)
                .then(response => response.json())
                .then(data => {
                    products = data;
                    displayProducts(data);
                })
                .catch(error => console.error('Error:', error));
        }

        function displayProducts(productList) {
            const grid = document.getElementById('productGrid');
            const countLabel = document.getElementById('productCount');
            grid.innerHTML = '';
            countLabel.textContent = `${productList.length} Barang`;

            if (productList.length === 0) {
                grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 40px 20px; color: #64748b;">Barang tidak ditemukan</div>';
                return;
            }

            productList.forEach(product => {
                const stok = parseInt(product.stok) || 0;
                const stokMin = parseInt(product.stok_minimum) || 5;
                const cartItem = cart.find(item => item.id === product.id);
                const isOutOfStock = stok <= 0;

                const productCard = document.createElement('div');
                productCard.className = 'product-card'
                    + (isOutOfStock ? ' out-of-stock' : '')
                    + (cartItem ? ' in-cart' : '');
                if (!isOutOfStock) {
                    productCard.onclick = () => addToCart(product);
                }

                let stockClass = 'ok';
                let stockLabel = 'Tersedia';
                if (isOutOfStock) {
                    stockClass = 'empty';
                    stockLabel = 'Habis';
                } else if (stok <= stokMin) {
                    stockClass = 'low';
                    stockLabel = 'Menipis';
                }

                productCard.innerHTML = `
                    <div class="product-top">
                        <div class="product-name">${product.nama_barang}</div>
                        ${cartItem ? `<span class="cart-qty-badge">×${cartItem.quantity}</span>` : ''}
                    </div>
                    <div class="product-price">${formatCurrency(product.harga_jual)}</div>
                    <div class="product-footer">
                        <span class="product-stock">Stok: ${stok} ${product.satuan}</span>
                        <span class="stock-pill ${stockClass}">${stockLabel}</span>
                    </div>
                `;
                
                grid.appendChild(productCard);
            });
        }

        function addToCart(product) {
            if (product.stok <= 0) {
                alert('Stok barang habis!');
                return;
            }

            const existingItem = cart.find(item => item.id === product.id);
            
            if (existingItem) {
                if (existingItem.quantity < product.stok) {
                    existingItem.quantity++;
                } else {
                    alert('Stok tidak mencukupi!');
                    return;
                }
                if (existingItem.diskon === undefined || existingItem.diskon === 0) {
                    existingItem.diskon = parseFloat(product.diskon || 0);
                }
            } else {
                cart.push({
                    id: product.id,
                    kode_barang: product.kode_barang,
                    nama_barang: product.nama_barang,
                    price: parseFloat(product.harga_jual),
                    diskon: parseFloat(product.diskon || 0),
                    quantity: 1,
                    max_stock: product.stok
                });
            }
            
            updateCartDisplay();
        }

        function clearCart() {
            if (cart.length > 0 && confirm('Kosongkan seluruh keranjang belanja?')) {
                cart = [];
                updateCartDisplay();
            }
        }

        function updateCartDisplay() {
            const cartItems = document.getElementById('cartItems');
            const clearCartBtn = document.getElementById('clearCartBtn');
            clearCartBtn.style.display = cart.length > 0 ? 'inline-block' : 'none';
            
            if (cart.length === 0) {
                cartItems.innerHTML = `
                    <div class="empty-cart">
                        <div class="empty-cart-icon">🛒</div>
                        <p style="font-size: 13.5px; margin: 0; font-weight: 600;">Keranjang kosong</p>
                        <p style="font-size: 12px; margin: 4px 0 0 0; opacity: 0.75;">Klik barang di sebelah kiri untuk menambahkan</p>
                    </div>
                `;
                displayProducts(products);
                updateSummary();
                return;
            }

            cartItems.innerHTML = '';
            
            cart.forEach((item, index) => {
                const cartItem = document.createElement('div');
                cartItem.className = 'cart-item';
                
                const itemSubtotal = Math.max(0, (item.price * item.quantity) - (item.diskon || 0));
                
                cartItem.innerHTML = `
                    <div class="item-header-row">
                        <div class="item-info">
                            <div class="item-name">${item.nama_barang}</div>
                            <div class="item-price-row">
                                <span>${formatCurrency(item.price)} × ${item.quantity}</span>
                                ${item.diskon > 0 ? `<span class="item-diskon-badge">-${formatCurrency(item.diskon)}</span>` : ''}
                            </div>
                        </div>
                        <div class="item-subtotal">${formatCurrency(itemSubtotal)}</div>
                    </div>
                    <div class="item-controls-bar">
                        <div class="quantity-control">
                            <button type="button" onclick="updateQuantity(${index}, -1)" title="Kurangi">−</button>
                            <input type="number" value="${item.quantity}" min="1" max="${item.max_stock}" 
                                   onchange="setQuantity(${index}, this.value)">
                            <button type="button" onclick="updateQuantity(${index}, 1)" title="Tambah">+</button>
                        </div>
                        <div class="diskon-input-group" title="Diskon per item (Rp)">
                            <span>Disc</span>
                            <input type="number" value="${item.diskon || 0}" min="0" step="100" 
                                   placeholder="0"
                                   onchange="updateItemDiskon(${index}, this.value)">
                        </div>
                        <button type="button" onclick="removeFromCart(${index})" class="btn-remove" title="Hapus item">Hapus</button>
                    </div>
                `;
                
                cartItems.appendChild(cartItem);
            });

            displayProducts(products);
            updateSummary();
        }

        function getCurrentTotal() {
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);
            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            return subtotalAfterDiskon * (1 + (ppnPersen / 100));
        }

        function setExactPayment() {
            const total = Math.ceil(getCurrentTotal());
            document.getElementById('paymentInput').value = total;
            calculateChange();
        }

        function setPaymentAmount(amount) {
            document.getElementById('paymentInput').value = amount;
            calculateChange();
        }

        function updateQuantity(index, change) {
            const item = cart[index];
            const newQuantity = item.quantity + change;
            
            if (newQuantity >= 1 && newQuantity <= item.max_stock) {
                item.quantity = newQuantity;
                updateCartDisplay();
            }
        }

        function setQuantity(index, value) {
            const item = cart[index];
            const newQuantity = parseInt(value);
            
            if (newQuantity >= 1 && newQuantity <= item.max_stock) {
                item.quantity = newQuantity;
                updateCartDisplay();
            }
        }

        function removeFromCart(index) {
            cart.splice(index, 1);
            updateCartDisplay();
        }

        function updateItemDiskon(index, diskonValue) {
            const item = cart[index];
            item.diskon = parseFloat(diskonValue) || 0;
            updateCartDisplay();
        }

        function updateSummary() {
            // Hitung subtotal dengan diskon per item
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);
            
            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            const ppn = subtotalAfterDiskon * (ppnPersen / 100);
            const total = subtotalAfterDiskon + ppn;
            
            document.getElementById('subtotal').textContent = formatCurrency(subtotal);
            document.getElementById('diskonDisplay').textContent = formatCurrency(diskon);
            document.getElementById('ppn').textContent = formatCurrency(ppn);
            document.getElementById('total').textContent = formatCurrency(total);
            
            calculateChange();
        }

        function calculateChange() {
            // Hitung subtotal dengan diskon per item
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);
            
            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            const totalWithPPN = subtotalAfterDiskon * (1 + (ppnPersen / 100));
            const payment = parseFloat(document.getElementById('paymentInput').value) || 0;
            const change = payment - totalWithPPN;
            
            document.getElementById('change').textContent = formatCurrency(Math.max(0, change));
            
            const processBtn = document.getElementById('processBtn');
            processBtn.disabled = cart.length === 0 || payment < totalWithPPN;
        }

        function processTransaction() {
            // Hitung subtotal dengan diskon per item
            const subtotal = cart.reduce((sum, item) => {
                const itemSubtotal = (item.price * item.quantity) - (item.diskon || 0);
                return sum + Math.max(0, itemSubtotal);
            }, 0);
            
            const diskon = parseFloat(document.getElementById('diskonInput').value) || 0;
            const subtotalAfterDiskon = Math.max(0, subtotal - diskon);
            const ppnPersen = <?php echo $ppn_persen; ?>;
            const ppn = subtotalAfterDiskon * (ppnPersen / 100);
            const totalWithPPN = subtotalAfterDiskon + ppn;
            const payment = parseFloat(document.getElementById('paymentInput').value);
            const change = payment - totalWithPPN;
            const customerId = document.getElementById('customer_id').value;
            const note = document.getElementById('note').value;
            
            if (payment < totalWithPPN) {
                alert('Jumlah bayar kurang!');
                return;
            }
            
            // Calculate subtotal for each item (with item discount, without PPN)
            cart.forEach(item => {
                item.subtotal = Math.max(0, (item.price * item.quantity) - (item.diskon || 0));
            });
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="process_transaction">
                <input type="hidden" name="items" value='${JSON.stringify(cart)}'>
                <input type="hidden" name="customer_id" value="${customerId}">
                <input type="hidden" name="diskon" value="${diskon}">
                <input type="hidden" name="ppn" value="${ppn}">
                <input type="hidden" name="total_harga" value="${totalWithPPN}">
                <input type="hidden" name="total_bayar" value="${payment}">
                <input type="hidden" name="kembalian" value="${change}">
                <input type="hidden" name="note" value="${note}">
            `;
            
            document.body.appendChild(form);
            form.submit();
        }

        function formatCurrency(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
        }
    </script>
</body>
</html>
