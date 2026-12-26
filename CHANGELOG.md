# Historial de cambios

## 1.0.4

- **Seguridad:** la búsqueda y su vista previa son ahora solo para SuperAdmin, como ya lo era el reemplazo. Antes, cualquier empleado con acceso al gestor de módulos podía buscar en toda la base de datos y ver fragmentos de cualquier tabla, incluidas claves de API y contraseñas cifradas. Afecta a todas las versiones anteriores: conviene actualizar.

## 1.0.3

- Guía de instalación y uso en PDF, en español e inglés, dentro del módulo (`docs/`) y enlazada desde el pie de la configuración.
- Pie común de los módulos Buhoc, con enlace a buhoc.com en pestaña nueva.
- Corregido: en inglés, el nombre del módulo salía como «DB Search &amp;amp; Replace».

## 1.0.2

- La cabecera de la configuración muestra la versión del módulo, como en el resto de módulos Buhoc.

## 1.0.1

- Al instalar o actualizar, el módulo avisa a Buhoc del dominio de la tienda, su nombre y las versiones del módulo, PrestaShop y PHP, para saber cuántas tiendas lo usan. Espera 3 segundos como mucho y nunca hace fallar la instalación. No envía datos de productos, clientes ni pedidos.

## 1.0.0

Primera versión pública de Buhoc DB Search & Replace: vista previa, reemplazo seguro con datos serializados, tablas excluidas, SuperAdmin y copia de seguridad obligatorios, registro de cada ejecución.
