# Sistema de Admisión - Guía de Despliegue

Este sistema está listo para ser desplegado en un servidor web (Apache/PHP/MySQL).

## Requisitos del Servidor

- **PHP**: 7.4 o superior
- **MySQL/MariaDB**: 5.7 o superior
- **Servidor Web**: Apache (con `mod_rewrite` habilitado)
- **Extensiones PHP**: `pdo`, `pdo_mysql`, `gd`, `mbstring`

## Pasos para Despliegue

1. **Subir Archivos**
   - Sube todos los archivos de la carpeta del proyecto al directorio público de tu servidor (`public_html` o `www`).
   - **IMPORTANTE**: No subas la carpeta `.git` ni archivos de desarrollo si existen.

2. **Base de Datos**
   - Asegúrate de que la base de datos `admisionnos` esté creada e importada en tu servidor (phpMyAdmin).
   - Si necesitas el esquema inicial, usa un backup local (si lo conservaste).

3. **Configuración (.env)**
   - Renombra el archivo `.env.example` a `.env`.
   - Edita `.env` con las credenciales de tu base de datos de producción:
     ```ini
     DB_HOST=localhost
     DB_NAME=nombre_de_tu_bd
     DB_USER=usuario_de_tu_bd
     DB_PASS=contraseña_de_tu_bd
     ```

4. **Permisos de Carpetas**
   - Asegúrate de que las siguientes carpetas tengan permisos de escritura (755 o 777 según tu hosting):
     - `/uploads/` (y subcarpetas)
     - `/logs/`
     - `/backups/`
     - `/cache/`

5. **Seguridad**
   - El sistema detecta automáticamente si usas HTTPS para asegurar las cookies de sesión.
   - Se recomienda instalar un certificado SSL.

## Solución de Problemas

- **Error 500**: Verifica los logs en la carpeta `/logs/` o los logs de error de tu servidor.
- **Error de Conexión**: Verifica las credenciales en el archivo `.env`.
- **Páginas no encontradas**: Asegúrate de que el archivo `.htaccess` esté presente en la raíz.

## Soporte

Para soporte técnico, contactar al administrador del sistema.
