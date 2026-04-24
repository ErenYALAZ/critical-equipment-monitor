# Kritik Ekipman Takip Sistemi

[Click here for English documentation (README.md)](./README.md)

Kritik ekipman envanterini takip etmek, stok seviyelerini izlemek ve stoklar eşik değerlerinin altına düştüğünde otomatik uyarılar göndermek için tasarlanmış profesyonel bir web uygulamasıdır.

## 🚀 Özellikler

- **Dinamik Dashboard**: Kritik, normal ve fazla stok durumlarının gerçek zamanlı özeti.
- **Ekipman Yönetimi**: Lokasyon ve kategori detaylarıyla ekipman ekleme, düzenleme ve silme.
- **Denetim Günlükleri (Audit Logs)**: Envanterdeki her değişikliği, kimin neyi ne zaman değiştirdiğini takip edin.
- **Akıllı Bildirimler**: PHP veya Python entegrasyonu üzerinden gönderilen otomatik e-posta uyarıları.
- **Premium Arayüz**: Modern estetik ve akıcı geçişlere sahip temiz, duyarlı tasarım.
- **Arama ve Filtreleme**: Kategori veya isme göre ekipmanları hızlıca bulun.

## 🛠️ Teknoloji Yığını

- **Backend**: PHP 7.4+ / 8.0+
- **Veritabanı**: MySQL / MariaDB
- **Frontend**: Vanilla CSS3, HTML5, JavaScript
- **E-Posta**: PHPMailer (PHP) ve Python `smtplib` betikleri.

## 📋 Kurulum

1. **Depoyu klonlayın**:
   ```bash
   git clone https://github.com/kullaniciadi/kritik-ekipman-takip.git
   ```

2. **Veritabanı Kurulumu**:
   - MySQL'de yeni bir veritabanı oluşturun (örn. `ekipman_db`).
   - `database_schema.sql` dosyasını içe aktarın.
   - Varsayılan yönetici bilgileri:
     - **Kullanıcı Adı**: `admin`
     - **Şifre**: `admin123`

3. **Yapılandırma**:
   - `secrets.php.example` dosyasının adını `secrets.php` olarak değiştirin.
   - `secrets.php` dosyasını veritabanı bilgileriniz ve SMTP ayarlarınızla güncelleyin.

4. **Web Sunucusu**:
   - Projeyi web sunucusu dizininize taşıyın (örn. `htdocs` veya `www`).
   - Uygulamaya `http://localhost/Kritik_ekipman` adresinden erişin.

## 🔒 Güvenlik Notu

Hassas bilgilerin herkese açık depolara yüklenmesini önlemek için `secrets.php` dosyası ve `notification_log.txt` dosyası `.gitignore` dosyasına dahil edilmiştir. Her zaman `secrets.php.example` şablonunu kullanın.
