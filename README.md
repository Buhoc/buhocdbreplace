# Buhoc DB Search & Replace · Módulo gratuito para PrestaShop 9

Busca y reemplaza texto en **toda la base de datos de PrestaShop** desde el
back office, con **vista previa** antes de tocar nada y **sin romper los datos
serializados**. Es el módulo que necesitas al cambiar la tienda de dominio, al
pasar de `http` a `https` o al corregir un texto repetido en cientos de
productos.

Módulo gratuito y de código abierto (licencia MIT) de [Buhoc](https://www.buhoc.com).

📄 **Guía en PDF dentro del módulo** (español e inglés): `docs/readme_es.pdf` y `docs/readme_en.pdf`, enlazadas desde el pie de la configuración.

📖 **Guía completa, instalación paso a paso y preguntas frecuentes:** [www.buhoc.com/buscar-reemplazar-base-datos-prestashop/](https://www.buhoc.com/buscar-reemplazar-base-datos-prestashop/)

## Demostración en vídeo

[![Vista previa de Buscar y reemplazar en PrestaShop 9](https://www.buhoc.com/wp-content/uploads/2026/12/miniatura-dbreplace.jpg)](https://www.buhoc.com/videos-prestashop/buscar-reemplazar-base-datos/)

[Ver cómo detectar reemplazos indeseados en otras traducciones en 1 min 24 s](https://www.buhoc.com/videos-prestashop/buscar-reemplazar-base-datos/)

## Qué hace

- **Vista previa sin cambios:** lista cada tabla y columna donde aparece el texto,
  con el número de filas y apariciones, y un ejemplo de antes y después.
- **Seguro con datos serializados:** los valores PHP serializados (`a:2:{s:26:"…"}`)
  se reescriben fila a fila con las longitudes correctas. Un `REPLACE` de SQL los
  deja corruptos cuando cambia la longitud del texto.
- **Coincidencia exacta** y con distinción de mayúsculas.
- **Tablas excluidas por defecto:** registros y estadísticas (`connections`,
  `guest`, `log`, `pagenotfound`, `search_index`, `mail`…). Puedes cambiar la
  lista.
- Opción de buscar también en tablas **sin el prefijo** de PrestaShop, si otras
  aplicaciones comparten la base de datos.
- **Protecciones:** solo un SuperAdmin puede buscar, ver la vista previa y
  reemplazar, porque la vista previa enseña contenido de toda la base de datos.
  Antes de reemplazar debe confirmar que tiene una copia de seguridad. Cada ejecución queda en
  **Parámetros avanzados → Registros**.
- Al terminar, vacía la caché de PrestaShop.
- Los valores serializados que contienen objetos y las tablas sin clave primaria
  se dejan sin tocar y se listan para revisarlos a mano.

## Requisitos

- PrestaShop **9.0 o superior** (probado en 9.2.1).
- PHP 8.1 o superior.

## Aviso de instalación

Al instalar o actualizar, el módulo envía a buhoc.com el dominio de la tienda,
su nombre y las versiones del módulo, de PrestaShop y de PHP. Así sabemos
cuántas tiendas lo usan. No envía datos de productos, clientes ni pedidos.
Espera como mucho 3 segundos y, si no hay conexión, la instalación sigue
igual. El código está en `sendInstallNotice()`.

## Instalación

1. Descarga `buhocdbreplace-x.y.z.zip` desde
   [Releases](https://github.com/Buhoc/buhocdbreplace/releases). No uses el
   botón «Download ZIP» de GitHub: crea una carpeta con otro nombre y
   PrestaShop no reconoce el módulo.
2. En el back office, ve a **Módulos → Gestor de módulos → Subir un módulo**.
3. Pulsa **Configurar** en «Buhoc Buscar y reemplazar en la base de datos».

## Uso

1. Haz una copia de seguridad de la base de datos.
2. Escribe el texto a buscar y el texto nuevo, y pulsa **Vista previa**.
3. Revisa las columnas y los ejemplos.
4. Marca la casilla de la copia de seguridad y pulsa **Reemplazar ahora**.

> **Aviso:** el reemplazo no se puede deshacer desde el módulo. Haz siempre una
> copia de seguridad antes.

## Idiomas

Inglés y español incluidos.

---

## English

Install notice: on install and upgrade the module sends buhoc.com the shop domain and name and the module, PrestaShop and PHP versions, so we know how many shops use it. No product, customer or order data is sent.

**Buhoc DB Search & Replace** is a free PrestaShop 9 module to find and replace
text across the whole database from the back office. It shows a **preview**
of every table and column first. It rewrites **PHP-serialized values** with the
correct lengths, so they don't break the way they do with a plain SQL
`REPLACE`. Typical uses are moving the shop to a new domain, switching from
`http` to `https`, or fixing text repeated across many products.

- Only a SuperAdmin can search, preview or replace, and must confirm a backup
  before replacing. Every run is logged.
- Log and statistics tables are skipped by default.
- Serialized values holding objects, and tables without a primary key, are left
  untouched and listed.
- Install the zip from [Releases](https://github.com/Buhoc/buhocdbreplace/releases),
  not GitHub's "Download ZIP".

PDF guide in English and Spanish inside the module (`docs/readme_en.pdf`), linked from the configuration footer.

Full guide (in Spanish): https://www.buhoc.com/buscar-reemplazar-base-datos-prestashop/

Requires PrestaShop 9.0+ (tested on 9.2.1) and PHP 8.1+. MIT licensed.

---

Desarrollado por [Buhoc](https://www.buhoc.com) · Módulos para PrestaShop.
