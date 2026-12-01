# Guía de Instalación y Desarrollo 📥

Comprana se ejecuta con **Laravel Sail** (Docker) para mantener un entorno de desarrollo consistente.

## Requisitos Previos

*   Docker y Docker Compose.
*   Composer 2.
*   Node.js 20.19+ o 22.12+ (solo si compilas assets fuera de Sail).

---

## Instalación con Sail

1.  **Clonar el repositorio**:
    ```bash
    git clone https://github.com/maycolmunoz/comprana.git
    cd comprana
    ```

2.  **Preparar el entorno**:
    ```bash
    cp .env.example .env
    ```

3.  **Instalar dependencias de PHP**:
    ```bash
    composer install
    ```

4.  **Iniciar los servicios**:
    ```bash
    vendor/bin/sail up -d
    ```

5.  **Instalar la aplicación**:
    ```bash
    vendor/bin/sail artisan app:install
    ```
    El comando genera la `APP_KEY`, ejecuta las migraciones, vincula el almacenamiento, carga las secciones, productos y usuarios de demostración, genera los roles y permisos, y solicita los datos del primer administrador.

6.  **Compilar los assets**:
    ```bash
    vendor/bin/sail npm install
    vendor/bin/sail npm run build
    ```

> `app:install` es seguro de repetir: conserva la `APP_KEY` existente y no vuelve a sembrar productos si ya hay datos.

### Servicios de desarrollo

| Servicio | URL |
| :--- | :--- |
| Aplicación | [http://localhost](http://localhost) |
| Panel administrativo | [http://localhost/admin](http://localhost/admin) |
| Mailpit (correo local) | [http://localhost:8025](http://localhost:8025) |
| Vite (modo desarrollo) | [http://localhost:5173](http://localhost:5173) |

Para desarrollo con recarga en caliente, ejecuta `vendor/bin/sail npm run dev` en una terminal aparte.

---

## 🔑 Variables de Entorno

Configura estas variables en `.env`:

| Variable | Propósito |
| :--- | :--- |
| `APP_URL` | URL pública de la aplicación. Mercado Pago la usa para construir las URLs de retorno. |
| `DB_*` | Conexión a MySQL/MariaDB (`mysql` es el host del servicio de Sail). |
| `MAIL_*` | Envío de correos. En desarrollo, Mailpit captura los mensajes en `http://localhost:8025`. |
| `MP_ACCESS_TOKEN` | Token de acceso de la aplicación en Mercado Pago. |
| `MP_CURRENCY_ID` | Moneda de los pagos. Por defecto, `COP`. |
| `MP_WEBHOOK_SECRET` | Secreto para validar la firma de los webhooks de Mercado Pago. |

### Configurar Mercado Pago

1.  Crea una aplicación en el [panel de desarrolladores de Mercado Pago](https://www.mercadopago.com.co/developers/panel/app).
2.  Copia el **Access Token** en `MP_ACCESS_TOKEN`.
3.  Define `MP_WEBHOOK_SECRET` con el secreto de la sección **Webhooks**.
4.  Expón la ruta `POST /webhooks` en una URL pública HTTPS. En local puedes usar un túnel; Mercado Pago no puede notificar a `localhost`.

Si `APP_URL` no es una URL HTTPS pública, la aplicación omite `auto_return` en la preferencia de pago; el flujo sigue funcionando, pero el retorno automático depende de Mercado Pago.

---

## 👥 Usuarios de Demostración

El seeder local crea estos usuarios con la contraseña `password`:

| Correo | Rol |
| :--- | :--- |
| `comprador@comprana.test` | Cliente (sin rol administrativo) |
| `despachador@comprana.test` | `despachador` |
| `repartidor@comprana.test` | `repartidor` |

El usuario `administrador` se crea durante `app:install` con los datos que ingreses. Solo los usuarios con algún rol pueden acceder al panel `/admin`.

---

## 💻 Comandos Útiles

### Aplicación

*   `vendor/bin/sail artisan boost:install`: configura Laravel Boost para tu agente de IA (opcional).
*   `vendor/bin/sail artisan model:prune --model=App\Models\Order`: elimina pedidos sin pago, factura ni estado de pago con más de un mes. Está programado mensualmente.

### Pruebas

```bash
vendor/bin/sail artisan test --compact
```

### Calidad de código

```bash
vendor/bin/sail bin pint
```

---

## 🧯 Problemas Frecuentes

*   **Error "Unable to locate file in Vite manifest"**: compila los assets con `vendor/bin/sail npm run build` o inicia Vite con `vendor/bin/sail npm run dev`.
*   **No llegan correos**: revisa Mailpit en [http://localhost:8025](http://localhost:8025).
*   **Los webhooks no actualizan el pedido**: verifica que `MP_WEBHOOK_SECRET` esté configurado y que `APP_URL` sea accesible por Mercado Pago.
*   **Cambios de estilos que no aparecen**: reinicia Vite o vuelve a compilar los assets.
