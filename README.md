# forum

`PHP 8.1+` · `SQLite` · `MIT`

[🇹🇷 Türkçe](#-türkçe) · [🇬🇧 English](#-english)

## 🇹🇷 Türkçe

Framework kullanmadan PHP ile yazılmış küçük bir topluluk forumu.

### Özellikler
Kayıt ve giriş, profil, şifre değiştirme, kategoriler, konular, yanıtlar, düzenleme ve silme, arama, sayfalama, şikayet, yönetim (kilitleme, sabitleme, yasaklama), Türkçe ve İngilizce arayüz, açık ve koyu tema.

### Güvenlik
Şifreler özetlenerek saklanır. Hazır sorgular, çıktı kaçışlama, CSRF anahtarı, sıkı oturum çerezi, CSP başlıkları, deneme sınırı ve bot tuzağı vardır. Şifre değişince diğer oturumlar kapanır.

### Çalıştırma
PHP 8.1+, `pdo_sqlite` ve `mbstring` gerekir.
```bash
php -S localhost:8000 -t public public/index.php
php bin/make-admin.php KULLANICI_ADI   # önce siteden kayıt ol
php tests/run.php
```
İlk kategoriyi yönetim sayfasından ekle.

### Yayına alma
Web kökü yalnızca `public/` olmalı ve HTTPS kullanılmalı. `data/` klasörünü yedekle.

### Sınırlar
E-posta ile şifre sıfırlama yoktur. Deneme sınırı bağlanan IP adresine göredir; vekil sunucu arkasında gerçek IP'yi sunucunda ayarla.

## 🇬🇧 English

A small community forum written in PHP without a framework.

### Features
Sign-up and login, profiles, password change, categories, topics, replies, editing and deleting, search, pagination, reports, moderation (lock, pin, ban), Turkish and English interface, light and dark theme.

### Security
Passwords are stored hashed. Prepared statements, output escaping, CSRF tokens, strict session cookie, CSP headers, rate limits and a bot trap are included. Changing the password ends other sessions.

### Running it
Requires PHP 8.1+, `pdo_sqlite` and `mbstring`.
```bash
php -S localhost:8000 -t public public/index.php
php bin/make-admin.php USERNAME   # sign up on the site first
php tests/run.php
```
Add the first category from the admin page.

### Deploying
Only `public/` should be the web root, and use HTTPS. Back up the `data/` folder.

### Limits
There is no password reset by e-mail. Rate limits use the connecting IP address; behind a proxy, configure your server to pass the real one.

---

**[@cankulyas](https://github.com/cankulyas)** · Discord: @cankulyas
