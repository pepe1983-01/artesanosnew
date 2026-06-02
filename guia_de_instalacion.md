# Guía de Instalación y Ejecución - Artesanos.com

Esta guía detalla los pasos necesarios para poner en marcha el sistema de red social para artesanos en un entorno local utilizando **XAMPP**.

## 1. Requisitos Previos
*   **XAMPP**: Descarga e instala [XAMPP](https://www.apachefriends.org/index.html) con soporte para PHP 8.1 o superior.
*   **Archivos del Proyecto**: Asegúrate de tener la carpeta `artesanos` con todo el código fuente.

## 2. Ubicación del Proyecto
Mueve la carpeta `artesanos` al directorio de documentos públicos de tu servidor local.
*   **Ruta estándar**: `C:\xampp\htdocs\artesanos`

## 3. Inicio de Servicios (XAMPP Control Panel)
1.  Abre el **XAMPP Control Panel**.
2.  Haz clic en el botón **Start** junto a los módulos **Apache** y **MySQL**.
3.  Asegúrate de que los nombres de los módulos se pongan en color verde, indicando que están corriendo correctamente.

## 4. Configuración de la Base de Datos
El sistema utiliza una base de datos MySQL llamada `artesanos_db`.
1.  Abre tu navegador y entra a [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
2.  Haz clic en **Nueva** (en el menú lateral izquierdo).
3.  Nombre de la base de datos: `artesanos_db`.
4.  Cotejamiento: Selecciona `utf8mb4_unicode_ci`.
5.  Haz clic en **Crear**.

### Importación de Tablas
1.  Dentro de la base de datos `artesanos_db`, ve a la pestaña **Importar**.
2.  Haz clic en **Seleccionar archivo** y elige el archivo `schema.sql` que se encuentra en la raíz del proyecto.
3.  Baja hasta el final y haz clic en **Importar**.

> [!NOTE]
> El sistema ya ha sido inicializado con intereses predeterminados (Cerámica, Tejido, etc.) para que las funciones de búsqueda y perfil funcionen de inmediato.

## 5. Verificación de Conexión
Asegúrate de que el archivo `config/Database.php` tenga las credenciales correctas:
*   **Host**: `localhost`
*   **DB Name**: `artesanos_db`
*   **User**: `root`
*   **Password**: (Vacío por defecto en XAMPP)

## 6. Acceso al Sistema
Una vez configurado todo, abre tu navegador y accede a:
[**http://localhost/artesanos**](http://localhost/artesanos)

### Datos de Prueba
Puedes usar estos correos para ingresar (si ya importaste el esquema):
*   **Usuario**: `test@example.com` (Contraseña: `123456`)
*   **Usuario**: `augustoluceropollio@gmail.com`

## 7. Solución de Problemas Comunes
*   **Error de Conexión**: Verifica que MySQL esté encendido en XAMPP.
*   **Página en Blanco**: Revisa que la carpeta se llame exactamente `artesanos` dentro de `htdocs`.
*   **Imágenes no cargan**: Asegúrate de que las carpetas `uploads/gallery` y `uploads/profiles` existan y tengan permisos de escritura.

---
*Guía generada para el mantenimiento y despliegue del proyecto Artesanos.*
