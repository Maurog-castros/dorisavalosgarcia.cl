<?php
declare(strict_types=1);
require __DIR__.'/site.php';
require __DIR__.'/google-login.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
session_name('DorisAdmin');
siteSession('Lax', true);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$google = googleAdminConfig();
$ready = googleAdminReady($google);
$error = $_SESSION['google_error'] ?? '';
unset($_SESSION['google_error']);
$identity = $_SESSION['google_admin'] ?? [];
$authenticated = $ready && ($identity['email'] ?? '') === GOOGLE_ADMIN_EMAIL
    && ($identity['expires'] ?? 0) > time();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['code']) || isset($_GET['state']))) {
    googleAdminFinish($google);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) { http_response_code(403); exit('Solicitud inválida.'); }
    $action = $_POST['action'] ?? '';
    if ($action === 'google' && $ready && !$authenticated) {
        googleAdminStart($google);
    } elseif (!$authenticated) {
        http_response_code(403); exit('Acceso privado.');
    } elseif ($action === 'logout') {
        $_SESSION = []; session_destroy(); header('Location: admin.php',true,303); exit;
    } elseif ($action === 'save_visit_forward') {
        $forward = postText('visit_forward');
        if (!is_string($_POST['visit_forward'] ?? null) || ($forward !== '' && !validVisitEmail($forward))) {
            $error = 'Ingresa un correo de copia válido o deja el campo vacío.';
        } elseif (!saveVisitForwardEmail(strcasecmp($forward,VISIT_MAILBOX) === 0 ? '' : $forward)) {
            $error = 'No se pudo guardar el correo de copia.';
        } else {
            $_SESSION['visit_forward_saved'] = true;
            header('Location: admin.php#correo-visitas',true,303); exit;
        }
    } elseif ($action === 'save') {
        $fields = [];
        foreach (['id','title','area','details','url','operation'] as $field) {
            $value = $_POST[$field] ?? '';
            $fields[$field] = is_string($value) ? trim($value) : '';
        }
        if ($fields['title'] === '' || $fields['area'] === '' || strlen($fields['title']) > 120 || strlen($fields['area']) > 120 || strlen($fields['url']) > 1500 || strlen($fields['details']) > 500 || !portalUrl($fields['url']) || !in_array($fields['operation'],['Arriendo','Venta'],true)) {
            $error = 'Completa los datos y usa un enlace HTTPS de Portal Inmobiliario.';
        } else {
            try {
                modifyRecords(function(array $rows) use ($fields): array {
                    foreach ($rows as $i=>$row) {
                        if ($row['id'] === $fields['id']) {
                            $rows[$i] = array_replace($row,$fields,['visible'=>isset($_POST['visible'])]);
                            return $rows;
                        }
                    }
                    if ($fields['id'] !== '') throw new RuntimeException('No se encontró esa ficha.');
                    $rows[] = array_replace($fields,['id'=>bin2hex(random_bytes(12)),'image'=>'','visible'=>isset($_POST['visible']),'external'=>isset($_POST['external'])]);
                    return $rows;
                });
                header('Location: admin.php?guardado=1',true,303); exit;
            } catch (RuntimeException $ex) { $error = 'No se pudo guardar la ficha.'; }
        }
    }
}
$rows = $authenticated ? records() : [];
$forwardSaved = ($_SESSION['visit_forward_saved'] ?? false) === true;
unset($_SESSION['visit_forward_saved']);
$selected = ['id'=>'','title'=>'','area'=>'','details'=>'','url'=>'','operation'=>'Arriendo','visible'=>false];
foreach ($rows as $record) if ($record['id'] === ($_GET['editar'] ?? null)) $selected = $record;
if ($error !== '' && isset($fields)) $selected = array_replace($selected,$fields,['visible'=>isset($_POST['visible'])]);
head('Administración · Doris Avalos G');
?>
<header class="top wrap"><a href="./">Volver al sitio</a><span>Administración privada</span></header><main class="wrap section admin"><h1>Administración</h1>
<?php if ($error !== ''): ?><p class="alert" role="alert"><?=e($error)?></p><?php endif; ?>
<?php if (!$authenticated): ?>
<section class="admin-signin">
<p>Accede al catálogo y a la configuración de visitas con tu cuenta de Google autorizada.</p>
<?php if ($ready): ?>
<form method="post">
    <input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
    <input type="hidden" name="action" value="google">
    <button class="button">Continuar con Google</button>
</form>
<?php else: ?><p>El acceso con Google está pendiente de configuración.</p><?php endif; ?>
</section>
<?php else: ?>
<form method="post" class="logout"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="action" value="logout"><button class="button outline">Cerrar sesión</button></form>
<?php if (isset($_GET['guardado'])): ?><p role="status">Ficha guardada.</p><?php endif; ?>
<section class="visit-settings" id="correo-visitas">
<h2>Correo de solicitudes</h2>
<p>Las solicitudes siempre llegan a <?=e(VISIT_MAILBOX)?>. Puedes enviar una copia a otro correo.</p>
<?php if ($forwardSaved): ?><p role="status">Correo de copia actualizado.</p><?php endif; ?>
<form method="post" action="admin.php#correo-visitas">
<input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<input type="hidden" name="action" value="save_visit_forward">
<label for="visit-forward">Correo de copia (opcional)
<input id="visit-forward" type="email" name="visit_forward" maxlength="254" value="<?=e($forward ?? visitForwardEmail())?>"></label>
<button class="button" type="submit">Guardar correo</button>
</form></section>
<div class="admin-grid"><section><h2>Catálogo</h2><a href="admin.php">Agregar ficha</a><ul class="records">
<?php foreach ($rows as $row): ?><li><a href="?editar=<?=e($row['id'])?>"><?=e($row['title'])?></a><span><?= $row['visible'] ? 'Pública' : 'Borrador' ?> · <?= $row['external'] ? 'Terceros' : 'Cartera de Doris' ?></span></li><?php endforeach; ?></ul></section>
<section><h2><?= $selected['id'] === '' ? 'Agregar propiedad' : 'Editar ficha' ?></h2><form method="post" action="admin.php">
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($selected['id'])?>"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>">
<label>Enlace de Portal Inmobiliario <input type="url" name="url" value="<?=e($selected['url'])?>" maxlength="1500" required></label>
<label>Nombre de la propiedad <input name="title" value="<?=e($selected['title'])?>" maxlength="120" required></label>
<label>Comuna <input name="area" value="<?=e($selected['area'])?>" maxlength="120" required></label>
<label>Operación <select name="operation"><?php foreach (['Arriendo','Venta'] as $op): ?><option <?= $selected['operation'] === $op ? 'selected' : '' ?>><?=e($op)?></option><?php endforeach; ?></select></label>
<label>Detalles <textarea name="details" maxlength="500"><?=e($selected['details'])?></textarea></label>
<?php if ($selected['id'] === ''): ?><label class="check"><input type="checkbox" name="external" <?= isset($_POST['external']) ? 'checked' : '' ?>> Proyecto de terceros</label><?php endif; ?>
<label class="check"><input type="checkbox" name="visible" <?= $selected['visible'] ? 'checked' : '' ?>> Publicar en el catálogo</label>
<button class="button">Guardar ficha</button></form></section></div>
<?php endif; ?></main></body></html>
