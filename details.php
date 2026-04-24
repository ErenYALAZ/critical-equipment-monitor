<?php
require_once 'config.php';
require_once 'mailer_logic.php';
session_start();

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$updateSuccess = false;
$mailSent = false;

// Silme İşlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_equipment'])) {
    $del_stmt = $pdo->prepare("DELETE FROM equipments WHERE id = ?");
    $del_stmt->execute([$id]);
    header('Location: index.php?status=deleted');
    exit;
}

// Güncelleme İşlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $new_stok = (int)$_POST['stok_adet'];
    $new_min = (int)$_POST['min_adet'];
    $new_max = (int)$_POST['max_adet'];
    $new_kategori = $_POST['kategori'];
    $new_lokasyon = $_POST['lokasyon'];
    $new_aciklama = $_POST['aciklama'];

    // Değişiklik karşılaştırması için mevcut veriyi al
    $stmt_old = $pdo->prepare("SELECT * FROM equipments WHERE id = ?");
    $stmt_old->execute([$id]);
    $old_eq = $stmt_old->fetch();

    $stmt = $pdo->prepare("UPDATE equipments SET stok_adet = ?, min_adet = ?, max_adet = ?, kategori = ?, lokasyon = ?, aciklama = ?, last_updated_by = ? WHERE id = ?");
    if ($stmt->execute([$new_stok, $new_min, $new_max, $new_kategori, $new_lokasyon, $new_aciklama, $_SESSION['full_name'], $id])) {
        $updateSuccess = true;
        
        // Değişiklik detaylarını oluştur
        $changes = [];
        if ($old_eq['stok_adet'] != $new_stok) $changes[] = "Stok: {$old_eq['stok_adet']} → {$new_stok}";
        if ($old_eq['min_adet'] != $new_min) $changes[] = "Min Eşik: {$old_eq['min_adet']} → {$new_min}";
        if ($old_eq['max_adet'] != $new_max) $changes[] = "Max Eşik: {$old_eq['max_adet']} → {$new_max}";
        if ($old_eq['kategori'] != $new_kategori) $changes[] = "Kategori: {$old_eq['kategori']} → {$new_kategori}";
        if ($old_eq['lokasyon'] != $new_lokasyon) $changes[] = "Lokasyon";
        if ($old_eq['aciklama'] != $new_aciklama) $changes[] = "Açıklama";
        
        $action_details = !empty($changes) ? implode(" | ", $changes) : "Bilgiler güncellendi";
        
        // Log kaydı oluştur
        $log_stmt = $pdo->prepare("INSERT INTO audit_logs (equipment_id, user_name, action_details) VALUES (?, ?, ?)");
        $log_stmt->execute([$id, $_SESSION['full_name'], $action_details]);

        // KRİTİK KONTROL: Eğer stok min altına düştüyse mail at
        if ($new_stok < $new_min) {
            $stmt = $pdo->prepare("SELECT * FROM equipments WHERE id = ?");
            $stmt->execute([$id]);
            $updated_eq = $stmt->fetch();
            
            // Mail gönder (İlgili yöneticilere gider)
            sendEquipmentAlert($updated_eq, []);
            $mailSent = true;
        }
    }
}

// Ekipman Detaylarını Çek
$stmt = $pdo->prepare("SELECT * FROM equipments WHERE id = ?");
$stmt->execute([$id]);
$eq = $stmt->fetch();

// Geçmiş Logları Çek
$log_stmt = $pdo->prepare("SELECT * FROM audit_logs WHERE equipment_id = ? ORDER BY created_at DESC LIMIT 4");
$log_stmt->execute([$id]);
$logs = $log_stmt->fetchAll();

if (!$eq) {
    echo "Ekipman bulunamadı!";
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($eq['ekipman_adi']); ?> | Detaylar</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .detail-container { max-width: 900px; margin: 4rem auto; padding: 0 2rem; }
        .back-link { display: inline-flex; align-items: center; gap: 8px; color: var(--text-muted); text-decoration: none; margin-bottom: 2rem; font-weight: 500; transition: var(--transition); }
        .back-link:hover { color: var(--accent-blue); transform: translateX(-5px); }
        .edit-card { background: var(--bg-card); border: 1px solid var(--glass-border); border-radius: 30px; padding: 3rem; backdrop-filter: blur(20px); box-shadow: var(--card-shadow); margin-bottom: 2rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group.full { grid-column: span 2; }
        .form-group label { display: block; margin-bottom: 0.8rem; color: var(--text-muted); font-size: 0.9rem; font-weight: 600; padding-left: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 1rem 1.5rem; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); border-radius: 15px; color: var(--text-main); font-size: 1rem; transition: var(--transition); }
        body.light-mode .form-group input { background: #f1f5f9; }
        .form-group input:focus { border-color: var(--accent-blue); background: rgba(255,255,255,0.07); outline: none; }
        .btn-save { background: linear-gradient(135deg, var(--accent-blue), var(--accent-cyan)); color: white; border: none; padding: 1.2rem; border-radius: 18px; font-weight: 700; cursor: pointer; width: 100%; font-size: 1rem; margin-top: 1rem; transition: var(--transition); }
        .btn-save:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(59, 130, 246, 0.4); }
        .alert { padding: 1.2rem; border-radius: 15px; margin-bottom: 2rem; display: flex; align-items: center; gap: 12px; font-weight: 600; }
        .alert-success { background: rgba(16, 185, 129, 0.1); color: var(--accent-success); border: 1px solid rgba(16, 185, 129, 0.2); }
        
        .history-section { margin-top: 4rem; }
        .history-title { font-size: 1.3rem; font-weight: 800; margin-bottom: 2rem; display: flex; align-items: center; gap: 12px; color: var(--text-main); }
        .history-title i { color: var(--accent-blue); }
        
        .log-list { display: flex; flex-direction: column; gap: 12px; }
        .log-item { 
            background: var(--bg-card); 
            border: 1px solid var(--glass-border); 
            border-radius: 20px; 
            padding: 1.2rem 2rem; 
            display: grid;
            grid-template-columns: 180px 1fr 140px;
            align-items: center;
            gap: 1.5rem;
            transition: var(--transition);
            animation: fadeIn 0.5s ease backwards;
        }
        .log-item:hover { border-color: var(--accent-blue); transform: scale(1.01); background: rgba(255,255,255,0.03); }
        .log-user-box { display: flex; align-items: center; gap: 10px; }
        .log-user-avatar { width: 32px; height: 32px; background: linear-gradient(135deg, var(--accent-blue), var(--accent-cyan)); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 0.8rem; font-weight: 800; }
        .log-user { font-weight: 700; color: var(--text-main); font-size: 0.95rem; }
        
        .log-details-wrapper { display: flex; flex-wrap: wrap; gap: 8px; }
        .change-pill { 
            background: rgba(59, 130, 246, 0.1); 
            color: var(--accent-blue); 
            padding: 4px 12px; 
            border-radius: 10px; 
            font-size: 0.85rem; 
            font-weight: 600;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }
        .change-arrow { color: var(--text-muted); margin: 0 5px; opacity: 0.6; }
        
        .log-date { font-size: 0.8rem; color: var(--text-muted); font-weight: 500; text-align: right; }
        
        body.light-mode .log-item { background: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.02); }
        body.light-mode .log-item:hover { background: #f8fafc; }
        body.light-mode .change-pill { background: #eff6ff; }
    </style>
</head>
<body class="<?php echo (isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'light') ? 'light-mode' : ''; ?>">
    <div class="container detail-container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Panele Dön</a>

        <?php if ($updateSuccess): ?>
            <div class="alert alert-success animate-in">
                <i class="fas fa-check-circle"></i> 
                Veriler başarıyla güncellendi.
                <?php if ($mailSent): ?>
                    <br><small style="opacity: 0.9;">⚠️ Uyarı: Stok kritik seviyede! İlgili yöneticilere uyarı maili gönderildi.</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="edit-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                <h2 style="margin: 0;"><?php echo htmlspecialchars($eq['ekipman_adi']); ?></h2>
                <form id="deleteForm" method="POST">
                    <input type="hidden" name="delete_equipment" value="1">
                    <button type="button" onclick="openDeleteModal()" onmouseover="this.style.background='#ef4444'; this.style.color='#fff';" onmouseout="this.style.background='rgba(239, 68, 68, 0.1)'; this.style.color='#ef4444';" style="background: rgba(239, 68, 68, 0.1); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.2); padding: 0.6rem 1.2rem; border-radius: 12px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 8px; transition: all 0.3s ease;">
                        <i class="fas fa-trash-alt"></i> Ekipmanı Sil
                    </button>
                </form>
            </div>
            <p style="color: var(--text-muted); margin-bottom: 2rem;">Ekipman verilerini ve stok eşiklerini güncelleyin</p>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Güncel Stok Adeti</label>
                        <input type="number" name="stok_adet" value="<?php echo $eq['stok_adet']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Minimum Stok Eşiği</label>
                        <input type="number" name="min_adet" value="<?php echo $eq['min_adet']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Maksimum Stok Eşiği</label>
                        <input type="number" name="max_adet" value="<?php echo $eq['max_adet']; ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <input type="text" name="kategori" value="<?php echo htmlspecialchars($eq['kategori']); ?>" placeholder="Örn: IT, Lojistik" required>
                    </div>
                    <div class="form-group full">
                        <label>Lokasyon / Saklama Alanı</label>
                        <input type="text" name="lokasyon" value="<?php echo htmlspecialchars($eq['lokasyon']); ?>" required>
                    </div>
                    <div class="form-group full">
                        <label>Açıklama / Notlar</label>
                        <textarea name="aciklama" rows="3"><?php echo htmlspecialchars($eq['aciklama']); ?></textarea>
                    </div>
                </div>

                <button type="submit" name="update_stock" class="btn-save">
                    <i class="fas fa-save" style="margin-right: 8px;"></i> DEĞİŞİKLİKLERİ KAYDET
                </button>
            </form>
        </div>

        <?php if (!empty($logs)): ?>
            <div class="history-section">
                <h3 class="history-title">
                    <i class="fas fa-history"></i> Düzenleme Geçmişi
                </h3>
                <div class="log-list">
                    <?php foreach ($logs as $index => $log): ?>
                        <div class="log-item" style="animation-delay: <?php echo 0.1 * ($index + 1); ?>s;">
                            <div class="log-user-box">
                                <div class="log-user-avatar">
                                    <?php echo mb_substr($log['user_name'], 0, 1); ?>
                                </div>
                                <span class="log-user"><?php echo htmlspecialchars($log['user_name']); ?></span>
                            </div>
                            <div class="log-details-wrapper">
                                <?php 
                                $details = explode(" | ", $log['action_details']);
                                foreach ($details as $detail): 
                                    $parts = explode(" → ", $detail);
                                ?>
                                    <div class="change-pill">
                                        <?php if (count($parts) == 2): ?>
                                            <?php echo htmlspecialchars($parts[0]); ?>: 
                                            <span style="opacity: 0.7; font-weight: 400;"><?php echo htmlspecialchars($parts[1]); ?></span>
                                        <?php else: ?>
                                            <?php echo htmlspecialchars($detail); ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="log-date">
                                <?php echo date('d.m.Y H:i', strtotime($log['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <?php if ($eq['last_updated_by']): ?>
                <div class="audit-info">
                    <i class="fas fa-history" style="margin-right: 5px;"></i>
                    Son güncelleme: <span><?php echo htmlspecialchars($eq['last_updated_by']); ?></span> 
                    tarafından <span><?php echo date('d.m.Y H:i', strtotime($eq['last_updated_at'])); ?></span> tarihinde yapıldı.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Premium Silme Onay Modalı -->
    <div id="deleteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); backdrop-filter: blur(6px); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: var(--bg-card, #fff); padding: 2.5rem; border-radius: 20px; max-width: 400px; width: 90%; text-align: center; box-shadow: 0 15px 40px rgba(0,0,0,0.3); animation: scaleIn 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);">
            <i class="fas fa-exclamation-triangle" style="font-size: 3.5rem; color: #ef4444; margin-bottom: 1.5rem; text-shadow: 0 4px 10px rgba(239, 68, 68, 0.2);"></i>
            <h3 style="margin-bottom: 1rem; color: var(--text-main, #1e293b); font-size: 1.4rem;">Sistemden Tamamen Sil!</h3>
            <p style="color: var(--text-muted, #64748b); margin-bottom: 1.5rem; font-size: 0.95rem; line-height: 1.5;">Bu ekipmanı ve tüm geçmiş kayıtlarını silmeye emin misin? Silmek için lütfen aşağıdaki kutuya <b>Eminim</b> yazın.</p>
            
            <input type="text" id="confirmText" placeholder="Eminim" style="width: 100%; padding: 1.2rem; margin-bottom: 1.5rem; border: 2px solid var(--glass-border); background: rgba(100,116,139,0.05); border-radius: 12px; color: var(--text-main); font-size: 1.1rem; text-align: center; font-weight: 800; text-transform: capitalize;" autocomplete="off">
            
            <div style="display: flex; gap: 12px;">
                <button onclick="closeDeleteModal()" style="flex: 1; padding: 1.1rem; border: none; background: rgba(100,116,139,0.1); color: var(--text-muted); border-radius: 14px; cursor: pointer; font-weight: 700; transition: all 0.2s;">İptal</button>
                <button onclick="submitDelete()" style="flex: 1; padding: 1.1rem; border: none; background: #ef4444; color: white; border-radius: 14px; cursor: pointer; font-weight: 700; box-shadow: 0 4px 15px rgba(239,68,68,0.3); transition: all 0.2s;">SİL</button>
            </div>
            <p id="errorMsg" style="color: #ef4444; margin-top: 15px; font-weight: 600; font-size: 0.9rem; display: none;">Hatalı girdiniz, lütfen 'Eminim' yazın.</p>
        </div>
    </div>

    <style>
        @keyframes scaleIn {
            from { transform: scale(0.9); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
    </style>

    <script>
        function openDeleteModal() {
            document.getElementById('deleteModal').style.display = 'flex';
            document.getElementById('confirmText').value = '';
            document.getElementById('errorMsg').style.display = 'none';
            setTimeout(() => document.getElementById('confirmText').focus(), 100);
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        function submitDelete() {
            const val = document.getElementById('confirmText').value.trim();
            if (val === 'Eminim') {
                document.getElementById('deleteForm').submit();
            } else {
                const input = document.getElementById('confirmText');
                input.style.borderColor = '#ef4444';
                input.style.animation = 'shake 0.4s';
                document.getElementById('errorMsg').style.display = 'block';
                setTimeout(() => input.style.animation = '', 400);
            }
        }
    </script>
</body>
</html>
