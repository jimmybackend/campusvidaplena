# Fase 1 · Importación versionada

Base a1c8e18, 12 de diciembre de 2026. Alcance previo a implementación según el prompt de F1 y §§4, 9, 11 y 16–20. Resolver catálogo autorizado sin adivinar claves, preservar original y páginas, validar estructura, revisar versiones y revertir publicación. Comprobar repetición, ambigüedad, ausencia y consumo con dobles. F0 deja pendientes catálogo, IAM, piloto y esquema efectivos. Solo módulo aislado, sin rutas públicas, llamadas reales ni migración aplicada al Campus.

## Uso local reproducible

Desde la raíz ejecutar `bash tests/tutor-run.sh`. Requisitos de prueba: Linux, Bash, coreutils, Python 3.10+ con ReportLab, Poppler en /usr/bin y PHP 8.3+ CLI con mbstring, PDO SQLite y BCMath. Para PHP WebAssembly definir PHP_WASM_CLI con la ruta absoluta al ejecutable JS de @php-wasm/cli. El script crea archivos sintéticos en un directorio temporal privado, comprueba la huella antes y después, rechaza entrada inválida y elimina el directorio al salir. No necesita AWS, credenciales, ni acceso a datos escolares.

## Flujo y fronteras de confianza

1. Incluir app/tutor-drive.php en el proceso interno. Construir ReadOnlyDrive con tres closures de servidor. La primera consulta un catálogo autorizado por materia y entrega una lista con owner, folder (prefijo físico exacto con barra final), course (entero), id, revision, sha256 hexadecimal y mime. Excluir registros sin permisos o inactivos y devolver todos los candidatos autorizados sin escoger un ganador. La segunda revalida propietario, ACL y versión por ID y devuelve un stream PHP de lectura. La tercera envía los bytes a un worker aislado y devuelve el JSON decodificado. No hay implementación contra el catálogo real mientras falte su contrato. No resolver por nombre visible ni usar el prefijo del chat.
2. Ejecutar el worker fuera de PHP-FPM, sin red, secretos o permisos de escritura sobre originales, con límites externos de memoria, tiempo y disco. Comando de referencia en el entorno aislado: `python3 scripts/tutor-extract.py < original.pdf > resultado.json`. Solo consumir resultado si termina con código cero. No registrar stdout en logs. Entrada limitada a 24 MiB y 400 páginas, texto a 256 KiB por página y 12 MiB total. Son límites locales revisables. La opción --ocr usa Tesseract con spa solo en páginas sin texto, marca revisión y requiere autorización para instalar dependencias ausentes. Los límites del proceso no sustituyen el aislamiento.
3. Construir Importer con PDO dedicado, adaptador, propietario y carpeta confirmados y callback que compruebe identidad autenticada, rol, escuela, materia y acción import/review/publish. Ningún endpoint está conectado. stage(actor, course) devuelve digest. Guarda páginas por lotes de 20 en una transacción y serializa sobre CourseSubjects en MySQL. La misma combinación de curso, propietario, ID, revisión y hash evita releer el PDF. Un fallo revierte todos los lotes. Una nueva extracción corregida requiere nueva revisión autorizada.
4. preview(actor, course, digest) devuelve fuente, incidencias y páginas con texto y marcas JSON de línea, etiqueta y unidad. Renderizar como texto escapado, nunca como HTML. Los patrones en español son candidatos, no reconstruyen diseños gráficos ni certifican la intención académica. Revisar encabezados, numeración, tablas, secciones globales, conteo de preguntas y bibliografía contra el original. No se generan preguntas, notas ni actividades. Los faltantes y páginas vacías bloquean publicación. Para texto extraído con OCR consultar el cotejo de esta revisión.
5. link(actor, course, digest, page, content, resource) asocia opcionalmente una página a contenido y recurso existentes de la misma materia sin reemplazar sus datos. decide(actor, course, digest, expected, reason) registra aprobación explícita con secuencia esperada, inicialmente cero. Para revertir usar la versión anterior y la secuencia actual, o null para retirar. La última secuencia por materia es la decisión vigente. Nunca borrar versiones. Conservar el digest asignado a cursos ya iniciados cuando exista integración académica.

## FinOps de inferencia compartida

app/tutor-usage.php es opcional para clasificación de páginas. No hay inferencia en la extracción determinista. Inyectar exclusivamente en backend un transporte Converse sin reintentos automáticos. Reutilizar campusAwsOptions de app/aws.php y cliente BedrockRuntime tras validar flags, modelo, región y permisos. No se conectó un cliente real. La tarifa debe ser inmutable, aprobada, vigente en UTC y aplicable a entrada y salida estándar sin caché ni categorías adicionales. No se incluyen precios reales. Exigir BCMath y sesión PDO dedicada con autocommit, UTC y modo estricto.

classify(digest, page, rateId, retry) limita contexto a una página de hasta 16000 bytes y valida una etiqueta cerrada. La respuesta se devuelve como propuesta sin alterar el original. Cada reserva identifica documento y materia, operación, página, número de intento y tarifa histórica. Un error de transporte sin métricas queda sin monto, nunca como cero. Una respuesta inválida con consumo conserva sus tokens y costo. Reintentos explícitos 1 y 2 solo tras error. Una reserva pendiente tras interrupción bloquea repetición y requiere conciliación manual. No sumar este costo compartido por alumno. El servicio no altera el chat público.

## Integración bloqueada y reversión

- Antes de autorizar database/tutor-001.sql, comparar motor, tipos, índices, nombres, zona, tamaño de paquete y permisos en una copia restaurable. Inspeccionar tablas preexistentes porque IF NOT EXISTS no corrige divergencias. Ensayar dos aplicaciones en la versión objetivo. El actualizador de Campus exige mantenimiento ante cambios database/. No ejecutar en producción desde este PR.
- Permisos futuros acotados a lectura de las relaciones y tarifas, altas de versiones, páginas, revisiones y consumos y actualización de enlaces y resultado de reservas. Separar DBA y tarifa histórica de la identidad de ejecución. Comprobar bloqueo real con dos sesiones y privilegios mínimos. Mantener acceso de originales exclusivamente de lectura mediante Drive.
- Para retirar el módulo desconectar el proceso interno, volver al código anterior y conservar las tablas y evidencias. El DDL puede confirmar cambios parciales. Recuperar desde respaldo probado solo mediante aprobación independiente.
- Pendientes: contrato de catálogo y cuenta confirmados, versión y hash del PDF piloto, 115 páginas por verificar, revisión docente, prueba OCR sobre el piloto si es necesaria, IAM, modelo, tarifas y autorización de gastos. Sin migraciones de producción, sin pruebas reales de Bedrock ni S3. F2 no iniciada.

## Evidencia local inicial (d2418a0)

PHP 8.5.13 WebAssembly con PDO SQLite en memoria. El ensayo elimina únicamente la cláusula de motor y charset del DDL, usa relaciones sintéticas y activa claves foráneas. No demuestra compatibilidad operativa con MariaDB. Pasaron 28 comprobaciones del módulo y 22 del chat, incluida reversión tras fallo inducido en la página 21, reintento, conflicto de revisión, hash incorrecto, aislamiento de carpeta y costos con JSON inválido. El PDF sintético de dos páginas conservó su SHA-256. Se rechazó la entrada inválida sin salida parcial.

## Continuación desde 21be8de

Objetivo de esta revisión: comprobar OCR selectivo con una página escaneada y una digital, probar el DDL y los servicios PHP en MariaDB aislada y repetir la regresión. Solo datos sintéticos, sin AWS ni conexiones al Campus.

### Resultados que actualizan la evidencia inicial

| Comando desde la raíz | Resultado y alcance |
|---|---|
| bash tests/tutor-run.sh | 35 comprobaciones de importación y 22 del chat con PHP 8.4.28 CLI y PDO SQLite. Un segundo PDF sintético tiene 115 páginas. Se verificaron SHA-256, reimportación, orden y texto de las páginas añadidas 3–115. No acredita el PDF académico. |
| python3 tests/tutor-ocr.py | PDF mixto generado con Pillow, ReportLab y DejaVu Sans. Tesseract reconoció exactamente «Métodos de Estudio Bíblico» en la imagen. La página digital permaneció igual. |
| bash tests/tutor-mariadb.sh --bootstrap | MariaDB 10.11.18 y 11.8.9 locales. En cada motor se aplicó dos veces el mismo archivo SQL sin modificar sobre cuatro tablas de referencia sintéticas. Se verificaron cinco tablas InnoDB, reversión de transacción, dos decisiones conservadas, retiro, importes DECIMAL y texto con tildes. |
| bash tests/tutor-mariadb.sh | El entorno rechazó el socket UNIX en 11.8.9 antes de conectar PDO. Sin evidencia de integración PHP–MariaDB, privilegios reales o contención entre sesiones. |

Los ensayos MariaDB requieren una cuenta local sin privilegios y los binarios de servidor, instalación y cliente. MARIADB_BASE permite apuntar al prefijo de binarios aislados en lugar de /usr. Se crea un directorio temporal de datos y se desactiva la red. La opción --bootstrap procesa solo SQL sin abrir un socket. Una prueba negativa en una copia temporal que exigía seis tablas en vez de cinco produjo el error esperado de restricción 4025 en 10.11.18. No usar datos de producción.

Para repetir OCR, usar el idioma spa instalado o establecer TUTOR_TESSDATA desde la configuración del worker a un directorio confiable de modelos. Se usó [spa.traineddata de tessdata_fast](https://github.com/tesseract-ocr/tessdata_fast/blob/87416418657359cb625c412a48b6e1d6d41c29bd/spa.traineddata) con SHA-256 6f2e04d02774a18f01bed44b1111f2cd7f3ba7ac9dc4373cd3f898a40ea6b464. No se incluye el modelo en el repositorio.

### Cotejo humano de texto OCR

El revisor compara cada página marcada con la imagen original y confirma explícitamente el texto exacto. Como sexto argumento de decide se entrega un mapa de número de página a SHA-256 de original_text, sin normalizar espacios ni saltos. No rellenar automáticamente desde el servidor. Se comprueban todas las huellas, la autorización review_ocr además de publish y review, y la ausencia de cualquier incidencia distinta de OCR. La decisión conserva revisor, versión, motivo y huella del conjunto ordenado. No se modifica la página ni se otorga una calificación. Si la transcripción es incorrecta, conservar el borrador y preparar una revisión corregida con identificador nuevo.

Siguen pendientes la evidencia del catálogo real y del piloto, el acceso de lectura a la configuración efectiva, las pruebas de integración PDO contra MariaDB y el visto bueno académico. No se habilitó transporte de inferencia real.

## Revisión del lector y diagnóstico de entorno

Alcance desde e289a23. Distinguir secciones de encabezados de continuación, verificar idempotencia sin publicar y preparar un diagnóstico local sin datos personales ni cambios de infraestructura. Solo casos sintéticos en el repositorio.

### Lector paginado

El lector distingue las portadas numeradas de las cabeceras compuestas y del índice. Marca la primera aparición de cada actividad y lectura, conserva las continuaciones y detecta saltos en la numeración de preguntas. Las marcas señalan el inicio en el texto original de la página, no son respuestas ni una transcripción independiente de preguntas multilínea. El producto global no acredita automáticamente productos de cada unidad. La detección es heurística y requiere revisión docente. Una etiqueta no reconocida no demuestra que la competencia esté ausente.

Prueba privada autorizada sobre una copia de Google Drive sin acceso a AWS. La cantidad de páginas difiere de la prevista en la especificación. El lector anterior fallaba con unit_limit al contar cabeceras repetidas. Con la corrección se comprobó extracción, coincidencia de cada texto de página con la salida del extractor, segunda carga idempotente y bloqueo de publicación por incidencias. No se confirmó identidad de versión con ArcadeCloud ni se vinculó a una materia real. Sin contenido académico, identificadores del proveedor, rutas ni huellas del original en este repositorio. El caso sintético de 115 páginas sigue siendo una prueba independiente.

Regresión con bash tests/tutor-run.sh en PHP nativo 8.4.28 y WebAssembly 8.5.13. En cada entorno pasaron 40 comprobaciones del módulo y 22 del chat. Cinco nuevas verifican cabeceras, continuación de temas, preguntas entre páginas, producto global y salto de numeración.

### Diagnóstico CLI independiente

scripts/tutor-preflight.php puede ejecutarse como archivo independiente fuera de public y del checkout activo, con la identidad habitual del pool y el mismo entorno que PHP-FPM. Revisar primero el archivo. Si se dispone de una copia autorizada en el directorio actual, ejecutar:

```bash
sudo -u campusphp php ./tutor-preflight.php
```

Sin argumentos. Lee los archivos locales de configuración PHP de confianza y reutiliza campusDb del checkout instalado. No carga el SDK, no llama a AWS ni modifica tablas. Comprueba configuración por coincidencias booleanas y acceso a columnas con consultas de cero filas en transacción de solo lectura. El resultado readable no prueba privilegios de escritura, contenido o integridad. Las tablas Tutor pueden faltar antes de la migración. El código 2 indica comprobación incompleta. El código 0 indica que ambos bloques pudieron consultarse, no aprobación de despliegue. Revisar cada campo. No adjuntar configuración privada.

bash tests/tutor-preflight.sh verifica ausencia de configuración y fallo simulado sin exponer texto de diagnóstico privado. En el entorno de desarrollo el diagnóstico devolvió 2 por la ausencia esperada del checkout productivo y de la configuración AWS. No se ejecutó en EC2. El puente de estado consultado sigue limitado a EC2 y conectividad SSM. El servidor temporal 10.11 también rechazó la creación del socket local. Pendientes PDO–MariaDB, IAM y catálogo autorizados, equivalencia del documento y revisión académica.

## Jerarquía del material por unidades

Alcance de la revisión desde 71af88c. Preparar una vista previa privada, conservar el orden de párrafos y tablas, detectar encabezados repetidos y distinguir actividades de las lecturas internas. No publicar, fusionar ediciones ni generar consignas o calificaciones.

Decisión del propietario del 12 de diciembre de 2026. Usar las cuatro subcompetencias del PDF y tomar el Word únicamente como ejemplo de contenido desarrollado. Ver especificación maestra §5. No importar las unidades del ejemplo ni crear una actividad evaluable por cada lectura del PDF.

Para la edición paginada, app/tutor-outline.php deriva la jerarquía en Importer::preview sin duplicar la fuente ni alterar versiones. La clave de una lectura incluye digest, número de subcompetencia y número de tema. Los identificadores se interpretan solo dentro de esa versión. La propiedad units de la vista previa contiene los siguientes elementos.

| Campo | Significado |
|---|---|
| cover | Página de la portada de la subcompetencia. |
| activities | Actividades por número original, con función, páginas de instrucciones y referencias. La función puede ser diagnóstica, actividad de desarrollo o autoevaluación. |
| activities[id].readings[tema] | Páginas donde se encontró el vínculo, por cabecera explícita o por cita de tema y páginas. |
| readings[tema] | Título de inicio, páginas del documento y apartados internos con su línea y página. El texto completo se recupera de pages, sin duplicarlo. |
| mandatory | Lecturas obligatorias de la subcompetencia. Conservan además sus vínculos explícitos con actividades. |
| reading_guides | Páginas de orientación sin título numerado. |

Una referencia sin destino en su propia subcompetencia o con intervalo incompatible produce una incidencia y no se enlaza por aproximación. Un apartado con letra se registra como sección, sin presumir que sea un subtema evaluable. Las etiquetas se tratan como texto no confiable. La proyección no crea matrícula, notas ni tareas. Los formatos sin cabeceras compatibles conservan su vista de páginas y marcas.

Prueba privada de la edición elegida en SQLite temporal. Las cuatro subcompetencias y todas las lecturas numeradas quedaron vinculadas por referencias internas, sin discrepancias de rango. Persisten avisos académicos sobre elementos no identificados de forma independiente. La equivalencia de unidades no los resuelve. Se descartaron las copias temporales. El Word se examinó como ejemplo y no se añadió al repositorio.

Pruebas sintéticas con bash tests/tutor-run.sh en PHP 8.4.28 nativo y 8.5.13 WebAssembly. En cada uno pasaron 46 comprobaciones del módulo y 22 del chat. Se verificó lectura multipágina, referencias compartidas, complementaria obligatoria, apartados, aislamiento entre subcompetencias y rechazo de rangos incorrectos.

## Programa derivado de las fuentes de cada materia

Alcance desde 97d4e2f. Admitir un PDF o un conjunto ordenado y autorizado, obtener una propuesta de secuencia mediante marcas de IA sobre líneas reales y conservarla por versión. Comprobar idempotencia, cobertura y rechazo de agrupaciones o salidas no verificables con dobles. Sin clases en vivo, evaluación, despliegue ni servicios facturables.

### Contrato de organización automática

La fuente académica vive en el catálogo externo. El repositorio contiene pruebas sintéticas y reglas generales. En MySQL se conservan páginas y referencias derivadas para no volver a consultar el PDF en cada turno. La vía administrativa anterior de contenidos sigue intacta e independiente.

- Para un PDF, el registro autorizado de Drive conserva el contrato existente. Para varios, se requieren además collection y edition (cadenas no vacías comunes), position (entero desde 1) y parts (cantidad total). Rechazar huecos, posiciones duplicadas, mezcla de ediciones, IDs o hashes repetidos antes de extraer. La identidad del borrador depende de los documentos versionados y de su orden. El servicio stage sigue reservado al caso de un solo original.
- El trabajador interno llama a Importer::propose con actor, materia, instancia de Usage y tarifa. Exigir permisos import, review y organize y la misma base dedicada para ambos servicios. Validar primero la totalidad de las fuentes. Una página vacía o de más de 16000 bytes impide iniciar inferencia. Requiere revisión, OCR o segmentación adicional. Los resultados de extracción válidos quedan disponibles para reanudar sin publicar un conjunto parcial.
- El modelo recibe una página numerada por llamada nueva. Solo puede proponer etiquetas de inicio sobre números de línea válidos en orden ascendente. No devuelve el contenido oficial, notas ni consultas SQL. PHP reconstruye unidades y pasos en orden de lectura y conserva la procedencia de preguntas originales. El texto se recupera de TutorPages mediante digest y página. Las marcas identifican inicios, no una transcripción validada ni límites semánticos infalibles.
- Una página puede continuar una actividad del archivo anterior. Una pregunta fuera de una actividad se conserva en la introducción o en el material de la unidad para revisión. La evidencia del módulo queda separada de la última unidad. Se mantienen los avisos de cada fuente aunque el conjunto resuelva algunos faltantes. El resultado tiene estado review y no concede acceso, publica ni califica. Para documentos con lecturas agrupadas al final, cotejar la secuencia propuesta con los vínculos explícitos de preview. La interpretación de cada página aislada puede requerir rectificación.
- El conector Usage::bedrock reutiliza app/aws.php y requiere tutor_inference_enabled estrictamente verdadero en la configuración privada. No se añadió ni activó esa opción en ningún entorno. Modelo y región deben coincidir con la tarifa vigente. No activar sin aprobación de IAM, costo, privacidad y prueba controlada. Las pruebas usan transporte inyectado y carecen de acceso a AWS.
- database/tutor-002.sql amplía tutor-001 con TutorPageMaps y TutorDrafts. Requiere permisos específicos de consulta e inserción. Cada mapa se confirma junto al resultado de consumo. Una misma página y versión de prompt se reutiliza por fuente. Los intentos con error se reanudan solo con autorización explícita de reintento (1 o 2). Los estados pendientes o con consumo desconocido requieren conciliación. Incrementar la versión del prompt al cambiar el contrato. Ante reversión desconectar el organizador y conservar historial y tablas. No aplicar DDL en producción sin respaldo y autorización.
- La secuencia pedagógica en vivo corresponde a F3 y F6. Reutilizar preguntas originales antes de generar nuevas desde fragmentos aprobados corresponde a F5. La propuesta de F1 no genera preguntas de examen ni registra avance de alumnos.

Evidencia de la revisión. bash tests/tutor-run.sh pasó 66 comprobaciones de F1 y 22 del chat en PHP nativo 8.4.28 y WebAssembly 8.5.13 con SQLite. bash tests/tutor-mariadb.sh --bootstrap pasó con las dos migraciones aplicadas dos veces en MariaDB 10.11.18 y 11.8.9 locales. Sintaxis válida en 31 PHP. Pruebas de diagnóstico y OCR español correctas. Sin conexión PDO–MariaDB ni inferencia reales.
