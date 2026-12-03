<?php
require_once 'config/config.php';

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Sistem Point of Sale Modern</title>
    <style>
        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --accent: #7c3aed;
            --bg-light: #f8fafc;
            --surface: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #475569;
            --border-light: #e2e8f0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, BlinkMacSystemFont, Roboto, sans-serif;
            line-height: 1.6;
            color: var(--text-dark);
            background-color: var(--bg-light);
            overflow-x: hidden;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }

        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 1000;
            padding: 1rem 0;
            background: rgba(55, 48, 163, 0.35);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.14);
            transition: background 0.3s ease, box-shadow 0.3s ease, padding 0.3s ease;
        }

        .navbar.scrolled {
            background: rgba(30, 27, 75, 0.92);
            box-shadow: 0 8px 30px rgba(15, 23, 42, 0.18);
            padding: 0.8rem 0;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            display: inline-flex;
            align-items: center;
            gap: 0.7rem;
            font-size: 1.25rem;
            font-weight: 700;
            color: #ffffff;
            text-decoration: none;
            letter-spacing: -0.02em;
        }

        .logo-badge {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a:not(.btn-login) {
            color: rgba(255, 255, 255, 0.88);
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .nav-links a:not(.btn-login):hover {
            color: #ffffff;
        }

        .btn-login {
            background: #ffffff;
            color: var(--primary);
            padding: 0.55rem 1.4rem;
            border-radius: 9999px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.12);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            background: #f8fafc;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.2);
        }

        /* Hero Section */
        .hero {
            position: relative;
            background: linear-gradient(135deg, #4338ca 0%, #5b21b6 50%, #7c3aed 100%);
            color: #ffffff;
            padding: 130px 0 90px;
            overflow: hidden;
        }

        /* Soft ambient glow & subtle grid pattern */
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                radial-gradient(circle at 18% 25%, rgba(255, 255, 255, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 82% 75%, rgba(167, 139, 250, 0.28) 0%, transparent 48%),
                linear-gradient(rgba(255, 255, 255, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
            background-size: auto, auto, 44px 44px, 44px 44px;
            pointer-events: none;
        }

        .hero-grid {
            position: relative;
            z-index: 1;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 3.5rem;
            align-items: center;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.24);
            padding: 0.4rem 0.95rem;
            border-radius: 9999px;
            font-size: 0.85rem;
            font-weight: 600;
            letter-spacing: 0.01em;
            margin-bottom: 1.4rem;
            animation: fadeInUp 0.7s ease both;
        }

        .hero-badge-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #34d399;
            box-shadow: 0 0 0 4px rgba(52, 211, 153, 0.25);
        }

        .hero h1 {
            font-size: clamp(2.2rem, 3.8vw, 3.35rem);
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.025em;
            margin-bottom: 1.25rem;
            animation: fadeInUp 0.7s ease 0.1s both;
        }

        .hero h1 span {
            color: #ddd6fe;
        }

        .hero p {
            font-size: 1.12rem;
            color: rgba(255, 255, 255, 0.88);
            max-width: 540px;
            margin-bottom: 2rem;
            line-height: 1.7;
            animation: fadeInUp 0.7s ease 0.2s both;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 2rem;
            animation: fadeInUp 0.7s ease 0.3s both;
        }

        .btn-primary {
            background: #ffffff;
            color: var(--primary);
            padding: 0.9rem 2rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.18);
            transition: transform 0.25s ease, box-shadow 0.25s ease, background 0.25s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            background: #f8fafc;
            box-shadow: 0 14px 30px rgba(15, 23, 42, 0.24);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            padding: 0.9rem 1.8rem;
            border: 1.5px solid rgba(255, 255, 255, 0.35);
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            backdrop-filter: blur(8px);
            transition: all 0.25s ease;
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            border-color: #ffffff;
            transform: translateY(-2px);
        }

        .hero-highlights {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            font-size: 0.9rem;
            color: rgba(255, 255, 255, 0.85);
            animation: fadeInUp 0.7s ease 0.4s both;
        }

        .hero-highlight-item {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
        }

        /* Hero POS Preview Card */
        .hero-preview {
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 20px;
            padding: 1.25rem;
            backdrop-filter: blur(16px);
            box-shadow: 0 25px 50px rgba(15, 23, 42, 0.28);
            animation: fadeInUp 0.8s ease 0.25s both;
        }

        .preview-window {
            background: #ffffff;
            color: var(--text-dark);
            border-radius: 14px;
            overflow: hidden;
        }

        .preview-topbar {
            background: #f1f5f9;
            padding: 0.7rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border-light);
        }

        .preview-dots {
            display: flex;
            gap: 0.4rem;
        }

        .preview-dots span {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #cbd5e1;
        }

        .preview-dots span:nth-child(1) { background: #f87171; }
        .preview-dots span:nth-child(2) { background: #fbbf24; }
        .preview-dots span:nth-child(3) { background: #34d399; }

        .preview-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        .preview-body {
            padding: 1.25rem;
        }

        .preview-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .preview-stat-card {
            background: #f8fafc;
            border: 1px solid var(--border-light);
            border-radius: 10px;
            padding: 0.85rem;
        }

        .preview-stat-card small {
            display: block;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 0.2rem;
        }

        .preview-stat-card strong {
            font-size: 1.1rem;
            color: var(--text-dark);
        }

        .preview-stat-tag {
            display: inline-block;
            font-size: 0.7rem;
            font-weight: 600;
            color: #059669;
            background: #d1fae5;
            padding: 0.1rem 0.45rem;
            border-radius: 9999px;
            margin-top: 0.25rem;
        }

        .preview-cart {
            border: 1px solid var(--border-light);
            border-radius: 10px;
            padding: 0.85rem;
        }

        .preview-cart-title {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 0.6rem;
        }

        .preview-cart-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.88rem;
            padding: 0.4rem 0;
            border-bottom: 1px dashed var(--border-light);
        }

        .preview-cart-row:last-of-type {
            border-bottom: none;
        }

        .preview-cart-total {
            margin-top: 0.65rem;
            padding-top: 0.65rem;
            border-top: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--primary);
        }

        /* Features Section */
        .features {
            padding: 90px 0;
            background: var(--bg-light);
        }

        .section-header {
            text-align: center;
            max-width: 640px;
            margin: 0 auto 3.5rem;
        }

        .section-kicker {
            display: inline-block;
            font-size: 0.82rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--primary);
            background: #eef2ff;
            padding: 0.35rem 0.85rem;
            border-radius: 9999px;
            margin-bottom: 0.85rem;
        }

        .section-title {
            font-size: clamp(1.85rem, 3vw, 2.4rem);
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.02em;
            margin-bottom: 0.75rem;
        }

        .section-subtitle {
            color: var(--text-muted);
            font-size: 1.05rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.75rem;
        }

        .feature-card {
            background: var(--surface);
            padding: 2rem;
            border-radius: 16px;
            border: 1px solid var(--border-light);
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        .feature-card:hover {
            transform: translateY(-6px);
            border-color: #c7d2fe;
            box-shadow: 0 16px 35px rgba(79, 70, 229, 0.1);
        }

        .feature-icon {
            width: 52px;
            height: 52px;
            border-radius: 12px;
            background: #eef2ff;
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1.25rem;
        }

        .feature-card h3 {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.6rem;
            color: var(--text-dark);
        }

        .feature-card p {
            color: var(--text-muted);
            font-size: 0.96rem;
            line-height: 1.7;
        }

        /* Stats Section */
        .stats {
            background: linear-gradient(135deg, #4338ca 0%, #6d28d9 100%);
            color: #ffffff;
            padding: 64px 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 2rem;
            text-align: center;
        }

        .stat-item h3 {
            font-size: 2.6rem;
            font-weight: 800;
            margin-bottom: 0.35rem;
            letter-spacing: -0.02em;
        }

        .stat-item p {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.85);
        }

        /* CTA Section */
        .cta {
            padding: 85px 0;
            background: var(--surface);
            text-align: center;
        }

        .cta-box {
            max-width: 760px;
            margin: 0 auto;
            padding: 3.5rem 2rem;
            border-radius: 24px;
            background: linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%);
            border: 1px solid #e0e7ff;
        }

        .cta h2 {
            font-size: clamp(1.75rem, 3vw, 2.3rem);
            font-weight: 800;
            margin-bottom: 0.85rem;
            color: var(--text-dark);
        }

        .cta p {
            font-size: 1.08rem;
            color: var(--text-muted);
            margin-bottom: 2rem;
        }

        .cta .btn-primary {
            background: var(--primary);
            color: #ffffff;
        }

        .cta .btn-primary:hover {
            background: var(--primary-dark);
        }

        /* Footer */
        .footer {
            background: #0f172a;
            color: #cbd5e1;
            padding: 40px 0;
            text-align: center;
            font-size: 0.95rem;
        }

        .footer-sub {
            margin-top: 0.5rem;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(22px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 960px) {
            .hero {
                padding: 115px 0 70px;
            }

            .hero-grid {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 2.5rem;
            }

            .hero p {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-buttons,
            .hero-highlights {
                justify-content: center;
            }
        }

        @media (max-width: 640px) {
            .container,
            .nav-container {
                padding: 0 1.25rem;
            }

            .nav-links {
                gap: 1rem;
            }

            .nav-links a:not(.btn-login) {
                display: none;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="#" class="logo">
                <span class="logo-badge" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                </span>
                <span><?php echo htmlspecialchars(APP_NAME); ?></span>
            </a>
            <div class="nav-links">
                <a href="#features">Fitur</a>
                <a href="#about">Tentang</a>
                <a href="login.php" class="btn-login">Masuk</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-grid">
                <div class="hero-content">
                    <div class="hero-badge">
                        <span class="hero-badge-dot"></span>
                        Solusi Kasir &amp; Inventaris Terpadu
                    </div>
                    <h1>Kelola Minimart Anda <span>Lebih Mudah &amp; Cepat</span></h1>
                    <p>Sistem Point of Sale modern yang membantu Anda mencatat transaksi kasir, memantau stok barang secara real-time, dan menyusun laporan penjualan dengan akurat.</p>
                    <div class="hero-buttons">
                        <a href="login.php" class="btn-primary">
                            Mulai Sekarang
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </a>
                        <a href="#features" class="btn-secondary">Pelajari Lebih Lanjut</a>
                    </div>
                    <div class="hero-highlights">
                        <span class="hero-highlight-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Kasir Cepat
                        </span>
                        <span class="hero-highlight-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Stok Real-time
                        </span>
                        <span class="hero-highlight-item">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Multi Akses Role
                        </span>
                    </div>
                </div>

                <!-- Preview Card -->
                <div class="hero-preview" aria-hidden="true">
                    <div class="preview-window">
                        <div class="preview-topbar">
                            <div class="preview-dots">
                                <span></span><span></span><span></span>
                            </div>
                            <span class="preview-label">Ringkasan Kasir Hari Ini</span>
                        </div>
                        <div class="preview-body">
                            <div class="preview-stats">
                                <div class="preview-stat-card">
                                    <small>Penjualan Hari Ini</small>
                                    <strong>Rp 4.850.000</strong>
                                    <span class="preview-stat-tag">+12% transaksi</span>
                                </div>
                                <div class="preview-stat-card">
                                    <small>Total Struk</small>
                                    <strong>128 Struk</strong>
                                    <span class="preview-stat-tag">Stok Aman</span>
                                </div>
                            </div>
                            <div class="preview-cart">
                                <div class="preview-cart-title">Transaksi Berjalan</div>
                                <div class="preview-cart-row">
                                    <span>Beras Premium 5kg × 1</span>
                                    <strong>Rp 74.000</strong>
                                </div>
                                <div class="preview-cart-row">
                                    <span>Minyak Goreng 2L × 2</span>
                                    <strong>Rp 72.000</strong>
                                </div>
                                <div class="preview-cart-row">
                                    <span>Gula Pasir 1kg × 2</span>
                                    <strong>Rp 34.000</strong>
                                </div>
                                <div class="preview-cart-total">
                                    <span>Total Bayar</span>
                                    <span>Rp 180.000</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-header">
                <span class="section-kicker">Fitur Utama</span>
                <h2 class="section-title">Semua yang Dibutuhkan Minimart Anda</h2>
                <p class="section-subtitle">Dirancang untuk mempercepat operasional harian kasir, gudang, hingga pemilik toko dalam satu platform.</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🛒</div>
                    <h3>Point of Sale</h3>
                    <p>Sistem kasir modern dengan interface yang mudah digunakan. Proses transaksi cepat dan efisien dengan fitur pencarian barang otomatis.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3>Laporan Lengkap</h3>
                    <p>Laporan penjualan harian, bulanan, dan tahunan. Analisis data yang akurat untuk membantu pengambilan keputusan bisnis.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">📦</div>
                    <h3>Manajemen Stok</h3>
                    <p>Kelola stok barang dengan mudah. Sistem alert untuk stok menipis dan manajemen pembelian dari supplier.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>Multi User</h3>
                    <p>Sistem dengan 3 level akses: Admin, Kasir, dan Gudang. Setiap user memiliki hak akses sesuai perannya.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">🎁</div>
                    <h3>Diskon &amp; PPN</h3>
                    <p>Fitur diskon fleksibel dan perhitungan PPN otomatis. Struk transaksi yang lengkap dan profesional.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon">💳</div>
                    <h3>Pembayaran Mudah</h3>
                    <p>Proses pembayaran yang cepat dengan perhitungan kembalian otomatis. Dukungan untuk berbagai metode pembayaran.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>100%</h3>
                    <p>Perhitungan Akurat</p>
                </div>
                <div class="stat-item">
                    <h3>24/7</h3>
                    <p>Siap Digunakan</p>
                </div>
                <div class="stat-item">
                    <h3>3</h3>
                    <p>Level Akses User</p>
                </div>
                <div class="stat-item">
                    <h3>∞</h3>
                    <p>Riwayat Transaksi</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta" id="about">
        <div class="container">
            <div class="cta-box">
                <h2>Siap Mengoptimalkan Minimart Anda?</h2>
                <p>Masuk ke sistem POS sekarang untuk mulai mengelola penjualan, pembelian, dan stok barang secara terpusat.</p>
                <a href="login.php" class="btn-primary">Login Sekarang</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(APP_NAME); ?>. All rights reserved.</p>
            <p class="footer-sub">Dibuat untuk kemudahan pengelolaan bisnis minimart Anda</p>
        </div>
    </footer>

    <script>
        // Navbar scroll state
        const navbar = document.getElementById('navbar');
        window.addEventListener('scroll', function () {
            if (window.scrollY > 20) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href === '#') return;
                e.preventDefault();
                const target = document.querySelector(href);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>
