# dorisavalosgarcia.cl

Landing de Doris Avalos G y administración de propiedades. El sitio público vive en `public/` y requiere PHP 8.1+.

## Despliegue en ZGH

El workflow **Publicar sitio por FTPS** se ejecuta al hacer push a `main` y también se puede iniciar desde Actions. Configura los secretos de Actions `FTPS_HOST` (hostname válido para TLS), `FTPS_USER` y `FTPS_PASSWORD`. Usa una cuenta limitada a la carpeta del dominio. Si el login abre una carpeta superior, configura la variable `FTPS_ROOT` con la ruta visible desde ese login.

Antes de escribir, el script verifica que `index.html` corresponde al sitio de Doris. Conserva `.htaccess` y los archivos ajenos a la lista de publicación. La primera vez reemplaza la portada temporal por un acceso a la landing.

El catálogo editable y la credencial del panel permanecen fuera de la carpeta pública. Sigue [INSTALACION.md](INSTALACION.md) para habilitar el acceso privado.
