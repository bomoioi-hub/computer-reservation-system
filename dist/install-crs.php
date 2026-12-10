<?php
/*
 * CRS Platform — pemasang otomatis untuk shared hosting (InfinityFree/cPanel) tanpa SSH/Composer.
 * Letakkan di folder web root (htdocs) lalu buka di peramban. Skrip ini:
 *   1. mengunduh paket produksi (3 bagian) dari branch `deploy` repository GitHub publik,
 *      atau memakai bagian yang sudah Anda unggah manual ke folder yang sama;
 *   2. memverifikasi SHA-256, menggabungkan, lalu mengekstrak bertahap (anti batas waktu);
 *   3. membuat .env dengan APP_KEY acak (dibangkitkan di server, tidak pernah ada di GitHub);
 *   4. menghapus dirinya sendiri dan mengarahkan ke Installation Wizard.
 * Skrip menolak berjalan bila aplikasi sudah terpasang.
 */
declare(strict_types=1);
@set_time_limit(25);
@ini_set('memory_limit', '256M');

const SOURCE = 'https://raw.githubusercontent.com/bomoioi-hub/computer-reservation-system/deploy/dist/';
const PARTS = [
    'crs-deploy.zip.part0' => 'dc600e14a8b3d8694e52fb16197aedd72b99da0643d5bc12eb2d27c338340a75',
    'crs-deploy.zip.part1' => 'a999f0cb67e4615fd7b7cab2102d55c4ac17336c3cee1dcddb0dc0026916f7a6',
    'crs-deploy.zip.part2' => '6928ede410dd1bbe10c3a13755604d840d893a35abb185ff6184865f5b761b1e',
];
const BATCH = 700;

$root = __DIR__;
$zip = $root.'/crs-deploy.zip';
$step = $_GET['step'] ?? 'start';

function page(string $title, string $body, ?string $next = null): void
{
    $refresh = $next ? '<meta http-equiv="refresh" content="1;url='.htmlspecialchars($next).'">' : '';
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'.$refresh.'<title>Pemasang CRS Platform</title>'
        .'<style>body{font-family:system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 20px;color:#111}'
        .'.box{border:1px solid #e5e7eb;border-radius:10px;padding:20px}.err{color:#b91c1c}.ok{color:#15803d}code{background:#f3f4f6;padding:2px 5px;border-radius:4px}</style>'
        .'</head><body><h2>Pemasang CRS Platform</h2><div class="box"><h3>'.htmlspecialchars($title).'</h3>'.$body.'</div></body></html>';
    exit;
}

function fail(string $msg): void
{
    page('Gagal', '<p class="err">'.$msg.'</p>');
}

if (is_file($root.'/storage/app/installed.lock') || (is_file($root.'/.env') && $step === 'start')) {
    fail('Aplikasi sudah terpasang (.env atau installed.lock ditemukan). Hapus skrip ini dari server.');
}
if (version_compare(PHP_VERSION, '8.3.0', '<')) {
    fail('PHP '.PHP_VERSION.' terdeteksi. CRS Platform membutuhkan PHP 8.3 atau lebih baru. Ubah versi PHP dari panel hosting, lalu muat ulang halaman ini.');
}
foreach (['zip', 'pdo_mysql', 'mbstring', 'openssl', 'fileinfo'] as $ext) {
    if (! extension_loaded($ext)) {
        fail('Ekstensi PHP <code>'.$ext.'</code> tidak tersedia di server ini.');
    }
}

function download(string $url, string $target): bool
{
    if (function_exists('curl_init')) {
        $fh = fopen($target, 'wb');
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_FILE => $fh, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 22, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_USERAGENT => 'crs-installer']);
        $ok = curl_exec($ch) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
        fclose($fh);

        return $ok;
    }
    $data = @file_get_contents($url);

    return $data !== false && file_put_contents($target, $data) !== false;
}

switch ($step) {
    case 'start':
    case 'download':
        $i = (int) ($_GET['i'] ?? 0);
        $names = array_keys(PARTS);
        if ($i >= count($names)) {
            header('Location: ?step=join');
            exit;
        }
        $name = $names[$i];
        $path = $root.'/'.$name;
        if (! is_file($path) || hash_file('sha256', $path) !== PARTS[$name]) {
            if (! download(SOURCE.$name, $path) || hash_file('sha256', $path) !== PARTS[$name]) {
                @unlink($path);
                fail('Tidak dapat mengunduh <code>'.$name.'</code> dari GitHub (koneksi keluar mungkin diblokir hosting). '
                    .'Alternatif: unduh ketiga berkas <code>crs-deploy.zip.part0..2</code> dari branch <code>deploy</code> repository, '
                    .'unggah ke folder ini lewat File Manager, lalu muat ulang halaman ini.');
            }
        }
        page('Mengunduh paket', '<p>Bagian '.($i + 1).' dari '.count($names).' siap (SHA-256 cocok).</p>', '?step=download&i='.($i + 1));

    case 'join':
        $out = fopen($zip, 'wb');
        foreach (array_keys(PARTS) as $name) {
            $in = fopen($root.'/'.$name, 'rb');
            stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);
        foreach (array_keys(PARTS) as $name) {
            @unlink($root.'/'.$name);
        }
        page('Paket digabung', '<p>Memulai ekstraksi…</p>', '?step=extract&from=0');

    case 'extract':
        $from = (int) ($_GET['from'] ?? 0);
        $za = new ZipArchive;
        if ($za->open($zip) !== true) {
            fail('Berkas paket rusak. Hapus <code>crs-deploy.zip</code> lalu jalankan ulang.');
        }
        $total = $za->numFiles;
        $to = min($total, $from + BATCH);
        for ($n = $from; $n < $to; $n++) {
            $entry = $za->getNameIndex($n);
            if ($entry === false || str_contains($entry, '..')) {
                continue;
            }
            $dest = $root.'/'.$entry;
            if (str_ends_with($entry, '/')) {
                @mkdir($dest, 0755, true);
                continue;
            }
            @mkdir(dirname($dest), 0755, true);
            file_put_contents($dest, $za->getFromIndex($n));
        }
        $za->close();
        if ($to < $total) {
            page('Mengekstrak berkas', '<p>'.$to.' / '.$total.' berkas…</p>', '?step=extract&from='.$to);
        }
        @unlink($zip);
        header('Location: ?step=env');
        exit;

    case 'env':
        if (! is_file($root.'/.env.example')) {
            fail('.env.example tidak ditemukan; ekstraksi tidak lengkap.');
        }
        $https = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $url = ($https ? 'https' : 'http').'://'.$_SERVER['HTTP_HOST'];
        $env = file_get_contents($root.'/.env.example');
        $set = [
            'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_URL' => $url,
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)), 'LOG_LEVEL' => 'error',
            'SESSION_SECURE_COOKIE' => $https ? 'true' : 'false', 'CRS_WEB_CRON' => 'true', 'DB_USERNAME' => '', 'DB_DATABASE' => '',
            'CRS_INSTALL_TOKEN' => $token = bin2hex(random_bytes(16)),
        ];
        foreach ($set as $k => $v) {
            $env = preg_match('/^'.$k.'=.*$/m', $env) ? preg_replace('/^'.$k.'=.*$/m', $k.'='.$v, $env) : $env."\n".$k.'='.$v."\n";
        }
        file_put_contents($root.'/.env', $env);
        @chmod($root.'/.env', 0640);
        @unlink($root.'/index2.html');
        @unlink(__FILE__);
        $link = '/install?token='.$token;
        page('Berkas terpasang', '<p class="ok">Selesai. Pemasang ini sudah menghapus dirinya.</p>'
            .'<p><strong>Simpan tautan wizard ini</strong> (hanya tautan ini yang dapat membuka instalasi):<br><code>'.htmlspecialchars($url.$link).'</code></p>'
            .'<p><a href="'.htmlspecialchars($link).'">Buka Installation Wizard</a></p>');
}
fail('Langkah tidak dikenal.');
