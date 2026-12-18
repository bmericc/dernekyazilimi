# Dernek Yazılımı Projesi

<p align="center">
  <a href="https://github.com/dernekyazilimi/dernekyazilimi/actions/workflows/tests.yml"><img src="https://github.com/dernekyazilimi/dernekyazilimi/actions/workflows/tests.yml/badge.svg" alt="tests"></a>
  <a href="https://scorecard.dev/viewer/?uri=github.com/dernekyazilimi/dernekyazilimi"><img src="https://api.scorecard.dev/projects/github.com/dernekyazilimi/dernekyazilimi/badge" alt="OpenSSF Scorecard"></a>
  <a href="https://github.com/dernekyazilimi/dernekyazilimi/actions/workflows/tests.yml"><img src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white" alt="PHP 8.4"></a>
  <a href="https://laravel.com"><img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-GPL--3.0-blue" alt="GPL-3.0"></a>
  <a href="https://github.com/sponsors/bmericc"><img src="https://img.shields.io/badge/sponsor-%E2%9D%A4-ea4aaa?logo=githubsponsors" alt="Sponsor"></a>
</p>

Laravel ile geliştirilmektedir.

## Hızlı kurulum

Sunucuda yalnızca [`public/install.php`](public/install.php) dosyası yeterlidir; kurulumu tarayıcıdaki sihirbaz yapar:

1. Web sunucusunun belge kökünü bir `public/` klasörüne bağlayın ve `install.php` dosyasını oraya koyun. Web sunucusunun kullanıcısı bu klasörün **bir üstüne** yazabilmelidir.
2. Tarayıcıdan `https://alanadi/install.php` adresini açın. Kurulum anahtarı `public/`'in bir üstündeki `.install/key` dosyasındadır.
3. Sihirbaz uygulamayı GitHub'dan indirip açar, `composer install` çalıştırır (sunucuda composer yoksa `composer.phar`'ı kendisi indirir ve imzasını doğrular), `.env`'i yazar, veritabanını kurar, modülleri açar ve ilk Sahip hesabını oluşturur. Bitince kendini siler.

Gereksinimler: PHP 8.4 (web ve komut satırı), MySQL, `intl`, `gd`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`; sihirbaz bunları denetler. Ayrıntılar ve elle kurulum için [[Install](INSTALLING.md)].

## Katkıda bulunanlar

Bu projeye katkıda bulunanlar. [[Contribute](CONTRIBUTING.md)].

## Lisans

[GNU General Public License v3.0 veya sonrası](LICENSE) (GPL-3.0-or-later) ile lisanslanmıştır. Markdown biçimindeki metin: [LICENSE.md](LICENSE.md).
