# KathWare Site Core

**0.1.0-alpha.1 — desarrollo, no instalar todavía.** Plugin de uso propio de Katherine, con código fuente público. No está destinado al directorio WordPress.org.

Primer módulo: catálogos de aplicaciones, anuncios y apoyo. El código consulta exclusivamente los JSON públicos de KathWare-Jsons mediante HTTPS, valida estructuras, mantiene caché y último dato válido, escapa HTML, y conserva la API pública de tarjetas. Los shortcodes propuestos son `[kathware_apps]`, `[kathware_ads]`, `[kathware_support]`. No activa publicidad automáticamente.

## Revisión inicial
- Sin credenciales, datos de usuarios, API keys, identificadores privados ni registros de visitas en el código.
- Origen/archivos permitidos fijos; petición segura sin redirecciones, límite de 2 MB; REST solo lectura de catálogos públicos.
- Validación básica de categorías, entradas, bloques y enlaces; salida escapada y HTML permitido acotado. Aún falta ejecutar pruebas de WordPress con datos reales y casos de entrada inválida.
- Se conservan los nombres de caché y funciones del núcleo legado por compatibilidad. No instalar a la vez que los snippets anteriores; validar primero en staging y migrar las páginas por separado.
- Módulos pendientes: portada, frases, anuncios rotativos, copyright, política de privacidad, demo de SubtitleReader y adaptaciones específicas. No incorporar los medios ni los contenidos de páginas privadas al código. No cambiar el sitio todavía.

La carpeta `wordpress/site-core` es la fuente del plugin. Los catálogos y `version.json` existentes siguen intactos. Para publicar, validar PHP/WordPress y accesibilidad; después empaquetar únicamente esta carpeta, sin los demás archivos del repositorio. Licencia del código GPL-3.0 (ver licencia general; se conservan los avisos aplicables).
