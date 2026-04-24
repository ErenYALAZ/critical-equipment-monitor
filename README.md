# Critical Equipment Monitoring System

[Türkçe dökümantasyon için buraya tıklayın (README_TR.md)](./README_TR.md)

A professional web application for tracking critical equipment inventory, monitoring stock levels, and sending automated alerts when levels fall below thresholds.

## 🚀 Features

- **Dynamic Dashboard**: Real-time overview of critical, normal, and excess stock.
- **Equipment Management**: Add, edit, and delete equipment with location and category details.
- **Audit Logs**: Track every change made to the inventory, including who changed what and when.
- **Smart Notifications**: Automated email alerts sent via PHP or Python integration.
- **Premium UI**: Clean, responsive design with modern aesthetics and smooth transitions.
- **Search & Filter**: Quickly find equipment by category or name.

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+ / 8.0+
- **Database**: MySQL / MariaDB
- **Frontend**: Vanilla CSS3, HTML5, JavaScript
- **Mailing**: PHPMailer (PHP) and Python `smtplib` scripts.

## 📋 Installation

1. **Clone the repository**:
   ```bash
   git clone https://github.com/yourusername/critical-equipment-monitor.git
   ```

2. **Database Setup**:
   - Create a new database in MySQL (e.g., `equipment_db`).
   - Import the `database_schema.sql` file.
   - The default admin credentials are:
     - **Username**: `admin`
     - **Password**: `admin123`

3. **Configuration**:
   - Rename `secrets.php.example` to `secrets.php`.
   - Update `secrets.php` with your database credentials and SMTP settings.

4. **Web Server**:
   - Move the project to your web server directory (e.g., `htdocs` or `www`).
   - Access the application via `http://localhost/Kritik_ekipman`.

## 🔒 Security Notice

The `secrets.php` file and `notification_log.txt` are included in `.gitignore` to prevent sensitive information from being pushed to public repositories. Always use the template provided in `secrets.php.example`.
