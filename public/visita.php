<?php
declare(strict_types=1);
require __DIR__.'/site.php';
header('Cache-Control: no-store');
siteSession();

$now = new DateTimeImmutable('now', new DateTimeZone('America/Santiago'));
$latest = $now->modify('+90 days');
$properties = [];
foreach (records() as $item) {
    if ($item['visible']) $properties[$item['id']] = $item['title'];
}
$selected = is_string($_GET['propiedad'] ?? null) ? $_GET['propiedad'] : '';
$fields = ['property'=>$selected,'name'=>'','email'=>'','phone'=>'','date'=>'','time'=>'','note'=>''];
$errors = [];
$success = ($_SESSION['visit_sent'] ?? false) === true;
unset($_SESSION['visit_sent']);
$_SESSION['visit_csrf'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $key => $default) $fields[$key] = postText($key);
    $csrf = postText('csrf');
    if (!hash_equals($_SESSION['visit_csrf'], $csrf) || postText('website') !== '' || (isset($_POST['website']) && !is_string($_POST['website']))) {
        http_response_code(403);
        exit('Solicitud inválida. Vuelve a abrir el formulario.');
    }

    $slot = $fields['date'].' '.$fields['time'];
    $visit = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $slot, $now->getTimezone());
    if (!$visit || $visit->format('Y-m-d H:i') !== $slot || $visit <= $now || $visit->format('Y-m-d') > $latest->format('Y-m-d')) {
        $errors['date'] = 'Elige una fecha y hora futura dentro de los próximos 90 días.';
    }
    if (!isset($properties[$fields['property']])) $errors['property'] = 'Selecciona una propiedad del catálogo.';
    if ($fields['name'] === '' || strlen($fields['name']) > 120) $errors['name'] = 'Ingresa tu nombre (hasta 120 caracteres).';
    if (!validVisitEmail($fields['email'])) $errors['email'] = 'Ingresa un correo válido.';
    if ($fields['phone'] !== '' && !preg_match('/^[0-9+(). -]{7,25}$/D', $fields['phone'])) $errors['phone'] = 'Revisa el teléfono o déjalo en blanco.';
    if (strlen($fields['note']) > 500) $errors['note'] = 'Acorta el comentario a 500 caracteres.';
    if (!$errors) {
        if (time() - ($_SESSION['visit_last_attempt'] ?? 0) < 60) {
            $errors['form'] = 'Espera un minuto antes de volver a enviar.';
        } else {
            $_SESSION['visit_last_attempt'] = time();
            $headers = [
                'From' => VISIT_MAILBOX,
                'Reply-To' => $fields['email'],
                'MIME-Version' => '1.0',
                'Content-Type' => 'text/plain; charset=UTF-8',
            ];
            $copy = visitForwardEmail();
            if ($copy !== '') $headers['Bcc'] = $copy;
            $body = implode("\n", [
                'Nueva solicitud de visita', '',
                'Propiedad: '.$properties[$fields['property']],
                'Fecha y hora solicitadas: '.$visit->format('d/m/Y H:i').' (hora de Santiago)',
                'Nombre: '.$fields['name'], 'Correo: '.$fields['email'],
                'Teléfono: '.($fields['phone'] ?: 'Sin informar'),
                'Comentario: '.($fields['note'] ?: 'Sin comentario'),
            ]);
            if (@mail(VISIT_MAILBOX, 'Nueva solicitud de visita', $body, $headers)) {
                $_SESSION['visit_sent'] = true;
                unset($_SESSION['visit_csrf']);
                header('Location: visita.php', true, 303);
                exit;
            }
            $errors['form'] = 'No pudimos enviar la solicitud. Intenta más tarde o escríbenos por WhatsApp.';
        }
    }
    if ($errors) http_response_code(isset($errors['form']) ? 503 : 422);
}
function visitError(array $errors, string $key): string {
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="visit-errors"' : '';
}
head('Solicitar visita · Doris Avalos G');
?>
<header class="top wrap"><a class="brand" href="./"><img src="assets/logo.jpg" alt="Doris Avalos G · Propiedades"></a><a href="./#proyectos">Volver al catálogo</a></header>
<main class="wrap section visit">
<p class="eyebrow">Doris Avalos G · Propiedades</p>
<h1>Solicitar una visita</h1>
<?php if ($success): ?>
<p class="visit-notice" role="status">Solicitud enviada. Doris te contactará para confirmar la disponibilidad.</p>
<?php else: ?>
<p>Elige la propiedad y el horario que te acomoden. Doris te contactará para coordinar la visita.</p>
<?php if ($errors): ?><div class="alert" id="visit-errors" role="alert"><ul><?php foreach ($errors as $message): ?><li><?=e($message)?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($properties): ?>
<form method="post" action="visita.php" class="visit-form">
<input type="hidden" name="csrf" value="<?=e($_SESSION['visit_csrf'])?>">
<div hidden><label for="visit-website">Deja este campo vacío</label><input id="visit-website" name="website" tabindex="-1" autocomplete="off"></div>
<label for="visit-property">Propiedad <select id="visit-property" name="property" required<?=visitError($errors,'property')?>><option value="">Selecciona una propiedad</option>
<?php foreach ($properties as $id=>$title): ?><option value="<?=e((string)$id)?>"<?= $fields['property'] === (string)$id ? ' selected' : '' ?>><?=e($title)?></option><?php endforeach; ?>
</select></label>
<fieldset><legend>Horario preferido · hora de Santiago</legend><div class="visit-slots">
<label for="visit-date">Fecha <input type="date" id="visit-date" name="date" required min="<?=e($now->format('Y-m-d'))?>" max="<?=e($latest->format('Y-m-d'))?>" value="<?=e($fields['date'])?>"<?=visitError($errors,'date')?>></label>
<label for="visit-time">Hora <input type="time" id="visit-time" name="time" required value="<?=e($fields['time'])?>"<?=visitError($errors,'date')?>></label>
</div></fieldset>
<label for="visit-name">Nombre <input id="visit-name" name="name" autocomplete="name" required maxlength="120" value="<?=e($fields['name'])?>"<?=visitError($errors,'name')?>></label>
<label for="visit-email">Correo electrónico <input type="email" id="visit-email" name="email" autocomplete="email" required maxlength="254" value="<?=e($fields['email'])?>"<?=visitError($errors,'email')?>></label>
<label for="visit-phone">Teléfono (opcional) <input type="tel" id="visit-phone" name="phone" autocomplete="tel" maxlength="25" value="<?=e($fields['phone'])?>"<?=visitError($errors,'phone')?>></label>
<label for="visit-note">Comentario (opcional) <textarea id="visit-note" name="note" rows="3" maxlength="500"<?=visitError($errors,'note')?>><?=e($fields['note'])?></textarea></label>
<p class="visit-hint">Usaremos tus datos para responder y coordinar esta visita.</p>
<button type="submit" class="button">Enviar solicitud</button>
</form>
<?php else: ?><p>El catálogo aún no tiene propiedades disponibles para consultar.</p><?php endif; ?>
<?php endif; ?>
<p><a href="<?=wa()?>">Contactar por WhatsApp</a></p>
</main></body></html>
