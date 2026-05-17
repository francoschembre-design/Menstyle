# MenStyle — Guía de instalación en el VPS

Tienda online de ropa masculina con panel administrativo, control de stock por
variantes (talla × color), carrito en `localStorage` y checkout por WhatsApp.

---

## 1. Subir la carpeta al VPS

Por FileZilla (o FTP) subir TODA la carpeta `MenStyle/` a:

```
/var/www/menstyle/
```

Asignar permisos:

```bash
sudo chown -R www-data:www-data /var/www/menstyle
sudo chmod -R 755 /var/www/menstyle
sudo chmod -R 775 /var/www/menstyle/uploads
```

> La carpeta `/uploads/` debe tener permisos de escritura para que el
> admin pueda subir fotos.

---

## 2. Crear la base de datos MySQL

Conectarse al MySQL del VPS:

```bash
sudo mysql -u root -p
```

Y ejecutar:

```sql
CREATE DATABASE menstyle CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'menstyle_user'@'localhost' IDENTIFIED BY 'TU_PASSWORD_FUERTE';
GRANT ALL PRIVILEGES ON menstyle.* TO 'menstyle_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## 3. Importar el esquema y los productos

```bash
mysql -u menstyle_user -p menstyle < /var/www/menstyle/install/setup.sql
```

Esto crea las 5 tablas, el admin por defecto y carga los 5 productos
de muestra con sus variantes (tallas + colores + stock).

---

## 4. Editar credenciales de la BD

Abrir `includes/db.php` y reemplazar:

```php
define('DB_PASS', 'CAMBIAR_PASSWORD_AQUI');
```

por la contraseña real que usaste arriba.

---

## 5. Configurar Nginx

Crear `/etc/nginx/sites-available/menstyle`:

```nginx
server {
    listen 80;
    server_name menstyle.tudominio.com;
    root /var/www/menstyle;
    index index.php index.html;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # URLs limpias para producto
    location ~ ^/producto/(\d+)/?$ {
        try_files $uri /producto.php?id=$1;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
    }

    # Bloquear carpetas sensibles
    location ~ ^/(includes|install)/ { deny all; return 403; }
    location ~ \.(sql|log|md|env)$  { deny all; return 403; }

    # Cache estático
    location ~* \.(css|js|webp|jpg|jpeg|png|woff2|svg)$ {
        expires 30d;
        access_log off;
    }
}
```

Activar y recargar:

```bash
sudo ln -s /etc/nginx/sites-available/menstyle /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

(Opcional pero recomendado) certbot para HTTPS:

```bash
sudo certbot --nginx -d menstyle.tudominio.com
```

---

## 6. Cambiar la contraseña del admin **(crítico)**

Por defecto:

- **Usuario:** `admin`
- **Contraseña:** `Admin2024!`

Entrar a `https://menstyle.tudominio.com/admin/login.php` y, en cuanto
funcione todo, regenerar el hash con un script PHP rápido:

```bash
php -r 'echo password_hash("TuNuevaClaveFuerte", PASSWORD_DEFAULT), PHP_EOL;'
```

Reemplazar el `password_hash` del usuario `admin` con un UPDATE:

```sql
UPDATE admins SET password_hash = '<PEGAR_EL_HASH_AQUI>' WHERE usuario = 'admin';
```

---

## 7. Verificar WhatsApp

En `includes/config.php`:

```php
define('WHATSAPP_NUMERO', '584141451010'); // 0414-1451010
```

Ya está configurado con el número provisto. Si cambia, editar ese valor
(formato internacional, sin `+` ni guiones).

---

## 8. Probar la tienda

Visitar:

- `https://menstyle.tudominio.com/` → catálogo público
- `https://menstyle.tudominio.com/admin/login.php` → panel admin

Verificar:

- [ ] El hero carga el carrusel y cambia solo cada 10 s
- [ ] Los filtros de talla y color combinan correctamente
- [ ] El modal abre con animación slide-up al tocar un producto
- [ ] "COMPRAR YA" redirige a `/carrito.php?checkout=1`
- [ ] El badge del carrito (bottom navbar) se actualiza al añadir productos
- [ ] El formulario de pedido envía y abre WhatsApp con el resumen
- [ ] El admin puede editar stock y ver pedidos

---

## 9. Subir nuevos productos

Desde el panel:

1. Ir a **Productos → + Nuevo producto**
2. Llenar nombre, descripción, precio, categoría
3. Subir imagen principal (jpg, png o webp, máximo 5 MB)
4. Marcar **Destacado** si quiere que aparezca en el carrusel del hero
5. Categoría `mas_vendidos` → aparece en la sección "Más vendidos"
6. Guardar y luego ir a **Stock → Gestionar** para crear sus variantes
   (talla, color, hex y stock)

---

## 10. Lo que el dueño del negocio puede hacer desde su panel

- Agregar y editar productos con fotos
- Ver cuántas unidades quedan por talla y color
- Actualizar stock en línea sin recargar la página
- Recibir pedidos y cambiar su estado
- Contactar al cliente por WhatsApp con un clic
- Poner productos en oferta con precio tachado
- Destacar productos en la portada (hero/carrusel)
- Marcar productos como agotados u ocultarlos

Todo desde el celular, sin conocimientos técnicos.

---

## Estructura final

```
menstyle/
├── index.php              ← Catálogo público
├── producto.php           ← Detalle producto
├── carrito.php            ← Carrito + checkout
├── pedido.php             ← Confirmación + WhatsApp
├── .htaccess
├── api/
│   └── productos.php      ← JSON de productos+variantes
├── admin/
│   ├── login.php
│   ├── dashboard.php
│   ├── productos.php      ← CRUD productos
│   ├── stock.php          ← Stock por variante
│   ├── pedidos.php        ← Gestión pedidos
│   ├── logout.php
│   ├── _layout.php
│   └── .htaccess
├── includes/
│   ├── config.php         ← Constantes (cambiar WhatsApp, colores)
│   ├── db.php             ← Conexión PDO (cambiar password)
│   ├── auth.php           ← Sesiones + CSRF
│   ├── funciones.php      ← Helpers
│   ├── header.php
│   └── footer.php
├── assets/
│   ├── css/
│   │   ├── tienda.css     ← Base de la tienda
│   │   ├── menStyle.css   ← Hero, carrusel, modal, filtros
│   │   └── admin.css
│   ├── js/
│   │   ├── tienda.js      ← Carrito localStorage + drawer
│   │   ├── carrusel.js    ← Hero auto-rotativo 10s
│   │   ├── filtros.js     ← Buscador + filtros tiempo real
│   │   ├── modal.js       ← Modal slide-up con variantes
│   │   └── admin.js
│   └── img/
├── uploads/
│   └── productos/         ← Fotos de productos (chmod 775)
└── install/
    └── setup.sql          ← Esquema BD + datos iniciales
```

---

¡Listo! La tienda queda operativa en menos de 30 minutos.
