# Instalación en cPanel

Requiere PHP 8.1+ con sesiones y permiso de escritura sobre el directorio privado. El catálogo público parte con cuatro proyectos de referencia. Las fotos provienen de recortes de la captura suministrada y enlazan a los avisos de Greystar en Portal Inmobiliario.

1. Conserva el `.htaccess` existente. El workflow publica el contenido de `public/` en la raíz de `dorisavalosgarcia.cl` y reemplaza la portada temporal. Consulta el README para configurar la conexión FTPS.
2. Crea `doris-private` junto a la carpeta pública del dominio, nunca dentro de una carpeta servida por Apache. Debe ser escribible exclusivamente por el usuario de la cuenta. El panel guarda ahí `catalog.json`. Respalda este archivo al actualizar la aplicación.
3. Guarda un hash generado con `password_hash($clave, PASSWORD_DEFAULT)` en `doris-private/password.hash`. Usa una contraseña larga y única. El panel permanece bloqueado hasta que el hash esté disponible y solo el hash se guarda en el servidor. El directorio se puede configurar mediante `DORIS_DATA_DIR`.
4. Abre el sitio por HTTPS. Comprueba las cuatro fichas, WhatsApp y el acceso privado. Crea una ficha como borrador, publícala y vuelve a ocultarla para probar el flujo.

El panel permite pegar enlaces HTTPS de Portal Inmobiliario y editar los datos de cada ficha. Las imágenes de los cuatro proyectos iniciales se incluyen en el paquete. No hay importación automática de avisos ni dependencia de un servicio externo para guardar el catálogo.

Para las visitas, verifica que `administracion@dorisavalosgarcia.cl` exista y que cPanel acepte el envío local desde PHP. La sección «Correo de solicitudes» del panel permite agregar o quitar un destinatario de copia oculta. La configuración se guarda en `doris-private/visit-forward.txt`, fuera del sitio público y de Git. Prueba la recepción en ambos buzones después de publicar.

El enlace «Olvidé mi contraseña» envía el enlace únicamente a `administracion@dorisavalosgarcia.cl`. Usa el mismo transporte de correo que las visitas. El estado temporal de recuperación vive en `doris-private/`, vence en 15 minutos y queda invalidado al cambiar el hash de la contraseña. La nueva contraseña se elige en el sitio HTTPS.
