# Instalación en cPanel

Requiere PHP 8.1+ con sesiones y permiso de escritura sobre el directorio privado. El catálogo público parte con cuatro proyectos de referencia. Las fotos provienen de recortes de la captura suministrada y enlazan a los avisos de Greystar en Portal Inmobiliario.

1. Conserva el `.htaccess` existente. El workflow publica el contenido de `public/` en la raíz de `dorisavalosgarcia.cl` y reemplaza la portada temporal. Consulta el README para configurar la conexión FTPS.
2. Crea `doris-private` junto a la carpeta pública del dominio, nunca dentro de una carpeta servida por Apache. Debe ser escribible exclusivamente por el usuario de la cuenta. El panel guarda ahí `catalog.json`. Respalda este archivo al actualizar la aplicación.
3. En Google Auth Platform crea un cliente OAuth de tipo **Aplicación web** y registra exactamente `https://dorisavalosgarcia.cl/admin.php` como URI de redirección autorizada. Si la app está en modo de prueba, agrega `maurog.castros@gmail.com` como usuario de prueba.
4. Habilita la extensión cURL de PHP. Configura `GOOGLE_OAUTH_CLIENT_ID` y `GOOGLE_OAUTH_CLIENT_SECRET` en el entorno de PHP, o guarda ambos valores en `doris-private/google-oauth.json` con las claves JSON `client_id` y `client_secret` y permisos privados. El directorio se puede configurar mediante `DORIS_DATA_DIR`. Guarda el secreto fuera del directorio público y de Git.
4. Abre el sitio por HTTPS. Comprueba las cuatro fichas, WhatsApp y el acceso privado. Crea una ficha como borrador, publícala y vuelve a ocultarla para probar el flujo.

El panel permite pegar enlaces HTTPS de Portal Inmobiliario y editar los datos de cada ficha. Las imágenes de los cuatro proyectos iniciales se incluyen en el paquete. No hay importación automática de avisos ni dependencia de un servicio externo para guardar el catálogo.

Para las visitas, verifica que `administracion@dorisavalosgarcia.cl` exista y que cPanel acepte el envío local desde PHP. La sección «Correo de solicitudes» del panel permite agregar o quitar un destinatario de copia oculta. La configuración se guarda en `doris-private/visit-forward.txt`, fuera del sitio público y de Git. Prueba la recepción en ambos buzones después de publicar.

El panel autoriza únicamente la cuenta verificada `maurog.castros@gmail.com`. Abre Administración desde el sitio y comprueba el acceso con esa cuenta y el rechazo de otra. El enlace antiguo de recuperación redirige al panel.
