<?php
require_once 'config.php';
require_once 'mailer_logic.php';
session_start();

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch stats
try {
    $total_query = $pdo->query("SELECT COUNT(*) as count FROM equipments");
    $total_count = $total_query->fetch()['count'];

    $critical_query = $pdo->query("SELECT COUNT(*) as count FROM equipments WHERE stok_adet <= min_adet");
    $critical_count = $critical_query->fetch()['count'];

    $maintenance_query = $pdo->query("SELECT COUNT(*) as count FROM equipments WHERE stok_adet >= max_adet");
    $maintenance_count = $maintenance_query->fetch()['count']; // Fazla stok durumu

    // Bozuk/Arızalı ekipman yerine artık stok durumuna bakıyoruz
    $faulty_count = $critical_count; 

    // Fetch equipments - Sıralamayı stok miktarına göre yapıyoruz
    $equipments = $pdo->query("SELECT * FROM equipments ORDER BY id ASC")->fetchAll();
} catch (PDOException $e) {
    die("Sorgu hatası: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kritik Ekipman Kontrol Paneli</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="container">
        <header>
            <div class="logo-section">
                <h1>Kritik Ekipman Portalı</h1>
                <p>Gerçek zamanlı stok izleme ve uyarı sistemi</p>
            </div>
            <div style="display: flex; align-items: center; gap: 15px;">
                <button id="themeToggle" class="theme-toggle" title="Temayı Değiştir">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="user-profile">
                    <span style="font-weight: 600; color: var(--accent-cyan); margin-right: 10px;"><?php echo $_SESSION['full_name']; ?></span>
                    <a href="logout.php" style="color: var(--accent-danger); text-decoration: none; font-size: 0.9rem; font-weight: 600;">
                        Çıkış <i class="fas fa-sign-out-alt"></i>
                    </a>
                </div>
            </div>
        </header>

        <!-- Stats Section -->
        <style>
            .stat-card { cursor: pointer; border: 2px solid transparent; }
            .stat-card.active-filter { border-color: var(--accent-blue); background: rgba(59, 130, 246, 0.1); transform: translateY(-5px); }
            .eq-card.hidden { display: none; }
        </style>

        <div class="stats-grid">
            <div class="stat-card animate-in active-filter" data-filter="all" style="animation-delay: 0.1s;">
                <div class="stat-header">
                    <div class="stat-icon" style="background: rgba(59, 130, 246, 0.1); color: var(--accent-blue);">
                        <i class="fas fa-box-archive"></i>
                    </div>
                    <span class="stat-label">Toplam Tür</span>
                </div>
                <div class="stat-val"><?php echo $total_count; ?></div>
            </div>
            <div class="stat-card animate-in" data-filter="kritik" style="animation-delay: 0.2s;">
                <div class="stat-header">
                    <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--accent-danger);">
                        <i class="fas fa-triangle-exclamation"></i>
                    </div>
                    <span class="stat-label">Kritik Stok</span>
                </div>
                <div class="stat-val"><?php echo $critical_count; ?></div>
            </div>
            <div class="stat-card animate-in" data-filter="fazla" style="animation-delay: 0.3s;">
                <div class="stat-header">
                    <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--accent-warning);">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                    <span class="stat-label">Stok Fazlası</span>
                </div>
                <div class="stat-val"><?php echo $maintenance_count; ?></div>
            </div>
        </div>

        <!-- Equipment List -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h2 style="margin: 0; font-weight: 600;">Ekipman Envanteri</h2>
            <a href="add_equipment.php" class="btn-sn" style="background: linear-gradient(135deg, var(--accent-success, #10b981), #059669); color: white; padding: 0.8rem 1.5rem; border-radius: 12px; text-decoration: none; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); transition: transform 0.3s ease;">
                <i class="fas fa-plus"></i> Yeni Ekipman Ekle
            </a>
        </div>
        <div class="equipment-grid" id="equipmentGrid">
            <?php foreach ($equipments as $index => $eq): ?>
            <?php 
                $statusType = 'normal';
                if ($eq['stok_adet'] <= $eq['min_adet']) $statusType = 'kritik';
                else if ($eq['stok_adet'] >= $eq['max_adet']) $statusType = 'fazla';
            ?>
            <div class="eq-card animate-in" data-status="<?php echo $statusType; ?>" style="animation-delay: <?php echo 0.1 * ($index + 5); ?>s;">
                <div class="eq-card-header">
                    <div>
                        <?php 
                        $badgeClass = 'status-çalışıyor';
                        $statusText = 'STOK TAMAM';
                        $statusIcon = 'fa-check-circle';
                        if ($statusType == 'kritik') {
                            $badgeClass = 'status-arızalı';
                            $statusText = 'KRİTİK STOK';
                            $statusIcon = 'fa-circle-exclamation';
                        } else if ($statusType == 'fazla') {
                            $badgeClass = 'status-bakımda';
                            $statusText = 'STOK DOLU';
                            $statusIcon = 'fa-circle-info';
                        }
                        ?>
                        <span class="eq-status-badge <?php echo $badgeClass; ?>">
                            <i class="fas <?php echo $statusIcon; ?>"></i>
                            <?php echo $statusText; ?>
                        </span>
                    </div>
                    <div style="color: var(--text-muted); font-size: 0.8rem;">
                        <i class="fas fa-location-dot"></i> <?php echo $eq['lokasyon']; ?>
                    </div>
                </div>
                <div class="eq-card-content">
                    <h3 class="eq-name"><?php echo $eq['ekipman_adi']; ?></h3>
                    <div class="eq-meta">
                        <span style="font-size: 1.25rem; color: var(--text-main);">Stok: <strong><?php echo $eq['stok_adet']; ?></strong> Adet</span>
                        <span><i class="fas fa-arrows-left-right" style="width: 20px;"></i> Ideal Aralık: <?php echo $eq['min_adet']; ?> - <?php echo $eq['max_adet']; ?></span>
                    </div>
                    <div class="crit-bar">
                        <?php 
                        $percentage = ($eq['stok_adet'] / $eq['max_adet']) * 100;
                        if($percentage > 100) $percentage = 100;
                        ?>
                        <div class="crit-fill <?php echo ($statusType == 'kritik') ? 'lvl-5' : ''; ?>" 
                             style="width: <?php echo $percentage; ?>%"></div>
                    </div>
                </div>
                <div class="eq-footer">
                    <a href="details.php?id=<?php echo $eq['id']; ?>" class="btn-detail" 
                       style="background: linear-gradient(135deg, var(--accent-blue), var(--accent-cyan)); color: white; padding: 0.8rem 1.5rem; border-radius: 12px; text-decoration: none; font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 8px;">
                        Verileri Düzenle <i class="fas fa-pen-to-square"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const body = document.body;
        const icon = themeToggle.querySelector('i');

        // Theme Switcher Logic
        if (localStorage.getItem('theme') === 'light') {
            body.classList.add('light-mode');
            icon.classList.replace('fa-moon', 'fa-sun');
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-mode');
            const isLight = body.classList.contains('light-mode');
            localStorage.setItem('theme', isLight ? 'light' : 'dark');
            icon.classList.replace(isLight ? 'fa-moon' : 'fa-sun', isLight ? 'fa-sun' : 'fa-moon');
        });

        // Interactive Filtering Logic
        const statCards = document.querySelectorAll('.stat-card');
        const eqCards = document.querySelectorAll('.eq-card');

        statCards.forEach(card => {
            card.addEventListener('click', () => {
                const filter = card.getAttribute('data-filter');
                
                // Active state styling
                statCards.forEach(c => c.classList.remove('active-filter'));
                card.classList.add('active-filter');

                // Card visibility logic
                eqCards.forEach(eq => {
                    const status = eq.getAttribute('data-status');
                    if (filter === 'all' || status === filter) {
                        eq.style.opacity = '0';
                        eq.classList.remove('hidden');
                        setTimeout(() => {
                            eq.style.opacity = '1';
                            eq.style.transform = 'translateY(0)';
                        }, 50);
                    } else {
                        eq.style.opacity = '0';
                        eq.style.transform = 'translateY(20px)';
                        setTimeout(() => eq.classList.add('hidden'), 300);
                    }
                });
            });
        });
    </script>
</body>
</html>
