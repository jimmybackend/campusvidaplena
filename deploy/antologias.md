# Antologías en la base de datos

La primera edición autorizada es introduccion_filosofia_2027.sql (SHA-256 926d48b14016b194f7b19133ee444dc91a4d81ce2c052b154dd0417132fabeb9). El paquete académico no forma parte del repositorio público.

1. Respaldar CourseContents del curso 1 y verificar sus 23 entradas base.
2. Aplicar scripts/habilitar-importacion-antologias.sql una sola vez con la cuenta administradora local de MariaDB. Este permiso es únicamente UPDATE de description; no se habilita ejecución de SQL arbitrario.
3. En el panel Administración > Contenido, seleccionar Introducción a la Filosofía y abrir Importar antología académica. Seleccionar el archivo autorizado; alternativamente, instalarlo en /etc/campusvidaplena/contenidos/introduccion_filosofia_2027.sql con permisos de lectura para PHP y de escritura solamente para el administrador del servidor.
4. Confirmar que se actualizan 23 registros y se insertan 35. Repetir debe informar que no hubo cambios. Si hay conflicto, la transacción revierte todos los cambios.

El importador verifica el hash exacto del archivo, interpreta solo las filas de datos y utiliza PDO con parámetros. No ejecuta las sentencias SQL recibidas. La importación requiere sesión de Administración, CSRF, escuela 1000, materia 1 y coincidencia de programa. Los IDs, objetivos y demás campos existentes se conservan. La marca de edición en description evita reimportar las filas marcadas. No quitar esa marca. Los materiales son HTML, no PDF alojados para descarga. La vista administrativa muestra HTML restringido sin atributos ejecutables.

La carpeta de paquetes está fuera del directorio public y del checkout para evitar descargas públicas y cambios no versionados que bloqueen la actualización del Campus.
