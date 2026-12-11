"""Publish only the site's release files through explicit, verified FTPS."""

from ftplib import FTP_TLS, all_errors, error_perm
from pathlib import Path
from uuid import uuid4
import os
import ssl
import sys
import time
from urllib.request import urlopen

PUBLIC = Path(__file__).resolve().parents[1] / "public"
FILES = (
    "assets/logo.jpg", "assets/proyecto-1.jpg", "assets/proyecto-2.jpg",
    "assets/proyecto-3.jpg", "assets/proyecto-4.jpg", "style.css",
    "site.php", "google-login.php", "recuperar.php", "admin.php", "visita.php", "index.php", "index.html",
)
DOMAIN = "dorisavalosgarcia.cl"


def verify_destination(ftp):
    parts = []
    ftp.retrbinary("RETR index.html", parts.append)
    marker = b"".join(parts).lower()
    if f"deploy:{DOMAIN}".encode() not in marker and not (
        DOMAIN.encode() in marker and b"sitio en construcci" in marker
    ):
        raise ValueError("El directorio FTPS no coincide con el sitio de Doris.")


def upload(ftp, name):
    source = PUBLIC / name
    temporary = f"{name}.{uuid4().hex}.deploy{source.suffix}"
    try:
        with source.open("rb") as file:
            ftp.storbinary(f"STOR {temporary}", file)
        ftp.rename(temporary, name)
    except all_errors:
        try:
            ftp.delete(temporary)
        except all_errors:
            pass
        raise


def deploy():
    if any(not (PUBLIC / name).is_file() for name in FILES):
        raise ValueError("Faltan archivos de la versión.")
    with FTP_TLS(context=ssl.create_default_context(), timeout=25) as ftp:
        ftp.connect(os.environ["FTPS_HOST"], 21)
        ftp.login(os.environ["FTPS_USER"], os.environ["FTPS_PASSWORD"])
        ftp.prot_p()
        ftp.cwd(os.environ.get("FTPS_ROOT") or "/")
        verify_destination(ftp)
        try:
            ftp.mkd("assets")
        except error_perm:
            # Confirm it exists and can be entered before uploading.
            root = ftp.pwd()
            ftp.cwd("assets")
            ftp.cwd(root)
        for name in FILES:
            upload(ftp, name)
            print(f"Publicado: {name}", flush=True)


def smoke_test():
    for _ in range(5):
        try:
            with urlopen(f"https://{DOMAIN}/index.php", timeout=12) as response:
                if response.status == 200 and b"Servicios inmobiliarios" in response.read():
                    print("HTTPS verificado: portada PHP responde.")
                    return
        except OSError:
            pass
        time.sleep(3)
    raise RuntimeError("El hosting no sirvió la portada esperada por HTTPS.")


if __name__ == "__main__":
    try:
        deploy()
        smoke_test()
    except (ValueError, RuntimeError) as exc:
        sys.exit(str(exc))
    except all_errors as exc:
        # Avoid printing FTP replies that may include connection details.
        sys.exit(f"Error de publicación FTPS: {type(exc).__name__}.")
