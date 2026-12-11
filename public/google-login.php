<?php
declare(strict_types=1);

const GOOGLE_ADMIN_EMAIL = 'maurog.castros@gmail.com';
const GOOGLE_ADMIN_REDIRECT = 'https://dorisavalosgarcia.cl/admin.php';

function googleAdminConfig(): array {
    $path = dataDir().'/google-oauth.json';
    $file = is_readable($path) ? json_decode((string) @file_get_contents($path), true) : [];
    return [
        'client_id' => getenv('GOOGLE_OAUTH_CLIENT_ID') ?: ($file['client_id'] ?? ''),
        'client_secret' => getenv('GOOGLE_OAUTH_CLIENT_SECRET') ?: ($file['client_secret'] ?? ''),
    ];
}

function googleAdminReady(array $config): bool {
    return function_exists('curl_init')
        && is_string($config['client_id']) && $config['client_id'] !== ''
        && is_string($config['client_secret']) && $config['client_secret'] !== '';
}

function googleAdminRequest(string $url, array $options): array {
    $curl = curl_init($url);
    curl_setopt_array($curl, $options + [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => false,
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    if (!is_string($body) || $status !== 200) {
        throw new RuntimeException('Google no pudo validar el acceso.');
    }
    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new RuntimeException('Respuesta de Google inválida.');
    }
    return $data;
}

function googleAdminStart(array $config): never {
    $state = bin2hex(random_bytes(32));
    $verifier = bin2hex(random_bytes(32));
    $_SESSION['google_attempt'] = ['state' => $state, 'verifier' => $verifier, 'expires' => time() + 600];
    $query = http_build_query([
        'client_id' => $config['client_id'],
        'redirect_uri' => GOOGLE_ADMIN_REDIRECT,
        'response_type' => 'code',
        'scope' => 'openid email',
        'state' => $state,
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?'.$query, true, 303);
    exit;
}

function googleAdminFinish(array $config): never {
    $attempt = $_SESSION['google_attempt'] ?? [];
    unset($_SESSION['google_attempt'], $_SESSION['google_admin'], $_SESSION['auth']);
    try {
        $code = $_GET['code'] ?? null;
        $state = $_GET['state'] ?? null;
        if (!googleAdminReady($config) || !is_string($code) || $code === '' || !is_string($state)
            || ($attempt['expires'] ?? 0) < time() || !hash_equals($attempt['state'], $state)) {
            throw new RuntimeException('Vuelve a iniciar sesión con Google.');
        }
        $token = googleAdminRequest('https://oauth2.googleapis.com/token', [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($config + [
                'code' => $code,
                'code_verifier' => $attempt['verifier'],
                'redirect_uri' => GOOGLE_ADMIN_REDIRECT,
                'grant_type' => 'authorization_code',
            ]),
        ]);
        $accessToken = $token['access_token'] ?? null;
        if (!is_string($accessToken) || !preg_match('/^[A-Za-z0-9._~+\/=\-]+$/D', $accessToken)) {
            throw new RuntimeException('Google no pudo validar el acceso.');
        }
        $user = googleAdminRequest('https://openidconnect.googleapis.com/v1/userinfo', [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$accessToken],
        ]);
        if (($user['email_verified'] ?? false) !== true || ($user['email'] ?? '') !== GOOGLE_ADMIN_EMAIL
            || !is_string($user['sub'] ?? null) || $user['sub'] === '') {
            throw new RuntimeException('Esta cuenta de Google no tiene acceso al panel.');
        }
        session_regenerate_id(true);
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $_SESSION['google_admin'] = ['email' => GOOGLE_ADMIN_EMAIL, 'sub' => $user['sub'], 'expires' => time() + 28800];
    } catch (RuntimeException $exception) {
        $_SESSION['google_error'] = $exception->getMessage();
    }
    header('Location: admin.php', true, 303);
    exit;
}
