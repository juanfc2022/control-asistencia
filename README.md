# Sistema de Control de Asistencia

Aplicación web desarrollada en **PHP, MySQL, HTML5, CSS3 y JavaScript Vanilla** para gestionar el llamado de lista diario, novedades y observaciones de asistencia académica o laboral.

## Características

- **Consulta y Edición por Fecha:** Permite navegar entre días anteriores para revisar o corregir asistencias ya registradas sin duplicar filas en la base de datos (`ON DUPLICATE KEY UPDATE`).
- **Registro de Estudiantes en Modal:** Permite agregar nuevos participantes directamente desde la interfaz web guardándolos en MySQL con validación de documento único.
- **Módulo de Informes y Exportación (`informes.php`):** Estadísticas consolidadas por rango de fechas, porcentaje de cumplimiento por estudiante con barras visuales, historial por día, impresión / guardado en PDF y exportación a CSV (UTF-8 con BOM para Excel).
- **Contadores y Barra de Cumplimiento en Tiempo Real:** Resumen dinámico de presentes, llegadas tarde, ausencias, excusas y porcentaje del día calculado directamente en el cliente antes de guardar.
- **Búsqueda Rápida:** Filtrado instantáneo por nombre o número de documento sin recargar la página.
- **Seguridad y Transacciones:** Uso de consultas preparadas con **PDO** y transacciones SQL para garantizar la integridad de los registros.

## Estructura del Proyecto

```text
control-asistencia/
├── base_datos.sql           # Script de creación de tablas y datos de prueba
├── conexion.php             # Conexión segura a MySQL con PDO
├── index.php                # Pantalla principal de toma de asistencia y modal de registro
├── informes.php             # Informes por rango de fechas, estadísticas, PDF y exportación CSV
├── guardar.php              # Procesamiento transaccional de asistencia en MySQL
├── registrar_estudiante.php # Alta de nuevos estudiantes en MySQL con validación PDO
├── estilos.css              # Diseño llamativo, responsivo y estilos de impresión
├── app.js                   # Filtros, contadores en vivo y barra de cumplimiento
└── README.md                # Documentación lista para GitHub
```

## Requisitos e Instalación

1. Clona este repositorio en tu servidor local (`htdocs` en XAMPP o `www` en Laragon):
   ```bash
   git clone https://github.com/juanfc2022/control-asistencia.git
   ```
2. Importa el archivo `base_datos.sql` desde phpMyAdmin para crear la base de datos `asistencia_db` y cargar los registros de prueba.
3. Verifica las credenciales de acceso en `conexion.php` (por defecto usuario `root` sin contraseña).
4. Abre el proyecto en tu navegador:
   ```text
   http://localhost/control-asistencia/
   ```

## Autor

Desarrollado por **Juan Felipe Cardona Correa**  
GitHub: [@juanfc2022](https://github.com/juanfc2022)
