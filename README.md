# MiniVideo

PHP ve MySQL ile hazırlanmış küçük video paylaşım sitesi.

## Özellikler

- Kayıt, giriş, video yükleme; kendi videolarını düzenleme ve silme
- Yorum, beğeni, favori listesi ve izlenme geçmişi
- Kategoriye göre listeleme
- Yönetici paneli (`admin.php`) ve istatistikler (`stats.php`)

## Kurulum (XAMPP)

1. Klasörü `htdocs` içine koy.
2. phpMyAdmin'de önce `schema.sql`, sonra `seed.sql` dosyasını çalıştır. Veritabanı adı: `minivideo_db`.
3. Bağlantı ayarları `config.php` içinde.
4. `http://localhost/MiniVideo-Sitesi-Projesi-2026/` adresini aç.

`migrate_passwords.php` örnek hesapların parolalarını `seed.sql` içindeki deneme parolalarına döndürür. Tarayıcıdan açılmaz, komut satırından çalışır: `php migrate_passwords.php`. Siteyi yayına alacaksan bu dosyayı sil ve örnek hesapların parolalarını değiştir.
