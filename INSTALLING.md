# Kurulum

## Kurulum sihirbazı (önerilen)

Sunucuda yalnızca `public/install.php` dosyası yeterlidir.

1. Web sunucusunun belge kökünü bir klasöre (ör. `/var/www/portal/public`) bağlayın ve `install.php` dosyasını oraya koyun.
2. Web sunucusunun kullanıcısı o klasörün **bir üstüne** yazabilmeli: `sudo chown -R www-data: /var/www/portal`.
3. Tarayıcıdan `https://alanadi/install.php` açın. Kurulum anahtarı, `public` klasörünün bir üstündeki `.install/key` dosyasındadır.
4. Sihirbaz uygulamayı GitHub'dan indirir, açar, `composer install` çalıştırır (sunucuda composer yoksa `composer.phar`'ı kendisi indirir ve imzasını doğrular), `.env`'i yazar, veritabanını kurar ve ilk Sahip hesabını açar. Bitince kendini siler.
   **Paylaşımlı hosting (belge kökü `public_html`):** `install.php` dosyasını `public_html` içine koyup `https://alanadi/install.php` açmanız yeterlidir. Sihirbaz klasör adından düzeni anlar:
   - Belge kökünün bir üstüne (ev dizini) yazılabiliyorsa uygulama `~/portal` içine açılır (`.env`, `vendor`, `storage` web'den erişilemez), `public/` içeriği `public_html`'e konur ve `index.php` yolları buna göre değiştirilir. Kurulum anahtarı `~/portal/.install/key` dosyasındadır.
   - Ev dizinine yazılamıyorsa uygulama `public_html/portal-core/` içine açılır ve `.htaccess` ile kapatılır (yalnız Apache/LiteSpeed'de korur; Nginx'te siz kapatmalısınız). Anahtar `public_html/portal-core/.install/key` içindedir.
   - Bu iki durumda public klasörünün yeri `bootstrap/public-path` dosyasında tutulur.
   - Hostingde PHP komut satırı (`exec`/`proc_open`) kapalıysa sihirbaz `composer` ve `artisan` çalıştıramaz ve kurulumu durdurur.
5. Sunucuda PHP 8.4 (web ve komut satırı), `intl`, `gd`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo` gerekir; sihirbaz bunları denetler.
6. Sihirbazın son ekranındaki cron satırlarını (zamanlayıcı ve kuyruk) ekleyin.

## Elle kurulum


* terminal açılır

* projenin kurulu olduğu klasöre giriş yapılır

* ```cp .env.example .env```

* ```.env``` dosyasının içi (başta veritabanı bilgileri olmak üzere) düzenlenir 

* ```composer install```

* ```php artisan migrate```

* ```php artisan db:seed --class CitiesTableSeeder```

* ```php artisan db:seed --class UniversitiesTableSeeder```

* çalıştırmak için de ```php artisan serv```


## Yazışma PDF desteği

PDF 1.5 ve sonrasında kullanılan sıkıştırılmış nesneleri açmak için sunucuda `qpdf` bulunmalıdır (Debian/Ubuntu: `apt-get install qpdf`, macOS: `brew install qpdf`). Portal yalnız imzasız asıl yazının okuma kopyasını dönüştürür; yüklenen özgün dosya ve imzalı ekler olduğu gibi saklanır.
