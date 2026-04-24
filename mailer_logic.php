<?php
/**
 * Kritik Ekipman Bildirim Sistemi - Mail Gönderimi
 * Standart SMTP Auth (Kullanıcı adı ve şifre ile)
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/src/Exception.php';
require_once __DIR__ . '/phpmailer/src/PHPMailer.php';
require_once __DIR__ . '/phpmailer/src/SMTP.php';

/**
 * Belirlenen alıcılara kritik stok uyarısı gönderir.
 * 
 * @param array $equipment Ekipman verilerini içeren dizi
 * @param array $users_ignored (Opsiyonel) Devre dışı bırakılacak kullanıcılar
 * @return bool Gönderim başarılı mı?
 */
function sendEquipmentAlert($equipment, $users_ignored = [])
{
  // Hassas bilgileri dosyadan oku
  require_once __DIR__ . '/secrets.php';

  try {
    $mail = new PHPMailer(true);

    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASS;

    // Port 25 ve "Hiçbiri" seçeneği için şifrelemeyi kapatıyoruz
    $mail->SMTPSecure = false;
    $mail->SMTPAutoTLS = false;

    $mail->Port = SMTP_PORT;
    $mail->CharSet = 'UTF-8';

    // Gönderen
    $mail->setFrom(SMTP_USER, 'Kritik Ekipman Sistemi');

    // Alıcıları 'users' tablosundan dinamik olarak çekiyoruz
    require_once __DIR__ . '/config.php';
    global $pdo;
    $stmt = $pdo->query("SELECT username, full_name FROM users");
    $sistem_kullanicilari = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($sistem_kullanicilari as $k) {
        // Sistemdeki geçerli tüm yöneticilere / e-posta adreslerine uyarıyı gönder
        if (filter_var($k['username'], FILTER_VALIDATE_EMAIL)) {
            $mail->addAddress($k['username'], $k['full_name']);
        }
    }

    // İçerik
    $mail->isHTML(true);
    $mail->Subject = 'KRITIK STOK UYARISI: ' . $equipment['kategori'] . ' - ' . $equipment['ekipman_adi'];

    // Mail gövdesi (Önceki şık tasarımımız)
    $mail->Body = buildMailBody($equipment, ($equipment['min_adet'] - $equipment['stok_adet']));

    $mail->send();
    file_put_contents('notification_log.txt', date('[Y-m-d H:i:s]') . " BAŞARILI: Mail ilgili yöneticilere gönderildi.\n", FILE_APPEND);
    return true;

  } catch (Exception $e) {
    file_put_contents('notification_log.txt', date('[Y-m-d H:i:s]') . " HATA: " . $mail->ErrorInfo . "\n", FILE_APPEND);
    return false;
  }
}

// Mail gövdesini oluşturan yardımcı fonksiyon (Önceki profesyonel tasarım)
function buildMailBody($equipment, $kritikAdet)
{
  $tarih = date('d.m.Y H:i');
  $stok = $equipment['stok_adet'];
  $min = $equipment['min_adet'];
  $ekipman = htmlspecialchars($equipment['ekipman_adi']);
  $kategori = htmlspecialchars($equipment['kategori']);
  $lokasyon = htmlspecialchars($equipment['lokasyon']);

  return "
    <div style='margin:0;padding:0;background:#f1f5f9;font-family:Segoe UI,Arial,sans-serif;'>
      <div style='max-width:600px;margin:30px auto;border-radius:16px;overflow:hidden;box-shadow:0 8px 30px rgba(0,0,0,0.12);'>
        <div style='background:linear-gradient(135deg,#ef4444,#9f1239);padding:32px 30px;text-align:center;'>
          <h1 style='color:#fff;margin:0;font-size:22px;font-weight:800;'>KRİTİK STOK UYARISI</h1>
        </div>
        <div style='padding:30px;background:#ffffff;'>
          <p>Stoğu azalan ekipman detayı aşağıdadır:</p>
          <table style='width:100%;border-collapse:collapse;'>
            <tr><td style='padding:10px;border:1px solid #ddd;'><b>Kategori:</b></td><td style='padding:10px;border:1px solid #ddd;'>{$kategori}</td></tr>
            <tr><td style='padding:10px;border:1px solid #ddd;'><b>Ekipman:</b></td><td style='padding:10px;border:1px solid #ddd;'>{$ekipman}</td></tr>
            <tr><td style='padding:10px;border:1px solid #ddd;'><b>Güncel Stok:</b></td><td style='padding:10px;border:1px solid #ddd;color:red;font-weight:bold;'>{$stok} Adet</td></tr>
            <tr><td style='padding:10px;border:1px solid #ddd;'><b>Minimum Eşik:</b></td><td style='padding:10px;border:1px solid #ddd;'>{$min} Adet</td></tr>
          </table>
        </div>
      </div>
    </div>";
}
?>