<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function wa(string $message = ''): string { return 'https://wa.me/56999787453'.($message === '' ? '' : '?text='.rawurlencode($message)); }
function dataDir(): string { return getenv('DORIS_DATA_DIR') ?: dirname(__DIR__).'/doris-private'; }
const VISIT_MAILBOX = 'administracion@dorisavalosgarcia.cl';
function siteSession(string $sameSite = 'Strict', bool $forceSecure = false): void {
    session_start(['cookie_httponly'=>true,'cookie_secure'=>$forceSecure || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),'cookie_samesite'=>$sameSite,'use_strict_mode'=>true]);
}
function postText(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
function validVisitEmail(string $email): bool {
    return strlen($email) <= 254 && !preg_match('/[\r\n,;]/', $email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}
function visitForwardEmail(): string {
    $path = dataDir().'/visit-forward.txt';
    $value = is_readable($path) ? trim((string)file_get_contents($path)) : '';
    return validVisitEmail($value) && strcasecmp($value, VISIT_MAILBOX) !== 0 ? $value : '';
}
function saveVisitForwardEmail(string $email): bool {
    return writePrivateFile('visit-forward.txt', $email);
}
function writePrivateFile(string $name, string $content): bool {
    $dir = dataDir();
    if (!is_dir($dir) || !is_writable($dir)) return false;
    $file = tempnam($dir, 'private-');
    if ($file === false) return false;
    try {
        return chmod($file,0600) && file_put_contents($file,$content) === strlen($content) && rename($file,$dir.'/'.$name);
    } finally { if (is_file($file)) unlink($file); }
}
function rowsFrom($file): array {
    $raw = stream_get_contents($file);
    return $raw === '' ? seed() : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
}
function records(): array {
    $path = dataDir().'/catalog.json';
    if (!is_file($path)) return seed();
    $file = fopen($path, 'rb');
    if (!$file || !flock($file, LOCK_SH)) throw new RuntimeException('Catálogo no disponible.');
    try { return rowsFrom($file); } finally { fclose($file); }
}
function modifyRecords(callable $edit): void {
    $dir = dataDir();
    $lock = fopen($dir.'/catalog.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('No se pudo guardar.');
    $tmp = null;
    try {
        $payload = json_encode($edit(records()), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $tmp = tempnam($dir, 'catalog-');
        if (!$tmp || file_put_contents($tmp, $payload) !== strlen($payload) || !rename($tmp, $dir.'/catalog.json')) throw new RuntimeException('No se pudo guardar.');
    } finally { if ($tmp && is_file($tmp)) unlink($tmp); fclose($lock); }
}
function seed(): array {
    $projects = [
        ['Somma Inés de Suárez','Providencia','Av. Pedro de Valdivia 2219','https://www.portalinmobiliario.com/arriendo/departamento/providencia-metropolitana/12372-somma-ines-de-suarez-nva'],
        ['Somma Vista Calán','Las Condes','Av. Las Condes 8550','https://www.portalinmobiliario.com/arriendo/departamento/las-condes-metropolitana/12381-somma-vista-calan-nva'],
        ['Somma Asturias','Las Condes','Asturias 77','https://www.portalinmobiliario.com/arriendo/departamento/las-condes-metropolitana/12376-somma-asturias-nva'],
        ['Ronda Lo Ovalle','La Cisterna','Jorge Cáceres 116','https://www.portalinmobiliario.com/arriendo/departamento/la-cisterna-metropolitana/12379-ronda-lo-ovalle-nva'],
    ];
    return array_map(static fn($p,$i) => ['id'=>'ref-'.($i+1),'title'=>$p[0],'area'=>$p[1],'details'=>$p[2],'url'=>$p[3],'image'=>'assets/proyecto-'.($i+1).'.jpg','operation'=>'Arriendo','visible'=>true,'external'=>true],$projects,array_keys($projects));
}
function portalUrl(string $url): bool {
    $p = parse_url($url);
    return filter_var($url, FILTER_VALIDATE_URL) && ($p['scheme'] ?? '') === 'https' && in_array(strtolower($p['host'] ?? ''), ['www.portalinmobiliario.com','portalinmobiliario.com','www.portalinmobiliario.cl','portalinmobiliario.cl'], true) && !isset($p['user'], $p['pass']) && !isset($p['user']) && !isset($p['port']) && !empty($p['path']);
}
function head(string $title): void { ?>
<!doctype html><html lang="es-CL"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=e($title)?></title><link rel="stylesheet" href="style.css"></head><body>
<?php }
