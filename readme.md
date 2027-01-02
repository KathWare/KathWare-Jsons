# KathWare JSONs

Datos públicos utilizados por las herramientas, catálogos y páginas de [KathWare](https://kathware.com.ar/).

**Los JSON de la raíz son datos públicos.** El plugin de uso propio [KathWare Site Core](wordpress/site-core/README.md) se desarrolla aparte en `wordpress/site-core/`, con código público y versionado. Subir un JSON no modifica automáticamente la página pública; instalar o actualizar el plugin es un paso independiente.

**Catálogo de aplicaciones:** versión `2027.01.01.2`, actualizado el 01/01/2027.

**Frases:** versión `1.3.4`, actualizada el 29/12/2026. [Historial y fuentes de incorporaciones](version.md#frases-134--29122026).

## Organización

- Los cinco recursos públicos `apps.json`, `anuncios.json`, `colaboraciones.json`, `frases.json` y `version.json` mantienen sus rutas de raíz: forman parte del contrato que consume el sitio.
- [Site Core](wordpress/site-core/README.md): código del plugin específico de KathWare. [Pruebas](wordpress/tests/site-core.php); aún no es un paquete instalable.
- [Archivo de la skill de Alexa retirada](archive/skill-alexa/README.md). Su política histórica sigue en [la ruta antigua](Politica%20de%20Privacidad.md) para no romper enlaces externos.
- [Historial](version.md) · [licencia](LICENSE.md).

## Archivos actuales

| Archivo | Datos | Estructura |
| --- | --- | --- |
| [`frases.json`](./frases.json) | 169 frases de KathWare Dice | Arreglo de objetos `{ "texto", "autor" }` |
| [`apps.json`](./apps.json) | 76 aplicaciones en 11 categorías | `categorias`, `aplicaciones` |
| [`anuncios.json`](./anuncios.json) | 15 fichas de servicios, emprendimientos y recomendaciones | `categorias`, `anuncios` |
| [`colaboraciones.json`](./colaboraciones.json) | 6 formas de apoyar el sitio | `categorias`, `colaboraciones`, `contacto` |
| [`version.json`](./version.json) | Versiones independientes de los recursos | `recursos` |

Los datos de apps, anuncios y colaboraciones se transcribieron de los contenidos HTML utilizados en KathWare, conservando la identificación, el orden y las URLs de las fichas.

## Contrato de datos

- `id`: identificador estable de ficha; debe conservarse para no romper enlaces a fragmentos (por ejemplo `/apps/#softbraille`).
- `categoria`: identifica la sección a la que pertenece la ficha.
- `orden`: orden de publicación original, no aleatorio.
- `activa`: permite excluir una ficha de un catálogo o selección de promociones sin borrarla.
- `etiqueta` y `tipo`: identifican la clase de promoción y permiten generar sus rótulos accesibles.
- `contenido`: secuencia ordenada de bloques de tipo `parrafo` o `lista`; el campo `html` o cada elemento de lista puede contener HTML editorial básico (énfasis, enlaces, etc.). **El componente que los renderiza debe sanear el HTML y los atributos antes de mostrarlo.**
- `enlaces` (apps): conservan el texto descriptivo de cada enlace, su URL, apertura externa y relación `rel`.

Los datos bancarios de `colaboraciones.json` son públicos porque se publican para recibir aportes voluntarios. Revisarlos y mantenerlos actualizados antes de utilizarlos en una página.

## Versiones y caché

Consultar [`version.json`](./version.json). Cada recurso tiene su versión y fecha de última edición. **Al actualizar un JSON, cambiar también su versión en `version.json`.** Eso permite que los componentes web detecten una nueva publicación sin descargar repetidamente todos los catálogos.

Ejemplo de consulta (sin asumir que ya exista un lector de catálogos instalado en WordPress):

```js
const raiz = "https://raw.githubusercontent.com/KathWare/KathWare-Jsons/main/";
const manifiesto = await fetch(raiz + "version.json").then(r => {
  if (!r.ok) throw new Error("No se pudo cargar el manifiesto");
  return r.json();
});
const version = manifiesto.recursos.apps.version;
const catalogo = await fetch(raiz + "apps.json?v=" + encodeURIComponent(version))
  .then(r => {
    if (!r.ok) throw new Error("No se pudo cargar el catálogo");
    return r.json();
  });
```

Cuando el sistema de caché y los renderizadores estén listos, las páginas y los fragmentos de WPCode Lite podrán leer estos archivos sin modificar el tema Femina.

## Compatibilidad con KathWare Dice

`frases.json` conserva su esquema original: un arreglo de `{ "texto", "autor" }`. No se requiere modificar las frases para incorporar los nuevos catálogos. Las citas propias, los personajes de ficción, las reflexiones del diálogo con IA y las síntesis filosóficas se diferencian mediante `autor`, sin añadir propiedades. Las fuentes de las incorporaciones se documentan en `version.md`.

## Antecedentes

Este repositorio nació como el proyecto de la antigua skill de Alexa «Pastillas Inspiradoras», que ya fue retirada. Los archivos de esa etapa se conservan en [archive/skill-alexa](archive/skill-alexa/README.md), **pero la skill no se mantiene ni forma parte de las funcionalidades actuales de KathWare**.

## Licencias

La reorganización del repositorio no cambia los derechos de autor ni las condiciones previas de los contenidos. Consultar [`LICENSE.md`](./LICENSE.md) y las atribuciones originales de cada recurso.
