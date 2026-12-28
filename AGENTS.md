# Instrucciones de desarrollo de KathWare

- La IA propone, explica, implementa y automatiza; Katherine conserva las decisiones funcionales, técnicas, arquitectónicas y de accesibilidad, las pruebas finales y la aprobación de publicación.
- Todo comentario explicativo del código fuente propio comienza con `KWComment` inmediatamente después del delimitador del lenguaje (espacio opcional): `// KWComment`, `/* KWComment`, `<!-- KWComment`, `# KWComment`, `-- KWComment`. Documentá propósito, módulos y funciones, preferentemente en español.
- Preservá comentarios con semántica para herramientas: cabeceras obligatorias de WordPress, directivas de bloques, marcadores de compilación, shebangs, licencias y docblocks estructurados. No insertes comentarios en JSON estricto. No edites dependencias, minificados, código de terceros o copias históricas. Si una salida generada debe actualizarse, reconstruí desde la fuente y verificá la equivalencia.
- El código debe ser comprensible, navegable con lector de pantalla y mantenible sin depender de una IA. Documentá decisiones, pruebas, limitaciones y cambios en el repositorio. No declares estable o publicada una versión sin validación humana.
- [Metodología de desarrollo y convención KWComment](https://github.com/KathWare/WorkSpace/blob/main/docs/Development-Methodology.md).
