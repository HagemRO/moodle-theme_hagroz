# Hagroz – Tema para Moodle de Boson Tech S.A.

![Hagroz](pix/screenshot.jpg)

**Hagroz** es un tema limpio y accesible para **Moodle 5.x**, hijo de Boost, desarrollado por [Boson Tech S.A.](https://www.bosontechcr.com) (Costa Rica). Agrega un banner de marca, un encabezado con degradado e imagen del curso, un footer de tres columnas, un botón de ayuda y un widget de accesibilidad. Todo se configura desde la administración y sin copiar los layouts de Boost.

Incluye además herramientas y una capa de compatibilidad opcional para sitios que **dejan el tema MB2 "New Learning"**, que no tiene soporte para Moodle 5.x.

*Read in English: [README.md](README.md)*

| | |
|---|---|
| Componente | `theme_hagroz` |
| Versión | 0.2.0 (beta) |
| Moodle | 5.1, 5.2, 5.3 LTS (probado en 5.3.1+) |
| PHP | 8.3, 8.4 |
| Licencia | GNU GPL v3 o posterior (`COPYING.txt`); fuente Mulish bajo SIL OFL 1.1 |
| Mantenimiento | Boson Tech S.A., Costa Rica |

## Funciones
- **Colores de marca configurables:** marca, marca oscura, títulos, botones, acento y footer.
- **Fuente Mulish** incluida en el tema (no hace peticiones externas).
- **Banner** con imagen para escritorio y para móvil, e íconos de redes sociales.
- **Encabezado** con degradado y la imagen del curso atenuada de fondo.
- **Footer** de 3 columnas en HTML, con copyright que acepta `{year}` y `{sitename}`, selector de idioma y redes.
- **Redes sociales:** Facebook, Instagram, YouTube, LinkedIn, X, TikTok, WhatsApp y sitio web.
- **Botón "?"** de ayuda, que enlaza a cualquier URL.
- **Widget de accesibilidad:** tamaño de texto, alto contraste, espaciado para dislexia, enlaces subrayados y escala de grises. Las preferencias se guardan solo en el navegador del usuario.
- **Compatibilidad MB2 (opcional)** y **SCSS personalizado**.
- Textos en inglés y español.

## Instalación
```bash
cd /ruta/moodle/public/theme
git clone https://github.com/HagemRO/moodle-theme_hagroz.git hagroz
sudo chown -R www-data:www-data hagroz
cd /ruta/moodle
sudo -u www-data php admin/cli/upgrade.php --non-interactive
sudo -u www-data php admin/cli/cfg.php --name=theme --set=hagroz
sudo -u www-data php admin/cli/purge_caches.php
```
En Moodle 5.1+ el código web está en `public/`, pero **los scripts de consola siguen en `admin/cli/`**. Para Apache, recuerda poner `DirectoryIndex index.php` junto a `FallbackResource /r.php`; si falta, la portada `/` da 404. El ejemplo completo está en el [README en inglés](README.md#apache-with-moodle-51-public-layout-and-router).

## Versiones personalizadas para un cliente
Haz un *fork* y agrega solo una carpeta `client/`:
- `client/defaults.php` devuelve los **valores por defecto** de los ajustes: colores, ayuda, redes, footer, `mb2compat`, etc.
- `client/client.scss` agrega estilos propios.

Como no se modifica ningún archivo común, las versiones nuevas de Hagroz se integran con `git merge upstream/main` sin conflictos.

## Migración desde MB2
- `tools/migrate_mb2pages.php` convierte las páginas del builder MB2 (`[mb2page pageid="N"]`) a HTML Bootstrap 5 y copia sus imágenes. Hace backup antes de modificar nada y permite revertir con `--restore`.
- `tools/fetch_plugins.php` descarga desde moodle.org las versiones de tus plugins compatibles con 5.x.

El paso a paso y las lecciones de una migración real de 4.5 a 5.3 (Chat y Encuesta, `mod_hvp`, Atto, `qtype_aitext`) están en el [README en inglés](README.md#migrating-from-mb2-new-learning).

## Soporte
Se aceptan reportes de problemas y *pull requests*. Para soporte comercial, migraciones desde MB2 o versiones personalizadas del tema: **Boson Tech S.A.**, <https://www.bosontechcr.com>.
