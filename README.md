# Comprana 🛒

Comprana es una plataforma de comercio electrónico para comprar víveres desde casa, con entrega a domicilio y pagos en línea.

[![Video Demo](https://img.shields.io/badge/Video-Demo-red?style=for-the-badge&logo=youtube)](https://youtu.be/gkjH6Vorwv8)

---

## 📸 Capturas de Pantalla

| **Inicio** | **Tienda** | **Carritos** |
| :---: | :---: | :---: |
| ![inicio](./_docs/imgs/inicio.webp) | ![tienda](./_docs/imgs/tienda.webp) | ![carritos](./_docs/imgs/carritos.webp) |

| **Pedido** | **Pago** | **Panel Admin** |
| :---: | :---: | :---: |
| ![pedido](./_docs/imgs/pedidos.webp) | ![pago](./_docs/imgs/compra.webp) | ![admin](./_docs/imgs/admin.webp) |

---

## 🛠 Stack Tecnológico

| Capa | Tecnología |
| :--- | :--- |
| **Backend** | [Laravel 12](https://laravel.com/) · PHP 8.4 |
| **Panel administrativo** | [Filament v5](https://filamentphp.com/) + [Filament Shield](https://github.com/bezhanSalleh/filament-shield) |
| **Frontend reactivo** | [Livewire v4](https://livewire.laravel.com/) · [Alpine.js v3](https://alpinejs.dev/) |
| **Estilos** | [TailwindCSS v4](https://tailwindcss.com/) · [DaisyUI v5](https://daisyui.com/) |
| **Base de datos** | MySQL / MariaDB |
| **Pagos** | [Mercado Pago SDK](https://www.mercadopago.com.co/developers/es/docs/sdks-library/server-side/php) |
| **Facturación** | [FPDF](http://www.fpdf.org/) |
| **Pruebas** | [Pest 3](https://pestphp.com/) |

---

## ✨ Funcionalidades Principales

*   🛍 **Tienda interactiva**: catálogo con búsqueda por nombre, filtro por sección, orden por precio y paginación.
*   🛒 **Carritos múltiples**: ocho carritos persistentes por usuario, con carrito activo, control de cantidades y validación de existencias.
*   📦 **Pago guiado**: confirmación de datos de contacto, validación de stock y prevención de envíos duplicados mediante un token de checkout.
*   💳 **Pagos con Mercado Pago**: preferencia de pago, webhook firmado, sincronización de estados y reintento de pagos rechazados o cancelados.
*   🧾 **Facturación automática**: factura PDF generada al aprobarse el pago, con descarga desde el pedido y descuento de stock.
*   🚚 **Seguimiento de pedidos**: estados `procesando → en camino → entregado / no entregado`, con asignación de despachador y repartidor.
*   📧 **Confirmación por correo**: notificación al cliente cuando el pago se aprueba; en desarrollo, Mailpit captura los mensajes.
*   🛡 **Administración y permisos**: gestión de productos, secciones, pedidos y usuarios; roles `administrador`, `despachador` y `repartidor` con permisos granulares.
*   🧹 **Mantenimiento automático**: eliminación mensual de pedidos sin pago ni factura después de un mes.

---

## 📖 Documentación

*   [📥 Instalación y desarrollo](./_docs/installation.md)
*   [📂 Base de datos](./_docs/database.md)
*   [🎨 Sistema de diseño](./DESIGN.md)

---

## 📄 Licencia

Este proyecto está bajo la licencia **MIT**. Consulta el archivo [LICENSE](LICENSE) para más detalles.
