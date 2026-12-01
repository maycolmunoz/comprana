# Estructura de la Base de Datos 📂

Comprana usa **MySQL/MariaDB**. El diagrama y las relaciones cubren las tablas de dominio; las tablas de permisos y soporte se listan al final.

## Diagrama Entidad-Relación

```mermaid
erDiagram
    users ||--o{ carts : "posee"
    users |o--o{ orders : "cliente"
    users |o--o{ orders : "despachador"
    users |o--o{ orders : "repartidor"
    sections |o--o{ products : "agrupa"
    carts ||--o{ cart_product : "contiene"
    products ||--o{ cart_product : "se agrega"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar phone
        varchar address
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    sections {
        bigint id PK
        varchar name UK
    }

    products {
        bigint id PK
        varchar name UK
        text description
        int stock
        int price
        json images
        bigint section_id FK
        timestamp created_at
        timestamp updated_at
    }

    carts {
        bigint id PK
        varchar name
        boolean active
        bigint user_id FK
    }

    cart_product {
        bigint id PK
        int cant
        bigint cart_id FK
        bigint product_id FK
    }

    orders {
        bigint id PK
        enum status
        bigint total
        json items
        json stock_shortage
        varchar invoice UK
        varchar address
        varchar phone
        bigint payment_id
        varchar payment_status
        bigint customer_id FK
        bigint dispatcher_id FK
        bigint delivery_id FK
        varchar checkout_token UK
        timestamp created_at
        timestamp updated_at
    }
```

> Las tablas de permisos usan relaciones polimórficas (`model_type` + `model_id`), por eso no se conectan directamente a `users` en el diagrama.
>
> Son nullable: `orders.total`, `orders.items`, `orders.stock_shortage`, `orders.invoice`, `orders.payment_id`, `orders.payment_status`, `orders.checkout_token`, las tres relaciones de `orders` con `users`, `products.section_id`, `products.images`, `users.email_verified_at`, `users.phone`, `users.address` y `users.remember_token`.

## Relaciones Principales

*   Un **usuario** recibe ocho **carritos** al registrarse (`UserObserver`); solo uno queda activo. También puede aparecer en **pedidos** como cliente, despachador o repartidor.
*   Cada **carrito** contiene productos a través de `cart_product`, con una cantidad (`cant`) y una restricción única por par `(cart_id, product_id)`.
*   Cada **producto** pertenece a una **sección** opcional. Si la sección se elimina, `section_id` queda en `NULL`.
*   Los **pedidos** no guardan una relación directa con `products`: conservan una copia del carrito en el campo JSON `items`. Cada elemento guarda `id`, `title`, `quantity` y `unit_price`.

## Reglas de Negocio

### Pedidos

| Estado | Descripción | Siguiente estado |
| :--- | :--- | :--- |
| `procesando` | Pedido recibido y pendiente de despacho. | `en_camino` |
| `en_camino` | Pedido entregado al repartidor. | `entregado`, `no_entregado` |
| `entregado` | Pedido entregado al cliente. | — |
| `no_entregado` | No fue posible completar la entrega. | — |

Los cambios de estado solo avanzan al siguiente estado permitido. La asignación de despachador y repartidor se guarda en `dispatcher_id` y `delivery_id`.

### Pagos y facturación

*   `payment_status` refleja el estado devuelto por Mercado Pago: `approved`, `pending`, `in_process`, `in_mediation`, `rejected`, `cancelled`, `charged_back` o `refunded`.
*   `payment_id` es el identificador del pago en Mercado Pago y se usa para conciliar webhooks y retornos.
*   `checkout_token` evita procesar dos veces el mismo checkout; su índice es único.
*   Cuando el pago se aprueba, se genera un PDF privado en `storage/app/invoices` y se guarda su nombre en `invoice` (único).
*   La generación de la factura descuenta stock. Si no hay existencias suficientes, el faltante se registra en `stock_shortage` (`title`, `requested`, `available`) para revisión manual.
*   Los pedidos sin pago, factura ni estado de pago se eliminan mensualmente después de un mes (`model:prune`).

### Carritos y productos

*   `carts.active` marca el carrito en uso; la aplicación mantiene un solo carrito activo por usuario.
*   `cart_product.cant` debe ser un entero mayor que cero y no superar el stock disponible al momento del checkout.
*   `products.price` y `orders.total` se almacenan como enteros en pesos colombianos (sin decimales).
*   `products.images` es un arreglo JSON con las rutas de las imágenes en el disco `public`.
*   `products.name` y `sections.name` son únicos.

## Tablas de Soporte

| Tabla | Propósito |
| :--- | :--- |
| `roles`, `permissions`, `role_has_permissions` | Roles y permisos de Spatie Permission. |
| `model_has_roles`, `model_has_permissions` | Asignación polimórfica de roles y permisos a usuarios. |
| `migrations` | Control de migraciones ejecutadas. |
| `password_reset_tokens` | Tokens de recuperación de contraseña. |
| `failed_jobs` | Registro de trabajos en cola fallidos. |
