<?php
declare(strict_types=1);
require __DIR__.'/site.php';
$records = array_values(array_filter(records(), fn($x) => $x['visible']));
head('Doris Avalos G · Propiedades');
?>
<header class="top wrap home-header">
    <a class="brand" href="./"><img src="assets/logo.jpg" alt="Doris Avalos G · Propiedades"></a>
    <nav aria-label="Principal">
        <a href="#proyectos">Propiedades</a>
        <a href="#servicios">Servicios</a>
        <a href="admin.php">Administración</a>
        <a class="button" href="<?=wa()?>">WhatsApp</a>
    </nav>
</header>
<main class="home">
<section class="hero">
    <div class="wrap hero-inner">
        <div>
            <p class="eyebrow">Corretaje inmobiliario</p>
            <h1>Tu próximo paso empieza en casa.</h1>
            <p class="intro">Compra, vende o arrienda con Doris Avalos G. Acompañamiento personal para encontrar una propiedad o gestionar la que ya tienes.</p>
            <div class="actions">
                <a class="button" href="#proyectos">Explorar propiedades</a>
                <a class="button outline" href="<?=wa('Hola Doris, quisiera consultar por tus servicios inmobiliarios.')?>">Hablar por WhatsApp</a>
            </div>
        </div>
        <figure class="home-feature">
            <img src="assets/proyecto-1.jpg" alt="Fachada de Somma Inés de Suárez" fetchpriority="high">
            <figcaption>Somma Inés de Suárez · Providencia <span>Foto: Greystar · Portal Inmobiliario</span></figcaption>
        </figure>
    </div>
</section>
<section class="wrap section" id="servicios"><p class="eyebrow">Para propietarios y quienes buscan hogar</p><h2>Servicios inmobiliarios</h2><div class="services">
<?php foreach (['Compra y venta'=>'Orientación y acompañamiento durante la búsqueda, comercialización y coordinación de la operación.','Arriendos'=>'Publicación, coordinación de visitas y apoyo en la selección de arrendatarios.','Administración'=>'Seguimiento de arriendos y coordinación de las necesidades de la propiedad.','Gestión inmobiliaria'=>'Apoyo para evaluar alternativas y ordenar los próximos pasos de tu propiedad.'] as $title=>$copy): ?>
<article><h3><?=e($title)?></h3><p><?=e($copy)?></p></article><?php endforeach; ?></div></section>
<section class="catalog section" id="proyectos"><div class="wrap"><p class="eyebrow">Explora el catálogo</p><h2>Propiedades y proyectos</h2><p>Las fichas de terceros enlazan al Portal Inmobiliario para consultar disponibilidad y condiciones.</p><div class="cards">
<?php foreach ($records as $item): ?><article class="card">
<?php if (!empty($item['image'])): ?><img src="<?=e($item['image'])?>" alt="<?=e($item['title'])?>" width="308" height="308" loading="lazy"><?php endif; ?>
<div class="card-body"><p class="eyebrow"><?= $item['external'] ? 'Proyecto de terceros' : 'Cartera de Doris' ?></p><h3><?=e($item['title'])?></h3><p><?=e($item['area'])?> · <?=e($item['operation'])?></p><?php if ($item['details'] !== ''): ?><p><?=e($item['details'])?></p><?php endif; ?><?php if (!empty($item['image']) && $item['external']): ?><p class="eyebrow">Foto: Greystar · Portal Inmobiliario</p><?php endif; ?>
<a href="<?=e($item['url'])?>" target="_blank" rel="noopener noreferrer">Ver en Portal Inmobiliario</a><p><a href="visita.php?propiedad=<?=rawurlencode($item['id'])?>">Solicitar visita</a></p><?php if (!$item['external']): ?><p><a href="<?=wa('Hola Doris, me interesa '.$item['title'].'.')?>">Consultar por WhatsApp</a></p><?php endif; ?></div></article><?php endforeach; ?>
</div></div></section>
<section class="wrap section contact" id="contacto"><h2>Conversemos sobre tu propiedad.</h2><a class="button" href="visita.php">Solicitar visita</a> <a class="button outline" href="<?=wa()?>">WhatsApp · +56 9 9978 7453</a></section>
</main>
<footer class="home-footer"><div class="wrap">
    <span>Doris Avalos G · Propiedades</span>
    <a href="admin.php">Acceso administración</a>
</div></footer></body></html>
