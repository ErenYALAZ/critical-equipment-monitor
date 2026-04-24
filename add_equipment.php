<?php
require_once 'config.php';
require_once 'mailer_logic.php';
session_start();

// Giriş kontrolü
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$insertSuccess = false;
$mailSent = false;
$newId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_stock'])) {
    $ekipman_adi = trim($_POST['ekipman_adi']);
    $new_stok = (int)$_POST['stok_adet'];
    $new_min = (int)$_POST['min_adet'];
    $new_max = (int)$_POST['max_adet'];
    $new_kategori = trim($_POST['kategori']);
    $new_lokasyon = trim($_POST['lokasyon']);
    $new_aciklama = trim($_POST['aciklama']);

    $stmt = $pdo->prepare("INSERT INTO equipments (ekipman_adi, stok_adet, min_adet, max_adet, kategori, lokasyon, aciklama, last_updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$ekipman_adi, $new_stok, $new_min, $new_max, $new_kategori, $new_lokasyon, $new_aciklama, $_SESSION['full_name']])) {
        $insertSuccess = true;
        $newId = $pdo->lastInsertId();
        
        // Log kaydı oluştur
        $action_details = "Sisteme yeni ekipman tanımlandı.";
        $log_stmt = $pdo->prepare("INSERT INTO audit_logs (equipment_id, user_name, action_details) VALUES (?, ?, ?)");
        $log_stmt->execute([$newId, $_SESSION['full_name'], $action_details]);

        // KRİTİK KONTROL: Eğer stok daha eklendiği anda min altına düştüyse mail at
        if ($new_stok < $new_min) {
            $stmt_mail = $pdo->prepare("SELECT * FROM equipments WHERE id = ?");
            $stmt_mail->execute([$newId]);
            $updated_eq = $stmt_mail->fetch();
            
            // Mail gönder (İlgili yöneticilere gider)
            sendEquipmentAlert($updated_eq, []);
            $mailSent = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Ekipman Ekle</title>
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
        body.light-mode .form-group input, body.light-mode .form-group textarea { background: #f8fafc; border-color: #e2e8f0; color: #1e293b; }
        .form-group input:focus, .form-group textarea:focus { border-color: var(--accent-success, #10b981); background: rgba(255,255,255,0.07); outline: none; }
        .btn-save { background: linear-gradient(135deg, var(--accent-success, #10b981), #059669); color: white; border: none; padding: 1.2rem; border-radius: 18px; font-weight: 700; cursor: pointer; width: 100%; font-size: 1rem; margin-top: 1rem; transition: var(--transition); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3); }
        .btn-save:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(16, 185, 129, 0.5); }
        .alert { padding: 1.2rem; border-radius: 15px; margin-bottom: 2rem; display: flex; align-items: center; gap: 12px; font-weight: 600; }
        .alert-success { background: rgba(16, 185, 129, 0.1); color: var(--accent-success, #10b981); border: 1px solid rgba(16, 185, 129, 0.2); }
    </style>
</head>
<body class="<?php echo (isset($_COOKIE['theme']) && $_COOKIE['theme'] === 'light') ? 'light-mode' : ''; ?>">
    <div class="container detail-container">
        <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Panele Dön</a>

        <?php if ($insertSuccess): ?>
            <div class="alert alert-success animate-in">
                <i class="fas fa-check-circle"></i> 
                <div>
                    <div>Yeni ekipman sisteme başarıyla eklendi! <a href="details.php?id=<?php echo $newId; ?>" style="color: inherit; text-decoration: underline; margin-left: 5px; font-weight: 800;">(Profiline Git)</a></div>
                    <?php if ($mailSent): ?>
                        <div style="font-size: 0.85rem; font-weight: 500; margin-top: 5px; opacity: 0.9;">⚠️ İlk eklenen başlangıç stoğu kritik seviyenin altında girildiği için e-posta bildirimi şimdiden tetiklendi.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="edit-card">
            <h2 style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 10px;">
                <div style="background: rgba(16, 185, 129, 0.1); width: 45px; height: 45px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--accent-success, #10b981);">
                    <i class="fas fa-box-open"></i>
                </div> 
                Yeni Ekipman Oluştur
            </h2>
            <p style="color: var(--text-muted); margin-bottom: 2rem; padding-left: 55px;">Sisteme sıfırdan yeni bir ürün veya yedek parça kaydetmek için formu doldurun.</p>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Ekipman / Parça Adı</label>
                        <input type="text" name="ekipman_adi" placeholder="Örn: Pnömatik Valf VZA-4" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Güncel Başlangıç Stoğu</label>
                        <input type="number" name="stok_adet" placeholder="Sisteme girerken elinizde kaç tane var?" required>
                    </div>
                    <div class="form-group">
                        <label>Kritik Seviye (Minimum Eşik)</label>
                        <input type="number" name="min_adet" placeholder="Stoğu kaça düşünce mail atsın?" required>
                    </div>
                    <div class="form-group">
                        <label>Kapasite (Maksimum Eşik)</label>
                        <input type="number" name="max_adet" placeholder="Örn: 50" required>
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <input type="text" name="kategori" placeholder="Örn: Sensörler, Pnömatik" required autocomplete="off">
                    </div>
                    <div class="form-group full">
                        <label>Depolandığı Lokasyon / Raf</label>
                        <input type="text" name="lokasyon" placeholder="Örn: Yedek Parça Deposu, Raf B-12" required autocomplete="off">
                    </div>
                    <div class="form-group full">
                        <label>Açıklama / Notlar (Opsiyonel)</label>
                        <textarea name="aciklama" rows="3" placeholder="Parçanın kullanım yerine dair özel notlar buraya yazılabilir..."></textarea>
                    </div>
                </div>

                <button type="submit" name="add_stock" class="btn-save" style="margin-top: 10px;">
                    <i class="fas fa-paper-plane" style="margin-right: 8px;"></i> SİSTEME EKLE VE KAYDET
                </button>
            </form>
        </div>
    </div>
</body>
</html>
