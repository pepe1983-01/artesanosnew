# Informe de Proyecto: Artesanos.com

**Autor:** Jose Luis Cruz  
**Fecha:** 16 de Marzo de 2026  
**Proyecto:** Plataforma de Gestión y Exposición para Artesanos

---

## 1. Justificación de Entorno IDE Utilizado
Para el desarrollo de este proyecto se seleccionó **Visual Studio Code (VS Code)** como entorno de desarrollo principal. Las razones de esta elección incluyen:

*   **Versatilidad:** Soporte nativo y mediante extensiones para PHP, SQL, HTML y CSS en una sola herramienta.
*   **Extensiones Específicas:** El uso de *PHP Intelephense* facilitó el autocompletado y la navegación por el código, reduciendo errores de sintaxis en los controladores.
*   **Integración con Git:** El control de versiones integrado permitió gestionar los cambios de forma eficiente.
*   **Ligereza:** Menor consumo de recursos en comparación con IDEs más pesados como PHPStorm, manteniendo una respuesta fluida durante la codificación.

## 2. Listado de Problemas Surgidos y Soluciones

| Problema | Descripción | Solución |
| :--- | :--- | :--- |
| **Error de Conexión PDO** | Al inicio, el script no conectaba con la base de datos de XAMPP. | Se ajustaron las credenciales en el archivo de configuración a `root` y contraseña vacía, asegurando que el socket de MySQL estuviera activo. |
| **Carga de Imágenes** | Las imágenes subidas no se visualizaban correctamente en el frontend. | Se implementó una lógica de validación de rutas absolutas y se verificaron los permisos de escritura en la carpeta `uploads`. |
| **Inyección SQL** | Riesgo potencial al capturar datos de formularios de registro. | Se migraron todas las consultas a **Sentencias Preparadas de PDO**, eliminando la concatenación directa de variables. |

## 3. Aportes Relevantes y Especificaciones Técnicas

### Aspectos de Diseño de Interfaz
*   **Estética Premium:** Se utilizó una paleta de colores basada en tonalidades neutras y pasteles para resaltar las obras de arte.
*   **Tipografía Moderna:** Implementación de las fuentes *Outfit* e *Inter* vía Google Fonts para mejorar la legibilidad.
*   **Interactividad:** Se añadieron micro-animaciones en botones y tarjetas de productos para mejorar la experiencia del usuario (UX).

### Seguridad y Estructura
*   **Arquitectura MVC:** Separación de responsabilidades entre Modelos (datos), Vistas (interfaz) y Controladores (lógica), facilitando el mantenimiento a futuro.
*   **Procesamiento de Imágenes:** Integración de `Croppie.js` para permitir a los usuarios recortar sus fotos antes de subirlas, garantizando uniformidad en el catálogo.
