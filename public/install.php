<?php
/**
 * Portal kurulum sihirbazı. Laravel'e bağımlı değildir, düz PHP'dir.
 *
 * Kullanım: bu dosyayı belge köküne koyun (`public/` ya da paylaşımlı hostingdeki
 * `public_html`), gerisini tarayıcıdan bu sayfa yapar: uygulamayı GitHub'dan indirir,
 * açar, `composer install` çalıştırır, .env'i yazar, veritabanını kurar, ilk Sahip
 * hesabını açar. Bitince kilit koyar ve kendini siler.
 *
 * Dosya düzeni (aşağıdaki $MODE): klasör adı `public` ise uygulama bir üstüne açılır;
 * değilse (public_html) uygulama ev dizinine (~/portal) açılır ve public/ içeriği
 * belge köküne konur; ev dizinine yazılamıyorsa belge kökündeki portal-core/ içine
 * açılır ve .htaccess ile kapatılır.
 */

if (PHP_VERSION_ID < 70200) {
    http_response_code(500);
    exit('Kurulum sihirbazı en az PHP 7.2 ister; portalın kendisi PHP 8.4 ister. Sunucudaki sürüm: '.PHP_VERSION);
}

const REPO = 'dernekyazilimi/dernekyazilimi';
const MIN_PHP_ID = 80400;

/*
 * Dosya düzeni. Üç durum vardır:
 *  - classic: bu dosya bir `public/` klasöründedir; uygulama bir üstüne açılır.
 *  - shared:  belge kökü `public_html` gibi başka bir adlı klasördür; uygulama onun
 *             yanına (ev dizinine, ör. ~/portal) açılır, public/ içeriği belge köküne konur
 *             ve index.php yolları ona göre değiştirilir.
 *  - inside:  belge kökünün bir üstüne yazılamıyorsa uygulama belge kökündeki
 *             `portal-core/` içine açılır ve .htaccess ile kapatılır (daha zayıf koruma).
 */
$PUBLIC = realpath(__DIR__);
$PARENT = dirname($PUBLIC);
$ROOT = null;
$MODE = 'classic';
$APP_REL = '';
if (basename($PUBLIC) === 'public') {
    $ROOT = $PARENT;
} elseif (is_writable($PARENT)) {
    $MODE = 'shared';
    foreach (['portal', 'portal-app', 'dernek-portal'] as $name) {
        $dir = $PARENT.'/'.$name;
        $usable = ! file_exists($dir)
            || (is_dir($dir) && (is_dir($dir.'/.install') || is_file($dir.'/artisan') || count(array_diff(scandir($dir), ['.', '..'])) === 0));
        if ($usable) {
            $ROOT = $dir;
            $APP_REL = '/../'.$name;
            break;
        }
    }
} elseif (is_writable($PUBLIC)) {
    $MODE = 'inside';
    $ROOT = $PUBLIC.'/portal-core';
    $APP_REL = '/portal-core';
}
if ($ROOT !== null && $MODE !== 'classic' && ! is_dir($ROOT) && ! @mkdir($ROOT, 0775, true)) {
    $ROOT = null;
}
$STATE = $ROOT !== null ? $ROOT.'/.install' : null;
$LOCK = $ROOT !== null ? $ROOT.'/storage/app/installed' : null;

/* ------------------------------------------------------------------ helpers */

function out($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function fn_ok($name)
{
    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

    return function_exists($name) && ! in_array($name, $disabled, true);
}

/** Run a command and wait for it. Returns [exit code, output]. */
function sh($cmd, $cwd = null)
{
    if (fn_ok('proc_open')) {
        $p = proc_open($cmd.' 2>&1', [1 => ['pipe', 'w']], $pipes, $cwd);
        if (is_resource($p)) {
            $o = stream_get_contents($pipes[1]);
            fclose($pipes[1]);

            return [proc_close($p), $o];
        }
    }
    if (fn_ok('exec')) {
        $lines = [];
        $code = 1;
        exec(($cwd ? 'cd '.escapeshellarg($cwd).' && ' : '').$cmd.' 2>&1', $lines, $code);

        return [$code, implode("\n", $lines)];
    }
    if (fn_ok('shell_exec')) {
        $o = shell_exec(($cwd ? 'cd '.escapeshellarg($cwd).' && ' : '').$cmd.' 2>&1; echo "__EXIT:$?"');
        preg_match('/__EXIT:(\d+)\s*$/', (string) $o, $m);

        return [isset($m[1]) ? (int) $m[1] : 1, preg_replace('/__EXIT:\d+\s*$/', '', (string) $o)];
    }

    return [127, 'Sunucuda komut çalıştırılamıyor (proc_open/exec/shell_exec kapalı).'];
}

function can_run()
{
    return fn_ok('proc_open') || fn_ok('exec') || fn_ok('shell_exec') || fn_ok('popen');
}

/** Start a command in the background, output to a log, exit code to a file. */
function start_job($name, $cmd, $cwd)
{
    global $STATE;
    $log = $STATE.'/'.$name.'.log';
    $exit = $STATE.'/'.$name.'.exit';
    @unlink($exit);
    file_put_contents($log, '');
    $inner = 'cd '.escapeshellarg($cwd).' && ( '.$cmd.' ) > '.escapeshellarg($log).' 2>&1; echo $? > '.escapeshellarg($exit);
    $full = 'nohup sh -c '.escapeshellarg($inner).' > /dev/null 2>&1 &';
    if (fn_ok('exec')) {
        exec($full);
    } elseif (fn_ok('shell_exec')) {
        shell_exec($full);
    } elseif (fn_ok('popen')) {
        pclose(popen($full, 'r'));
    } elseif (fn_ok('proc_open')) {
        $p = proc_open($full, [], $pipes);
        if (is_resource($p)) {
            proc_close($p);
        }
    } else {
        return false;
    }

    return true;
}

function job_status($name)
{
    global $STATE;
    $log = $STATE.'/'.$name.'.log';
    $exit = $STATE.'/'.$name.'.exit';
    $tail = is_file($log) ? (string) file_get_contents($log) : '';
    if (strlen($tail) > 8000) {
        $tail = '…'.substr($tail, -8000);
    }
    $done = is_file($exit);

    return ['done' => $done, 'code' => $done ? (int) trim(file_get_contents($exit)) : null, 'log' => $tail];
}

function cli_php_candidates($custom = '')
{
    $c = [];
    if ($custom !== '') {
        $c[] = $custom;
    }
    if (PHP_SAPI === 'cli' && PHP_BINARY) {
        $c[] = PHP_BINARY;
    }
    foreach (['php8.4', 'php84', 'php-8.4', 'php'] as $n) {
        $c[] = $n;
    }
    foreach (['/usr/bin/php8.4', '/usr/local/bin/php8.4', '/usr/local/bin/php', '/opt/plesk/php/8.4/bin/php',
        '/opt/cpanel/ea-php84/root/usr/bin/php', '/opt/alt/php84/usr/bin/php', '/usr/bin/php', ] as $p) {
        $c[] = $p;
    }

    return array_unique($c);
}

/** First PHP command line binary that is 8.4 or newer. Returns [binary, version id, note]. */
function find_cli($custom = '')
{
    $seen = '';
    foreach (cli_php_candidates($custom) as $bin) {
        if (strpos($bin, '/') !== false && ! is_executable($bin)) {
            continue;
        }
        list($code, $o) = sh(escapeshellarg($bin).' -r '.escapeshellarg('echo PHP_SAPI,":",PHP_VERSION_ID;'));
        if ($code === 0 && preg_match('/^cli:(\d+)$/', trim($o), $m)) {
            if ((int) $m[1] >= MIN_PHP_ID) {
                return [$bin, (int) $m[1], ''];
            }
            $seen = $bin.' (PHP '.$m[1].')';
        }
    }

    return [null, 0, $seen];
}

function http_get($url, $dest = null)
{
    $headers = ['User-Agent: portal-installer', 'Accept: application/vnd.github+json'];
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        $fh = $dest ? fopen($dest, 'wb') : null;
        curl_setopt_array($ch, [
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 600,
            CURLOPT_CONNECTTIMEOUT => 20, CURLOPT_HTTPHEADER => $headers,
        ]);
        if ($fh) {
            curl_setopt($ch, CURLOPT_FILE, $fh);
        } else {
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        }
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($fh) {
            fclose($fh);
        }
        if ($body === false || $code >= 400) {
            return [false, $code, $err];
        }

        return [$dest ? true : $body, $code, ''];
    }
    if (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(['http' => ['header' => implode("\r\n", $headers), 'timeout' => 600, 'follow_location' => 1]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            return [false, 0, 'Bağlantı kurulamadı'];
        }
        if ($dest) {
            file_put_contents($dest, $body);

            return [true, 200, ''];
        }

        return [$body, 200, ''];
    }

    return [false, 0, 'curl eklentisi de allow_url_fopen de kapalı'];
}

function rrmdir($dir)
{
    if (is_link($dir) || is_file($dir)) {
        return @unlink($dir);
    }
    if (! is_dir($dir)) {
        return true;
    }
    foreach (scandir($dir) as $f) {
        if ($f !== '.' && $f !== '..') {
            rrmdir($dir.'/'.$f);
        }
    }

    return @rmdir($dir);
}

/** Move a tree into place, merging directories. Names in $skip (top level) are left alone. */
function merge_move($src, $dst, $skip = [])
{
    if (! is_dir($dst)) {
        mkdir($dst, 0775, true);
    }
    foreach (scandir($src) as $f) {
        if ($f === '.' || $f === '..' || in_array($f, $skip, true)) {
            continue;
        }
        $s = $src.'/'.$f;
        $d = $dst.'/'.$f;
        if (is_dir($s) && ! is_link($s)) {
            merge_move($s, $d);
        } else {
            if (file_exists($d) || is_link($d)) {
                @unlink($d);
            }
            if (! @rename($s, $d)) {
                copy($s, $d);
                @unlink($s);
            }
        }
    }
}

/** index.php içindeki `__DIR__.'/../` yollarını uygulama klasörüne çevirir (belge kökü uygulamanın dışındaysa). */
function patch_index($file, $rel)
{
    $s = (string) @file_get_contents($file);
    $n = str_replace("__DIR__.'/../", "__DIR__.'".$rel.'/', $s, $count);
    if ($count < 2 || file_put_contents($file, $n) === false) {
        return false;
    }

    return true;
}

function env_value($v)
{
    $v = (string) $v;
    if ($v === '') {
        return '';
    }
    if (preg_match('/^[A-Za-z0-9_.:\/@+\-]+$/', $v)) {
        return $v;
    }

    return '"'.str_replace(['\\', '"', '$', "\n", "\r"], ['\\\\', '\\"', '\\$', '', ''], $v).'"';
}

function env_set(array &$lines, $key, $value)
{
    $new = $key.'='.env_value($value);
    foreach ($lines as $i => $l) {
        if (preg_match('/^\s*#?\s*'.preg_quote($key, '/').'\s*=/', $l)) {
            $lines[$i] = $new;

            return;
        }
    }
    $lines[] = $new;
}

function modules()
{
    return [
        'announcements' => ['Duyurular', 'MODULE_ANNOUNCEMENTS', 1, ''],
        'membership' => ['Üyelik (başvuru, üye kaydı, DERBİS içe aktarma)', 'MODULE_MEMBERSHIP', 1, ''],
        'dues' => ['Aidat (üyelik modülünü de açar)', 'MODULE_DUES', 1, 'membership'],
        'donation' => ['Bağış (kart ve havale)', 'MODULE_DONATION', 1, ''],
        'id-card' => ['Sanal kimlik kartı', 'MODULE_ID_CARD', 1, ''],
        'volunteer' => ['Gönüllülük (referans modülünü de açar)', 'MODULE_VOLUNTEER', 0, 'reference'],
        'reference' => ['Referans talebi', 'MODULE_REFERENCE', 0, ''],
        'email-change' => ['E-posta değişikliği talebi', 'MODULE_EMAIL_CHANGE', 0, ''],
        'seminar' => ['Seminer talepleri ve başvuruları', 'MODULE_SEMINAR', 0, ''],
        'representation' => ['Temsilcilikler', 'MODULE_REPRESENTATION', 0, ''],
        'mail-forwarding' => ['E-posta yönlendirme (PostfixAdmin gerekir)', 'MODULE_MAIL_FORWARDING', 0, ''],
        'lkd-young' => ['LKD Genç (yönlendirme modülünü de açar)', 'MODULE_LKD_YOUNG', 0, 'mail-forwarding'],
        'correspondence' => ['Resmî yazışmalar / e-Yazışma', 'MODULE_CORRESPONDENCE', 0, ''],
    ];
}

/* --------------------------------------------------------------- bootstrap */

session_name('portal_install');
session_set_cookie_params(0, '/', '', ! empty($_SERVER['HTTPS']), true);
session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$installed = $LOCK !== null && is_file($LOCK);
$root_writable = $ROOT !== null && is_writable($ROOT);

if ($root_writable && $MODE === 'inside' && ! is_file($ROOT.'/.htaccess')) {
    file_put_contents($ROOT.'/.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
}

if ($installed) {
    $removed = @unlink(__FILE__);
    http_response_code(410);
    echo '<!doctype html><meta charset="utf-8"><title>Kurulum tamamlandı</title><body style="font-family:sans-serif;max-width:40rem;margin:4rem auto">'
        .'<h1>Kurulum zaten tamamlanmış</h1><p>'.($removed ? 'Bu sihirbaz silindi.' : 'Güvenlik için <code>public/install.php</code> dosyasını silin.').'</p><p><a href="/">Siteye git</a></p>';
    exit;
}

if ($root_writable && ! is_dir($STATE)) {
    @mkdir($STATE, 0700, true);
}
$KEYFILE = $STATE !== null ? $STATE.'/key' : '';
if ($root_writable && is_dir($STATE) && ! is_file($KEYFILE)) {
    file_put_contents($KEYFILE, bin2hex(random_bytes(8)));
    @chmod($KEYFILE, 0600);
}

/* --------------------------------------------------------------------- API */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = isset($_POST['a']) ? $_POST['a'] : '';
    $tok = isset($_SERVER['HTTP_X_CSRF']) ? $_SERVER['HTTP_X_CSRF'] : '';
    if (! hash_equals($_SESSION['csrf'], $tok)) {
        out(['ok' => false, 'error' => 'Oturum geçersiz, sayfayı yenileyin.'], 403);
    }
    @set_time_limit(0);

    if ($a === 'auth') {
        $given = trim(isset($_POST['key']) ? $_POST['key'] : '');
        $real = $KEYFILE !== '' && is_file($KEYFILE) ? trim(file_get_contents($KEYFILE)) : '';
        usleep(400000);
        if ($real !== '' && hash_equals($real, $given)) {
            $_SESSION['auth'] = true;
            out(['ok' => true]);
        }
        out(['ok' => false, 'error' => 'Anahtar yanlış.'], 403);
    }

    if (empty($_SESSION['auth'])) {
        out(['ok' => false, 'error' => 'Önce kurulum anahtarını girin.'], 401);
    }
    if (! $root_writable) {
        out(['ok' => false, 'error' => 'Uygulama klasörüne yazılamıyor.'], 500);
    }

    $custom = isset($_POST['php']) ? trim($_POST['php']) : (isset($_SESSION['php']) ? $_SESSION['php'] : '');

    if ($a === 'check') {
        $items = [];
        $add = function ($label, $ok, $note = '', $fatal = true) use (&$items) {
            $items[] = ['label' => $label, 'ok' => (bool) $ok, 'note' => $note, 'fatal' => $fatal];
        };
        $add('Web sunucusunun PHP sürümü (8.4+)', PHP_VERSION_ID >= MIN_PHP_ID, 'Şu an: '.PHP_VERSION.'. Siteyi 8.4 ile sunacak şekilde ayarlayın.');
        $layouts = [
            'classic' => 'Uygulama public/ klasörünün bir üstüne kurulacak: ',
            'shared' => 'Belge kökü ('.basename($PUBLIC).') ayrı; uygulama yanına kurulacak, public dosyaları belge köküne konacak: ',
        ];
        $add('Uygulama klasörüne yazılabiliyor', true, (isset($layouts[$MODE]) ? $layouts[$MODE] : 'Belge kökünün bir üstüne yazılamıyor; uygulama belge kökü içine kurulacak: ').$ROOT);
        if ($MODE === 'inside') {
            $add('Uygulama belge kökünün dışında', false, 'Koruma yalnız .htaccess ile sağlanır (Apache/LiteSpeed). Nginx kullanıyorsanız portal-core/ klasörünü kapatmak sizin işinizdir; mümkünse ev dizinine yazma izni verin ve sihirbazı yeniden açın.', false);
        }
        $add('Komut çalıştırma (proc_open/exec)', can_run(), 'composer ve artisan için gerekir.');
        $add('Dosya indirme (curl veya allow_url_fopen)', function_exists('curl_init') || ini_get('allow_url_fopen'), '');
        $add('Phar (arşiv açma)', class_exists('PharData') && extension_loaded('zlib'), 'phar ve zlib eklentileri gerekir.');
        $need = ['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'json', 'intl', 'gd', 'dom', 'zip'];
        $missing = [];
        foreach ($need as $x) {
            if (! extension_loaded($x)) {
                $missing[] = $x;
            }
        }
        $add('Web PHP eklentileri', ! $missing, $missing ? 'Eksik: '.implode(', ', $missing) : 'Tamam', ! array_diff($missing, ['zip', 'dom']) ? false : true);
        $free = @disk_free_space($ROOT);
        $add('Boş disk alanı (en az 300 MB)', $free === false || $free > 300 * 1048576, $free === false ? 'Öğrenilemedi' : round($free / 1048576).' MB', false);

        $cli = null;
        if (can_run()) {
            list($cli, , $seen) = find_cli($custom);
            $add('Komut satırı PHP 8.4+ (composer/artisan için)', $cli !== null, $cli ? $cli : 'Bulunamadı'.($seen ? ' (en yakın: '.$seen.')' : '').'. Aşağıya yolunu yazın.');
            if ($cli) {
                $_SESSION['php'] = $cli;
                list(, $mods) = sh(escapeshellarg($cli).' -m');
                $have = array_map('strtolower', array_map('trim', explode("\n", $mods)));
                $miss = [];
                foreach (['pdo_mysql', 'mbstring', 'openssl', 'intl', 'gd', 'curl', 'fileinfo', 'tokenizer', 'xml', 'ctype', 'dom'] as $x) {
                    if (! in_array($x, $have, true)) {
                        $miss[] = $x;
                    }
                }
                $add('Komut satırı PHP eklentileri', ! $miss, $miss ? 'Eksik: '.implode(', ', $miss) : 'Tamam');
            }
        }
        $fatal = false;
        foreach ($items as $it) {
            if (! $it['ok'] && $it['fatal']) {
                $fatal = true;
            }
        }
        out(['ok' => ! $fatal, 'items' => $items, 'php' => $cli]);
    }

    if ($a === 'download') {
        rrmdir($STATE.'/src');
        $tag = 'main';
        $tarball = 'https://api.github.com/repos/'.REPO.'/tarball/main';
        list($body, $code) = http_get('https://api.github.com/repos/'.REPO.'/releases/latest');
        if ($body !== false && ($j = json_decode($body, true)) && ! empty($j['tarball_url'])) {
            $tarball = $j['tarball_url'];
            $tag = $j['tag_name'];
        }
        $file = $STATE.'/src.tar.gz';
        list($ok, $code, $err) = http_get($tarball, $file);
        if (! $ok || ! is_file($file) || filesize($file) < 100000) {
            out(['ok' => false, 'error' => 'İndirilemedi (HTTP '.$code.') '.$err]);
        }
        out(['ok' => true, 'msg' => 'İndirildi: '.($tag === 'main' ? 'main dalı' : $tag).' ('.round(filesize($file) / 1048576, 1).' MB)']);
    }

    if ($a === 'extract') {
        $file = $STATE.'/src.tar.gz';
        if (! is_file($file)) {
            out(['ok' => false, 'error' => 'Önce indirme adımı gerekir.']);
        }
        try {
            rrmdir($STATE.'/src');
            rrmdir($STATE.'/src.tar');
            $p = new PharData($file);
            $p->decompress();
            $t = new PharData($STATE.'/src.tar');
            $t->extractTo($STATE.'/src', null, true);
            unset($t, $p);
            @unlink($STATE.'/src.tar');
        } catch (Exception $ex) {
            out(['ok' => false, 'error' => 'Arşiv açılamadı: '.$ex->getMessage()]);
        }
        $top = $STATE.'/src';
        $entries = array_values(array_diff(scandir($top), ['.', '..', 'pax_global_header']));
        if (count($entries) === 1 && is_dir($top.'/'.$entries[0])) {
            $top .= '/'.$entries[0];
        }
        if (! is_file($top.'/artisan')) {
            out(['ok' => false, 'error' => 'Arşivde artisan bulunamadı; paket beklenen yapıda değil.']);
        }
        rrmdir($STATE.'/public-staged');
        if (is_dir($top.'/public')) {
            rename($top.'/public', $STATE.'/public-staged');
        }
        merge_move($top, $ROOT, ['public', '.git', '.github', '.env', 'node_modules', 'tests']);
        foreach (['storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/app/public', 'storage/logs', 'bootstrap/cache'] as $d) {
            if (! is_dir($ROOT.'/'.$d)) {
                @mkdir($ROOT.'/'.$d, 0775, true);
            }
        }
        if ($MODE !== 'classic') {
            $rel = $MODE === 'inside' ? '..' : '../'.basename($PUBLIC);
            file_put_contents($ROOT.'/bootstrap/public-path', $rel."\n");
        }
        rrmdir($STATE.'/src');
        @unlink($file);
        out(['ok' => true, 'msg' => 'Uygulama dosyaları '.$ROOT.' içine açıldı.']);
    }

    if ($a === 'composer') {
        if (! is_file($ROOT.'/composer.json')) {
            out(['ok' => false, 'error' => 'composer.json yok; önce dosyaları açın.']);
        }
        list($cli) = find_cli($custom);
        if (! $cli) {
            out(['ok' => false, 'error' => 'PHP 8.4 komut satırı bulunamadı.']);
        }
        list($code, $o) = sh('command -v composer');
        $composer = $code === 0 && trim($o) !== '' ? escapeshellarg($cli).' '.escapeshellarg(trim($o)) : null;
        if (! $composer) {
            $phar = $STATE.'/composer.phar';
            if (! is_file($phar)) {
                list($sum) = http_get('https://getcomposer.org/download/latest-stable/composer.phar.sha256sum');
                list($ok) = http_get('https://getcomposer.org/download/latest-stable/composer.phar', $phar);
                $want = $sum ? strtolower(substr(trim($sum), 0, 64)) : '';
                if (! $ok || ! preg_match('/^[0-9a-f]{64}$/', $want) || ! hash_equals($want, hash_file('sha256', $phar))) {
                    @unlink($phar);
                    out(['ok' => false, 'error' => 'composer.phar indirilemedi veya imzası (sha256) doğrulanamadı.']);
                }
            }
            $composer = escapeshellarg($cli).' -d memory_limit=-1 '.escapeshellarg($phar);
        }
        $home = $STATE.'/composer-home';
        @mkdir($home, 0700, true);
        $cmd = 'COMPOSER_HOME='.escapeshellarg($home).' COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1 '.$composer
            .' install --no-dev --optimize-autoloader --no-interaction --no-progress --no-ansi --prefer-dist';
        start_job('composer', $cmd, $ROOT) ? out(['ok' => true]) : out(['ok' => false, 'error' => 'Komut başlatılamadı.']);
    }

    if ($a === 'job') {
        $name = isset($_POST['name']) && in_array($_POST['name'], ['composer', 'migrate'], true) ? $_POST['name'] : 'composer';
        out(['ok' => true] + job_status($name));
    }

    if ($a === 'env') {
        $p = $_POST;
        $g = function ($k, $d = '') use ($p) {
            return isset($p[$k]) ? trim($p[$k]) : $d;
        };
        $url = rtrim($g('url'), '/');
        if (! preg_match('#^https?://[^\s/]+#', $url)) {
            out(['ok' => false, 'error' => 'Site adresi http:// veya https:// ile başlamalı.']);
        }
        $db = ['host' => $g('db_host', '127.0.0.1'), 'port' => $g('db_port', '3306'), 'name' => $g('db_name'), 'user' => $g('db_user'), 'pass' => isset($p['db_pass']) ? $p['db_pass'] : ''];
        if (! preg_match('/^[A-Za-z0-9_$]+$/', $db['name']) || $db['user'] === '' || ! preg_match('/^\d+$/', $db['port'])) {
            out(['ok' => false, 'error' => 'Veritabanı adı/kullanıcısı/portu geçersiz.']);
        }
        $dsn = 'mysql:host='.$db['host'].';port='.$db['port'];
        try {
            $pdo = new PDO($dsn.';dbname='.$db['name'], $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $ex) {
            if ((int) $ex->getCode() === 1049) {
                try {
                    $pdo = new PDO($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    $pdo->exec('CREATE DATABASE `'.$db['name'].'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                } catch (PDOException $ex2) {
                    out(['ok' => false, 'error' => 'Veritabanı yok ve oluşturulamadı: '.$ex2->getMessage()]);
                }
            } else {
                out(['ok' => false, 'error' => 'Veritabanına bağlanılamadı: '.$ex->getMessage()]);
            }
        }
        $example = is_file($ROOT.'/.env.example') ? file($ROOT.'/.env.example', FILE_IGNORE_NEW_LINES) : [];
        $lines = $example ?: [];
        $name = $g('org_name', 'Dernek');
        env_set($lines, 'APP_NAME', $name);
        env_set($lines, 'APP_ENV', 'production');
        env_set($lines, 'APP_KEY', 'base64:'.base64_encode(random_bytes(32)));
        env_set($lines, 'APP_DEBUG', 'false');
        env_set($lines, 'APP_URL', $url);
        env_set($lines, 'DB_CONNECTION', 'mysql');
        env_set($lines, 'DB_HOST', $db['host']);
        env_set($lines, 'DB_PORT', $db['port']);
        env_set($lines, 'DB_DATABASE', $db['name']);
        env_set($lines, 'DB_USERNAME', $db['user']);
        env_set($lines, 'DB_PASSWORD', $db['pass']);
        env_set($lines, 'MAIL_MAILER', 'smtp');
        env_set($lines, 'MAIL_HOST', $g('mail_host', 'localhost'));
        env_set($lines, 'MAIL_PORT', $g('mail_port', '25'));
        env_set($lines, 'MAIL_USERNAME', $g('mail_user') ?: 'null');
        env_set($lines, 'MAIL_PASSWORD', isset($p['mail_pass']) && $p['mail_pass'] !== '' ? $p['mail_pass'] : 'null');
        env_set($lines, 'MAIL_ENCRYPTION', $g('mail_enc') ?: 'null');
        env_set($lines, 'MAIL_FROM_ADDRESS', $g('mail_from') ?: $g('org_email'));
        env_set($lines, 'MAIL_FROM_NAME', $name);
        env_set($lines, 'MESSAGING_SMS_DRIVER', 'log');
        env_set($lines, 'MESSAGING_WHATSAPP_DRIVER', 'log');
        if ($g('proxy') === 'cloudflare') {
            env_set($lines, 'TRUSTED_PROXIES', 'cloudflare');
        }
        $picked = isset($p['modules']) && is_array($p['modules']) ? $p['modules'] : [];
        foreach (modules() as $key => $m) {
            env_set($lines, $m[1], in_array($key, $picked, true) ? 'true' : 'false');
        }
        if (file_put_contents($ROOT.'/.env', implode("\n", $lines)."\n") === false) {
            out(['ok' => false, 'error' => '.env yazılamadı.']);
        }
        @chmod($ROOT.'/.env', 0640);
        out(['ok' => true, 'msg' => 'Veritabanına bağlanıldı, .env yazıldı.']);
    }

    if ($a === 'migrate') {
        list($cli) = find_cli($custom);
        if (! $cli || ! is_file($ROOT.'/vendor/autoload.php') || ! is_file($ROOT.'/.env')) {
            out(['ok' => false, 'error' => 'Önce composer ve .env adımları tamamlanmalı.']);
        }
        $php = escapeshellarg($cli);
        $cmd = $php.' artisan migrate --force && '.$php.' artisan db:seed --class=CitiesTableSeeder --force && '
            .$php.' artisan db:seed --class=UniversitiesTableSeeder --force; '
            .'c=$?; '.$php.' artisan storage:link >/dev/null 2>&1; exit $c';
        start_job('migrate', $cmd, $ROOT) ? out(['ok' => true]) : out(['ok' => false, 'error' => 'Komut başlatılamadı.']);
    }

    if ($a === 'finish') {
        list($cli) = find_cli($custom);
        $p = $_POST;
        $pw = isset($p['owner_pass']) ? $p['owner_pass'] : '';
        if (! $cli || strlen($pw) < 8 || ! filter_var(isset($p['owner_email']) ? $p['owner_email'] : '', FILTER_VALIDATE_EMAIL)) {
            out(['ok' => false, 'error' => 'Sahip e-postası geçerli ve parola en az 8 karakter olmalı.']);
        }
        $pwfile = $STATE.'/pw';
        file_put_contents($pwfile, $pw);
        @chmod($pwfile, 0600);
        $php = escapeshellarg($cli);
        $cmd = 'PORTAL_OWNER_PASSWORD="$(cat '.escapeshellarg($pwfile).')" '.$php.' artisan portal:install'
            .' --org-name='.escapeshellarg(isset($p['org_name']) ? $p['org_name'] : '').' --org-short='.escapeshellarg(isset($p['org_short']) ? $p['org_short'] : '')
            .' --org-email='.escapeshellarg(isset($p['org_email']) ? $p['org_email'] : '')
            .' --owner-name='.escapeshellarg(isset($p['owner_name']) ? $p['owner_name'] : '')
            .' --owner-surname='.escapeshellarg(isset($p['owner_surname']) ? $p['owner_surname'] : '')
            .' --owner-email='.escapeshellarg($p['owner_email']);
        list($code, $o) = sh($cmd, $ROOT);
        @unlink($pwfile);
        if ($code !== 0) {
            out(['ok' => false, 'error' => trim($o) ?: 'portal:install başarısız.']);
        }
        // Gerçek public/ içeriğini yerine koy (install.php hariç), sonra optimize ve kilit.
        if (is_dir($STATE.'/public-staged')) {
            merge_move($STATE.'/public-staged', $PUBLIC, ['install.php']);
        }
        if ($MODE !== 'classic' && ! patch_index($PUBLIC.'/index.php', $APP_REL)) {
            out(['ok' => false, 'error' => 'index.php yolları uygulama klasörüne çevrilemedi: '.$PUBLIC.'/index.php']);
        }
        sh($php.' artisan optimize', $ROOT);
        @mkdir(dirname($LOCK), 0775, true);
        file_put_contents($LOCK, date('c')."\n");
        rrmdir($STATE);
        $php_used = $cli;
        $removed = @unlink(__FILE__);
        out(['ok' => true, 'php' => $php_used, 'root' => $ROOT, 'removed' => $removed]);
    }

    out(['ok' => false, 'error' => 'Bilinmeyen işlem.'], 400);
}

/* ---------------------------------------------------------------------- UI */

$scheme = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$guessUrl = $scheme.'://'.(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
$authed = ! empty($_SESSION['auth']);
$cfg = json_encode([
    'csrf' => $_SESSION['csrf'], 'authed' => $authed, 'writable' => $root_writable, 'url' => $guessUrl,
    'mode' => $MODE, 'keyHint' => $ROOT !== null ? ($MODE === 'inside' ? basename($PUBLIC).'/' : '').basename($ROOT).'/.install/key' : '',
    'publicDir' => basename($PUBLIC),
    'modules' => array_map(function ($m) {
        return ['label' => $m[0], 'on' => (bool) $m[2], 'requires' => $m[3]];
    }, modules()),
], JSON_UNESCAPED_UNICODE);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Portal kurulumu</title>
<style>
body{font:16px/1.5 system-ui,sans-serif;background:#f4f5f7;color:#1f2933;margin:0}
main{max-width:46rem;margin:2rem auto;padding:0 1rem}
h1{font-size:1.5rem}
.card{background:#fff;border-radius:8px;box-shadow:0 1px 3px #0002;padding:1.25rem 1.5rem;margin:1rem 0}
.steps{display:flex;gap:.4rem;flex-wrap:wrap;font-size:.85rem;color:#667}
.steps span{padding:.15rem .6rem;border-radius:99px;background:#e4e7eb}.steps .on{background:#2563eb;color:#fff}.steps .done{background:#16a34a;color:#fff}
label{display:block;margin:.6rem 0 .15rem;font-weight:600;font-size:.9rem}
input[type=text],input[type=password],input[type=email],input[type=number],select{width:100%;box-sizing:border-box;padding:.5rem;border:1px solid #cbd2d9;border-radius:6px;font:inherit}
.row{display:grid;grid-template-columns:1fr 1fr;gap:.75rem}
button{background:#2563eb;color:#fff;border:0;border-radius:6px;padding:.6rem 1.2rem;font:inherit;cursor:pointer;margin-top:1rem}
button[disabled]{opacity:.5;cursor:wait}
.err{background:#fee2e2;color:#991b1b;padding:.6rem .8rem;border-radius:6px;margin:.75rem 0;white-space:pre-wrap}
.okmsg{color:#166534}
pre{background:#111827;color:#e5e7eb;padding:.75rem;border-radius:6px;overflow:auto;max-height:16rem;font-size:.8rem;white-space:pre-wrap}
ul.chk{list-style:none;padding:0}ul.chk li{padding:.25rem 0}.bad{color:#b91c1c}.good{color:#166534}.warn{color:#92400e}
code{background:#eef;padding:0 .3rem;border-radius:4px}
.mods label{font-weight:400;margin:.2rem 0}
</style></head><body><main>
<h1>Portal kurulumu</h1>
<div class="steps" id="steps"></div>
<div id="view"></div>
</main>
<script>
const C = <?= $cfg ?>;
const STEPS = ['Anahtar','Gereksinimler','Uygulama','Ayarlar','Kurulum','Bitti'];
let cur = C.authed ? 1 : 0, phpBin = '';
const $ = (s, r=document) => r.querySelector(s);
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function steps(){ $('#steps').innerHTML = STEPS.map((s,i)=>`<span class="${i<cur?'done':i==cur?'on':''}">${i+1}. ${s}</span>`).join(''); }
async function api(a, data={}){
  const f = new URLSearchParams({a, ...Object.fromEntries(Object.entries(data).filter(([k,v])=>!Array.isArray(v)))});
  Object.entries(data).forEach(([k,v])=>Array.isArray(v)&&v.forEach(x=>f.append(k+'[]',x)));
  if (phpBin) f.set('php', phpBin);
  const r = await fetch(location.pathname, {method:'POST', headers:{'X-CSRF':C.csrf}, body:f});
  try { return await r.json(); } catch(e){ return {ok:false, error:'Sunucu yanıtı okunamadı (HTTP '+r.status+').'}; }
}
const view = h => { $('#view').innerHTML = h; steps(); };
const showErr = m => { let b=$('#err'); if(b){ b.textContent=m; b.style.display=m?'block':'none'; } };
const go = n => { cur = n; [s0,s1,s2,s3,s4,s5][n](); };
async function poll(name, logEl){
  for(;;){
    const r = await api('job',{name});
    logEl.textContent = r.log || ''; logEl.scrollTop = logEl.scrollHeight;
    if (r.done) return r.code === 0;
    await new Promise(r=>setTimeout(r,2000));
  }
}

function s0(){
  if (!C.writable) return view(`<div class="card"><div class="err" style="display:block">${C.mode==='classic'
    ? 'Bu klasörün bir üstüne yazılamıyor. Web sunucusunun kullanıcısına (ör. <code>www-data</code>) yazma izni verin, örneğin sunucuda:<br><code>sudo chown -R www-data: "$(dirname "$PWD")"</code><br>sonra sayfayı yenileyin.'
    : 'Ne belge kökünün bir üstüne (ev dizini) ne de belge kökünün içine uygulama klasörü açılabildi. Ev dizininde <code>portal</code> adlı, boş olmayan bir klasör varsa onu yeniden adlandırın ya da silin; klasör izinlerini de denetleyip sayfayı yenileyin.'}</div></div>`);
  const where = C.mode==='classic' ? '<b>public klasörünün bir üstündeki</b> <code>.install/key</code> dosyasındadır' : `<code>${esc(C.keyHint)}</code> dosyasındadır` + (C.mode==='shared' ? ' (ev dizininizde, <code>'+esc(C.publicDir)+'</code> klasörünün yanında)' : '');
  view(`<div class="card"><p>Kurulum anahtarı, ${where} (dosya yöneticisi veya <code>cat</code> ile okuyun). Kurulum bitince bu klasör silinir.</p>
  <label>Kurulum anahtarı</label><input type="text" id="key" autocomplete="off" autofocus>
  <div class="err" id="err" style="display:none"></div><button id="go">Devam</button></div>`);
  $('#go').onclick = async () => { const r = await api('auth',{key:$('#key').value}); r.ok ? go(1) : showErr(r.error); };
}

async function s1(){
  view(`<div class="card"><h3>Gereksinimler</h3><p>Denetleniyor…</p></div>`);
  const r = await api('check',{});
  if (r.error) return view(`<div class="card"><div class="err" style="display:block">${esc(r.error)}</div></div>`);
  phpBin = r.php || '';
  view(`<div class="card"><h3>Gereksinimler</h3><ul class="chk">${r.items.map(i=>`<li class="${i.ok?'good':i.fatal?'bad':'warn'}">${i.ok?'✔':i.fatal?'✘':'!'} ${esc(i.label)} <small>${esc(i.note)}</small></li>`).join('')}</ul>
  <label>Komut satırı PHP 8.4 yolu (otomatik bulunamadıysa)</label><input type="text" id="php" value="${esc(phpBin)}" placeholder="/usr/bin/php8.4">
  <button id="re" style="background:#6b7280">Yeniden denetle</button> <button id="go" ${r.ok?'':'disabled'}>Devam</button></div>`);
  $('#re').onclick = () => { phpBin = $('#php').value; s1(); };
  $('#go').onclick = () => { phpBin = $('#php').value || phpBin; go(2); };
}

function s2(){
  view(`<div class="card"><h3>Uygulama</h3><p>Uygulama GitHub'dan (<code><?= e(REPO) ?></code>) indirilir, <?= e($ROOT !== null ? $ROOT : '') ?> klasörüne açılır<?= $MODE === 'classic' ? '' : ', <code>public/</code> içeriği bu belge köküne konur' ?> ve <code>composer install</code> çalıştırılır. Birkaç dakika sürebilir.</p>
  <div class="err" id="err" style="display:none"></div><pre id="log" style="display:none"></pre><button id="go">Başlat</button></div>`);
  $('#go').onclick = async () => {
    const b = $('#go'), log = $('#log'); b.disabled = true; log.style.display='block'; showErr('');
    for (const [a, t] of [['download','İndiriliyor…'],['extract','Dosyalar açılıyor…']]) {
      log.textContent += t + '\n'; const r = await api(a,{});
      if (!r.ok) { showErr(r.error); b.disabled=false; return; }
      log.textContent += r.msg + '\n';
    }
    log.textContent += 'composer install başlatılıyor…\n';
    const r = await api('composer',{}); if(!r.ok){ showErr(r.error); b.disabled=false; return; }
    const ok = await poll('composer', log);
    if (ok) go(3); else { showErr('composer install başarısız; çıktıyı inceleyin.'); b.disabled=false; b.textContent='Yeniden dene'; }
  };
}

function s3(){
  const mods = Object.entries(C.modules).map(([k,m])=>`<label><input type="checkbox" class="mod" value="${k}" data-req="${m.requires}" ${m.on?'checked':''}> ${esc(m.label)}</label>`).join('');
  view(`<div class="card"><h3>Ayarlar</h3>
  <label>Site adresi</label><input type="text" id="url" value="${esc(C.url)}">
  <h4>Dernek</h4>
  <div class="row"><div><label>Dernek adı</label><input type="text" id="org_name"></div><div><label>Kısa ad</label><input type="text" id="org_short"></div></div>
  <label>Dernek e-postası (bildirim ve iletişim)</label><input type="email" id="org_email">
  <h4>Sahip (ilk yönetici) hesabı</h4>
  <div class="row"><div><label>Ad</label><input type="text" id="owner_name"></div><div><label>Soyad</label><input type="text" id="owner_surname"></div></div>
  <div class="row"><div><label>E-posta</label><input type="email" id="owner_email"></div><div><label>Parola (en az 8 karakter)</label><input type="password" id="owner_pass" autocomplete="new-password"></div></div>
  <h4>Veritabanı (MySQL)</h4>
  <div class="row"><div><label>Sunucu</label><input type="text" id="db_host" value="127.0.0.1"></div><div><label>Port</label><input type="text" id="db_port" value="3306"></div></div>
  <div class="row"><div><label>Veritabanı adı</label><input type="text" id="db_name"></div><div><label>Kullanıcı</label><input type="text" id="db_user"></div></div>
  <label>Parola</label><input type="password" id="db_pass" autocomplete="new-password">
  <h4>E-posta gönderimi (SMTP)</h4>
  <div class="row"><div><label>Sunucu</label><input type="text" id="mail_host" value="localhost"></div><div><label>Port</label><input type="text" id="mail_port" value="25"></div></div>
  <div class="row"><div><label>Kullanıcı</label><input type="text" id="mail_user"></div><div><label>Parola</label><input type="password" id="mail_pass" autocomplete="new-password"></div></div>
  <div class="row"><div><label>Şifreleme</label><select id="mail_enc"><option value="">yok</option><option value="tls">TLS (STARTTLS)</option><option value="ssl">SSL</option></select></div><div><label>Gönderen adresi</label><input type="email" id="mail_from" placeholder="boşsa dernek e-postası"></div></div>
  <label>Cloudflare arkasında mı?</label><select id="proxy"><option value="">Hayır</option><option value="cloudflare">Evet (ziyaretçi IP'si Cloudflare'den okunur)</option></select>
  <h4>Modüller</h4><div class="mods">${mods}</div>
  <div class="err" id="err" style="display:none"></div><button id="go">Kur</button></div>`);
  document.querySelectorAll('.mod').forEach(c=>c.onchange=()=>{ if(c.checked&&c.dataset.req){ const d=document.querySelector(`.mod[value="${c.dataset.req}"]`); d&&(d.checked=true);} });
  $('#go').onclick = async () => {
    const v = id => $('#'+id).value.trim(), data = {};
    ['url','org_name','org_short','org_email','owner_name','owner_surname','owner_email','owner_pass','db_host','db_port','db_name','db_user','db_pass','mail_host','mail_port','mail_user','mail_pass','mail_enc','mail_from','proxy'].forEach(id=>data[id]=id.endsWith('pass')?$('#'+id).value:v(id));
    data.modules = [...document.querySelectorAll('.mod:checked')].map(c=>c.value);
    if (!data.org_name || !data.owner_email || data.owner_pass.length<8 || !data.db_name || !data.db_user) return showErr('Dernek adı, Sahip e-postası/parolası ve veritabanı bilgileri zorunludur.');
    $('#go').disabled = true; showErr('');
    const r = await api('env', data);
    if (!r.ok) { showErr(r.error); $('#go').disabled=false; return; }
    window.__data = data; go(4);
  };
}

async function s4(){
  view(`<div class="card"><h3>Kurulum</h3><p>Veritabanı tabloları ve başlangıç verileri kuruluyor…</p><pre id="log"></pre><div class="err" id="err" style="display:none"></div></div>`);
  const r = await api('migrate',{}); if(!r.ok) return showErr(r.error);
  const ok = await poll('migrate', $('#log'));
  if (!ok) return showErr('Veritabanı kurulumu başarısız; çıktıyı inceleyin. Sorunu giderip sayfayı yenileyerek bu adımı yeniden çalıştırabilirsiniz.');
  const d = window.__data, f = await api('finish', d);
  if (!f.ok) return showErr(f.error);
  window.__done = f; go(5);
}

function s5(){
  const f = window.__done, php = esc(f.php), root = esc(f.root);
  view(`<div class="card"><h3 class="okmsg">Kurulum tamamlandı</h3>
  <p>Sahip hesabınızla <a href="/login">giriş yapın</a>. ${f.removed?'Sihirbaz silindi.':'<b>Güvenlik için <code>install.php</code> dosyasını silin.</b>'}</p>
  <h4>Son iki iş (sunucuda)</h4>
  <p>Zamanlayıcı (cron, dakikada bir):</p><pre>* * * * * cd ${root} &amp;&amp; ${php} artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</pre>
  <p>E-posta kuyruğu (cron ile; kalıcı worker kurabiliyorsanız <code>deploy/portal-queue.service</code> daha iyidir):</p><pre>* * * * * cd ${root} &amp;&amp; ${php} artisan queue:work database --stop-when-empty --max-time=55 &gt;&gt; /dev/null 2&gt;&amp;1</pre>
  <p>İsteğe bağlı: PDF yazışmaları için sunucuya <code>qpdf</code> kurun.</p></div>`);
}

go(cur);
</script></body></html>
