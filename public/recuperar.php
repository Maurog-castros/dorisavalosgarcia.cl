<?php
declare(strict_types=1);
require __DIR__.'/site.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
siteSession();

const RESET_LIFETIME = 900;
const RESET_URL = 'https://dorisavalosgarcia.cl/recuperar.php';

function resetState(): array {
    $file = dataDir().'/password-reset.json';
    $data = is_readable($file) ? json_decode((string)file_get_contents($file), true) : null;
    return is_array($data) ? $data : [];
}

function currentPasswordHash(): string {
    $file = dataDir().'/password.hash';
    return is_readable($file) ? trim((string)file_get_contents($file)) : '';
}

function validReset(array $state, string $token, string $passwordHash): bool {
    return $passwordHash !== '' && preg_match('/^[a-f0-9]{64}$/D',$token) === 1
        && ($state['expires'] ?? 0) > time()
        && hash_equals($state['password'] ?? '',hash('sha256',$passwordHash))
        && hash_equals($state['token'] ?? '',hash('sha256',$token));
}

function lockedReset(callable $operation): bool {
    if (!is_dir(dataDir())) return false;
    $lock = @fopen(dataDir().'/password-reset.lock','c');
    if (!$lock) return false;
    try {
        return flock($lock,LOCK_EX) && $operation();
    } finally { fclose($lock); }
}

function requestReset(): bool {
    return lockedReset(function(): bool {
        $hash = currentPasswordHash();
        $previous = resetState();
        if ($hash === '' || (($previous['expires'] ?? 0) > time()
            && (!isset($previous['password']) || hash_equals($previous['password'],hash('sha256',$hash))))) return true;
        $token = bin2hex(random_bytes(32));
        $expires = time() + RESET_LIFETIME;
        $state = json_encode(['expires'=>$expires,'password'=>hash('sha256',$hash),'token'=>hash('sha256',$token)],JSON_THROW_ON_ERROR);
        if (!writePrivateFile('password-reset.json',$state)) return false;
        $body = "Para cambiar la contraseña del panel de Doris, abre este enlace:\n\n"
            .RESET_URL.'?token='.$token
            ."\n\nEl enlace vence en 15 minutos y solo se puede usar una vez. Si no lo pediste, ignora este correo.\n";
        $headers = ['From'=>VISIT_MAILBOX,'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8'];
        if (@mail(VISIT_MAILBOX,'Restablecer acceso al panel de Doris',$body,$headers)) return true;
        // Keep a short cooldown even if the mail transport returns an error.
        writePrivateFile('password-reset.json',json_encode(['expires'=>time()+60],JSON_THROW_ON_ERROR));
        return false;
    });
}

function resetPassword(string $token, string $password): bool {
    return lockedReset(function() use ($token,$password): bool {
        if (!validReset(resetState(),$token,currentPasswordHash())) return false;
        // Changing the stored hash invalidates the token and existing admin sessions.
        return writePrivateFile('password.hash',password_hash($password,PASSWORD_DEFAULT)."\n");
    });
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $candidate = is_string($_GET['token']) ? $_GET['token'] : '';
    unset($_SESSION['reset_token']);
    if (validReset(resetState(),$candidate,currentPasswordHash())) {
        $_SESSION['reset_token'] = $candidate;
    }
    header('Location: recuperar.php',true,303);
    if (!isset($_SESSION['reset_token'])) $_SESSION['reset_invalid'] = true;
    exit;
}

$_SESSION['reset_csrf'] ??= bin2hex(random_bytes(32));
$token = $_SESSION['reset_token'] ?? '';
$showReset = validReset(resetState(),$token,currentPasswordHash());
$notice = '';
$error = '';
if (($_SESSION['reset_invalid'] ?? false) === true) {
    unset($_SESSION['reset_invalid']);
    $error = 'El enlace venció o ya fue usado. Solicita uno nuevo.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['reset_csrf'],postText('csrf'))) {
        http_response_code(403);
        exit('Solicitud inválida. Vuelve a abrir el formulario.');
    }
    $action = postText('action');
    if ($action === 'request') {
        if (requestReset()) {
            $notice = 'Revisa el correo de administración. Si ya solicitaste un enlace, usa el mensaje anterior.';
        } else {
            http_response_code(503);
            $error = 'No pudimos enviar el enlace. Intenta más tarde.';
        }
    } elseif ($action === 'reset') {
        $password = $_POST['password'] ?? '';
        $repeat = $_POST['repeat'] ?? '';
        if (!$showReset) {
            $error = 'El enlace venció o ya fue usado. Solicita uno nuevo.';
        } elseif (!is_string($password) || !is_string($repeat) || strlen($password) < 12 || strlen($password) > 72 || str_contains($password,"\0") || $password !== $repeat) {
            $error = 'Usa una contraseña de al menos 12 caracteres. Verifica que ambas coincidan y que pesen como máximo 72 bytes.';
        } elseif (resetPassword($token,$password)) {
            unset($_SESSION['reset_token'],$_SESSION['reset_csrf'],$_SESSION['auth']);
            session_regenerate_id(true);
            $_SESSION['password_changed'] = true;
            header('Location: admin.php',true,303);
            exit;
        } else {
            $error = 'No se pudo guardar la contraseña. Verifica que el enlace siga vigente.';
        }
        if ($error !== '') http_response_code(422);
    }
}

head('Recuperar contraseña · Doris Avalos G');
?>
<header class="top wrap"><a href="admin.php">Volver a Administración</a></header>
<main class="wrap section visit">
<p class="eyebrow">Administración privada</p>
<h1><?= $showReset ? 'Elige tu nueva contraseña' : 'Recuperar contraseña' ?></h1>
<?php if ($error !== ''): ?><p class="alert" role="alert"><?=e($error)?></p><?php endif; ?>
<?php if ($notice !== ''): ?><p class="visit-notice" role="status"><?=e($notice)?></p><?php endif; ?>
<form method="post" action="recuperar.php" class="visit-form">
<input type="hidden" name="csrf" value="<?=e($_SESSION['reset_csrf'])?>">
<?php if ($showReset): ?>
<input type="hidden" name="action" value="reset">
<p id="reset-hint">Usa al menos 12 caracteres. Puedes pegar una contraseña generada por tu gestor.</p>
<label for="new-password">Nueva contraseña <input id="new-password" name="password" type="password" autocomplete="new-password" aria-describedby="reset-hint" minlength="12" maxlength="72" required></label>
<label for="repeat-password">Repite la contraseña <input id="repeat-password" name="repeat" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
<button type="submit" class="button">Guardar contraseña</button>
<?php else: ?>
<input type="hidden" name="action" value="request">
<p>Enviaremos un enlace de recuperación al correo de administración registrado. Vence en 15 minutos.</p>
<button type="submit" class="button">Enviar enlace de recuperación</button>
<?php endif; ?>
</form>
</main></body></html>
