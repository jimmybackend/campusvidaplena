# Tutor IA · Fase 0 · Auditoría y diseño ejecutable

12 de diciembre de 2026 · Base de revisión [main 3ea6bef](https://github.com/jimmybackend/campusvidaplena/tree/3ea6bef555358acf12a1e6524d272019dfbe2780).

Alcance y criterios registrados antes de editar la aplicación. Verificar identidad, acceso académico, esquema, chat, AWS, Drive y despliegue según §§3, 18, 19, 21 y 23–25 de la especificación y el protocolo común. La aceptación documental exige fuentes reproducibles, separar evidencia local y productiva, identificar riesgos, contratos, permisos, validación y reversión. Solo documentación en PR. Sin cambios operativos, inferencia ni inicio de F1.

## 1. Evidencia y límites

Se revisaron ambos documentos en HEAD, README, guías de deploy, código y DDL. La copia de la especificación del proyecto solo difiere por el salto final. El control comenzaba en PENDIENTE. En la consulta inicial no aparecieron PR abiertos ni rama de auditoría del tutor. Los cinco commits recientes fueron 3ea6bef y 98d01e0 (planificación), ede7db9, 2a72057 y 038ed8f (chat). Sin .github/workflows en esta base. GitHub devolvió cero ejecuciones push para HEAD. Esto no acredita CI verde ni descarta automatizaciones externas.

[Fuente externa de Drive y puente](https://github.com/jimmybackend/s3/tree/1548b5696447f274f0837ec891f59a9f8c666f1d). Se revisaron .github/workflows/arcadecloud-ec2-status-bridge.yml, tools/arcadecloud-aws-bridge/requests/current.json y status.py:64–73. El informe status permite DescribeInstances y DescribeInstanceInformation. No habilita consultas SQL, comandos remotos, inventario IAM ni acceso al catálogo. No se disparó el workflow ni se editó la solicitud. El estado de una instancia tampoco demostraría esas condiciones.

El entorno local carece de PHP, Composer, clientes mysql/aws y directorios privados de Campus. No se identificó sesión operativa autorizada para inspeccionar el servidor o el catálogo privado. Ningún acceso a expedientes, descarga de PDF, llamada de inferencia, prueba HTTP productiva ni cambio en EC2, IAM, S3 o BD. Lo siguiente describe fuentes versionadas. La revisión instalada, configuración, datos y permisos efectivos quedan pendientes.

## 2. Mapa de ejecución y brechas

| Evidencia en la base | Resultado y decisión |
|---|---|
| README.md, public/index.html, scripts/index.template.html, public/api/v1/programas/teologia.json | Portada y oferta estática generada por scripts/build.mjs. El catálogo público no otorga acceso académico. |
| deploy/README.md, campus-nginx.inc y campus-php-fpm.conf de deploy | Raíz prevista /var/www/campusvidaplena/public, entrada PHP exclusiva /campus.php, límite Nginx 2m. Una carga HTTP del piloto declarado de 4.61 MB excedería ese límite. Resolver por Drive sin cambiar Nginx en esta fase. |
| app/updates.php, deploy/campus-update:48–85 y campus-update.sudoers | Actualización administrativa de main con árbol limpio, mantenimiento para BD, dependencias y archivos operativos seleccionados, lint PHP, avance ff-only y comprobación HTTPS local de estado con intento de restauración. No revierte datos. No se ejecutó el actualizador. |
| composer.json y composer.lock, app/bootstrap.php:6–100 | PHP ≥8.3, mbstring, openssl, pdo_mysql y PHPMailer ^7.4. PDO preparado, sesión y escape. Configuración prevista en /etc/campusvidaplena/dbcvp.php. La guía menciona MySQL 8 remoto y MariaDB 10.11 local por socket en vidaplena. Identificar motor y DSN activos antes de migrar. |
| public/campus.php:107–234, app/accounts.php:15–55, app/reviews.php, app/admin.php:32 | CSRF, límites, usuario activo único, password_verify, regeneración de sesión y roles Alumno, Docente, Administración. Registro provisional de 30 días según README. Distinguir revisión de cuenta, rol y permisos de escuela. |
| app/screens.php:128–155, app/education-catalogs.php, app/course-content.php:173–194,247,357 | Alumno muestra programa y grupo activos por vínculo escolar y estado de asignación. Docente muestra materias por programa y escuela. Las consultas de panel no resuelven autorización individual por ciclo. Contenido administrativo selecciona curso por ID. |
| deploy/antologias.md, app/anthology-import.php:10–115 | Importador restringido a escuela 1000, curso 1, paquete SQL de Filosofía v2 con hash, filas parametrizadas y transacción. Objetivo documentado de 23 actualizaciones y 27 altas. No prueba que se aplicaran ni sirve como asociación del piloto. |
| public/assets/bedrock-chat.js y .css, public/campus.php:4–9, app/bedrock-chat.php:19,62–66, app/chat-memory.php:45,65–74 | vista=chat-publico independiente de MySQL, sesión, hechos del catálogo y TXT condicional en Data7/Chats/. Requiere enabled, s3_enabled y raíz exacta. No reutilizar correo declarado, historial o permisos de ese chat para tutoría. |
| app/aws.php:6–46, deploy/bedrock-chat.md, deploy/aws-bedrock.php.example:6–7 | /etc/campusvidaplena/aws-bedrock.php y /opt/campusvidaplena-bedrock/vendor/autoload.php esperados. SDK externo ^3 según guía, ausente del lock del portal. Converse obtiene model_id de configuración. amazon.nova-lite-v1:0 y us-east-1 son ejemplos. Sin confirmar flags, versión instalada, permisos, región, modelo, cuotas o tarifas. |

## 3. Esquema y permisos

Líneas iniciales de [campus-edu-schema.sql](../database/campus-edu-schema.sql) en la base auditada. Los enlaces por campos homónimos requieren comprobación de integridad aunque no exista FK declarada.

| Tabla y línea | Relación observada y carencia |
|---|---|
| Users 632, UserSchools 1119, Schools 526 | UserId y SchoolId vinculan identidad y escuela. Verificar estado, unicidad y revisión CampusAccountReviews antes de resolver alcance. |
| ProgramsOfStudy 459, Programs 1016, Academies 5, Cycles 1154, Classrooms 43 | Programs.school_id y programsofstudy_id, Cycles.program_id y Classrooms.cycle_Id. Verificar coherencia entre grado, programa y periodo. |
| AssignStudentsToClassroom 1204, AssignSubjectToTeachers 30, AssignClassroomSchedules 16 | Alumno tiene student_id, classroom_id, cycle_id, program_id y estado, sin course_id. Asignación docente aporta course_id y user_teacher_id. Horario enlaza salón y asignación. La coincidencia grupal es candidata, falta regla institucional para bajas, recursamientos y excepciones. |
| CourseSubjects 98, CourseContents 72, ContentResources 821 | Materia con program_id, academy_id, grade, objetivos y fechas. Contenido por course_id, stage, topic_type, description, competencias e indexes FLOAT. Recursos por content_id e indexes DOUBLE. Usar ID estable y orden entero por padre para nuevas versiones. |
| Activities 700, TasksActivities 1076 | Eventos con fechas y participantes. Tareas por user_id, study_plan_id, plan_record_id, activity_id, score y due_date, estados Pendiente/Completada. Solo FK a usuario en tareas. Faltan versión de evidencia, ciclo y revisión. |
| LearningProgress 973 | Usuario, plan, unit textual, score, fecha y minutos. No identifica requisito, borrador o posición por inscripción. |
| Exams 915, Questions 1165 | Examen por curso, parcial, tipo y fechas. Pregunta por examen con correct_answer y cuatro opciones. FK en cascada curso → examen → pregunta. Congelar versiones y proteger historial antes de bajas. |
| StudentAnswers 576 | student_id, user_id, question_id, exam_id, course_id, texto, acierto y puntos. Sin ID de intento. Conservar grafía stastus_answers y comprobar fecha cero de verification_date frente al sql_mode. |
| Ratings 472 | user_student_id, user_teacher_id, cycle_id, course_id, parcial y totales. Faltan trazabilidad de fórmula, rúbrica y rectificación. |
| UserAIInteractions 1106 | user_id, question, answer, interaction_date, ai_model_used y feedback nullable Positivo/Negativo/Neutral. Diferenciar omisión, evidencia formativa y costo por operación. |
| S3Folders 502, FileS3 260, Files 241 | Propietario user_id_, Prefix/ParentPrefix/Nombre y Ruta/Encriptado/Metadatos en los dos primeros. Files tiene user_id, unique_name y file_path. No asumir equivalencia con catálogo activo de Drive. |

Comparación estática con adbbmis1_edu.sql del proyecto, sin importar registros. Ambos contienen las mismas 71 tablas EDU. Al comparar secuencias de nombre y tipo base, solo el repositorio incluye Programs.program_status ENUM y ContentResources.indexes DOUBLE. Revisar database/campus-program-status.sql y campus-course-content.sql:43. Este cotejo no compara defaults, índices, datos ni permisos. campus-auth.sql y campus-review.sql son complementos de Campus.

database/campus-local-grants.sql propone SELECT de las dos asignaciones, lectura y altas de usuarios y vínculos, operaciones por columna en catálogos, SELECT e INSERT limitado de contenidos y recursos y UPDATE de orden en recursos. scripts/habilitar-importacion-antologias.sql agrega UPDATE(description) de CourseContents. No se observan allí permisos del tutor para las ocho tablas de actividad, avance, evaluación e IA. No inferir privilegios efectivos de estos archivos.

## 4. Piloto y Drive

No hay PDF versionado en Campus. El DOCX de ejemplo tampoco acredita el PDF. La ruta lógica propuesta es Data7/Documentos/Teologia/Cuatrimestre I/Antologias/Metodos de Estudio Biblico.pdf. La raíz del chat no prueba propiedad de esa carpeta. Accesibilidad de carpeta y PDF, nombre exacto, ID de materia, cuenta, bucket, clave física, versión, SHA-256, 115 páginas y tamaño declarado siguen sin validar.

En la revisión de s3 citada, drive/src/Storage/FolderRepository.php:18–29,107–115 filtra por propietario y distingue nombres visibles de prefijos físicos. StorageObjectNameCodec.php:27–59 crea y recupera nombres. drive/src/Upload/SingleUploadService.php:47–96 resuelve clave, calcula SHA-256, verifica bloqueo y registra catálogo. No se confirmó una interfaz Campus autorizada. No construir claves concatenando títulos, ejecutar sincronización ni tratar un ETag como hash SHA-256.

## 5. Matriz de riesgos y decisiones

| Prioridad y dependencia | Riesgo | Responsable y evidencia requerida |
|---|---|---|
| Crítica F1/F4 | Objeto incorrecto o de otra cuenta | Custodio Drive confirma propietario, raíz, permisos heredados, registro único, versión, hash y adaptador. Ante cero o varios resultados detener asociación. |
| Crítica F1–F9 | Esquema distinto o escritura excesiva | DBA compara columnas, claves, motor, modo SQL y privilegios, valida respaldo recuperable y usuario de aplicación sin DDL. |
| Crítica F2–F7 | Exposición entre alumnos o ciclos | Control escolar aprueba fuente de matrícula efectiva y excepciones. Si falta evidencia, denegar. |
| Alta antes de inferencia | Respuesta infiel y gasto sin atribución | Operaciones acredita SDK, IAM, modelo, región, límites, precios y presupuesto. Docente revisa extracción, citas, sesgos y rúbricas. |
| Alta F2/F5/F6 | Nota o desbloqueo incorrecto | Dirección aprueba calendario, zona, criterios, ponderaciones, umbral, reentrega, reapertura, mejor o último intento y apelación. |
| Alta F3–F9 | Exposición de diálogo, perfil o archivos | Institución define finalidad, aviso, retención, cifrado, acceso, corrección y revisión humana. Separar caché anónima de historial privado. |
| Media F8/F10 | Barreras de uso y distribución | Aprobar insignias, movimiento reducido, alternativas accesibles, PWA/APK, firma, actualización y canales. |

## 6. Contratos propuestos, sin implementación

- **Acceso**. Resolver desde sesión alumno, escuela, programa, ciclo, salón y materia. Verificar cuenta, pertenencia, asignación y vigencia en cada lectura y entrega. Devolver inscripción estable y acciones permitidas o denegar. Docente limitado a sus grupos y administración a ámbito autorizado. CSRF en mutaciones, PDO preparado y escape al renderizar.
- **Fuente**. Resolver por propietario, carpeta autorizada, materia y periodo. Devolver ausente, ambigua o única con ID de catálogo, versión, hash y páginas. Identidad de importación por materia, documento y versión verificada. Fragmentos por página y ordinal. Validar vista previa antes de publicar, sin sustituir texto fuente.
- **Tutor**. Recibir inscripción, tema, versión y turno idempotente. Recuperar solo fragmentos permitidos. Tratar PDF y alumno como datos. Validar JSON de §20, páginas, evidencia, incertidumbre y acciones permitidas. Descartar salidas inválidas sin modificar notas. Registrar operación e intento, request ID, modelo, región, consumo informado o desconocido, tarifa histórica DECIMAL, caché y costo compartido separado. Sin secretos ni diálogo en logs técnicos.
- **Entrega y progreso**. Clave única por inscripción, actividad, intento y petición. Reservar versión, verificar MIME, tamaño, hash y propietario, confirmar catálogo y BD antes de emitir recibo. Recuperar pendientes sin repetir objetos. MySQL conserva posición y estados con control de versión. S3 recibe proyecciones regenerables. PHP valida fechas y prerrequisitos, exige diagnóstico terminado o nota válida según regla aprobada. Feedback y premios no cambian notas.
- **Evaluación**. Congelar preguntas, respuestas esperadas, rúbrica y ponderaciones por intento. Calcular objetivas en servidor sin publicar claves. Registrar propuesta IA y resolución docente separadas. Toda corrección conserva autor, fecha, motivo y versión previa.

Permisos futuros sujetos a aprobación. Separar lector de metadatos, migrador temporal y aplicación con SELECT acotado e INSERT/UPDATE solo en entidades necesarias. Drive controla resolución y entregas. Limitar ListBucket al prefijo si se necesita, GetObject o GetObjectVersion al original autorizado, descifrado solo si aplica. Sin PutObject en originales. F4 requeriría escritura mediada solo en expedientes autorizados. Bedrock InvokeModel limitado al recurso aprobado. Verificar políticas de recurso, rol, restricciones y cifrado antes de operar.

Migraciones futuras numeradas con checksum y precondiciones de versión. Ensayar restauración aislada, revisar huérfanos, duplicados y tipos de FK. Ampliar primero fuentes y versiones, después inscripciones y dependencias, luego intentos, evidencias y auditoría según fase. Añadir índices por ámbito y unicidad de peticiones. Probar dos ejecuciones, backfill por lotes y conciliación antes de activar lectores. Separar DDL de transacciones de datos. Ante fallo, detener escritores nuevos, volver al lector compatible y versión publicada anterior, conservar historial y reconciliar objetos pendientes. Restauración solo con aprobación y respaldo probado. Para este PR basta cerrar sin fusionar o revertir el cambio documental mediante revisión.

## 7. Verificación pendiente de solo lectura

Ejecutar únicamente en el entorno autorizado con identidad de lectura. Registrar resultados resumidos sin credenciales, propietarios, rutas privadas de alumnos ni contenido de configuración. Estos comandos no se ejecutaron en producción.

```bash
git -C /var/www/campusvidaplena rev-parse HEAD
stat -c '%n %a %U %G' /etc/campusvidaplena/{dbcvp,aws-bedrock}.php /opt/campusvidaplena-bedrock/vendor/autoload.php
php -v
php -m | grep -Ei 'pdo_mysql|openssl|mbstring'
composer --no-plugins --no-scripts --working-dir=/opt/campusvidaplena-bedrock show aws/aws-sdk-php | grep '^versions'
```

Operaciones debe verificar lectura por campusphp, flags, auth_mode, modelo y regiones mediante revisión privada. Comparar configuración efectiva de FPM con CLI, límites del proxy y políticas IAM vigentes. No copiar archivos ni activar servicios. Para el DBA, usar sesión existente de la identidad efectiva y contrastar con inventario privilegiado. Revisar SHOW GRANTS solo localmente, sin exportar su salida.

```sql
SELECT DATABASE(), VERSION(), @@sql_mode;
SHOW GRANTS;
START TRANSACTION READ ONLY;
SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES
 WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME;
SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_KEY
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()
 ORDER BY TABLE_NAME,ORDINAL_POSITION;
SELECT TABLE_NAME,CONSTRAINT_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME
 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE()
 ORDER BY TABLE_NAME,CONSTRAINT_NAME,ORDINAL_POSITION;
ROLLBACK;
```

Tras confirmar esquema y permisos, verificar cobertura agregada sin identificar personas. Cero ausencias de asignación docente tampoco acredita inscripción individual.

```sql
SELECT COUNT(*) AS grupos_activos,
 SUM(CASE WHEN NOT EXISTS (
   SELECT 1 FROM AssignSubjectToTeachers t
   JOIN CourseSubjects m ON m.id=t.course_id AND m.program_id=t.program_id
   WHERE t.classroom_id=a.classroom_id AND t.cycle_id=a.cycle_id
     AND t.program_id=a.program_id
 ) THEN 1 ELSE 0 END) AS sin_materia_docente
FROM AssignStudentsToClassroom a WHERE a.estado='Activo';
```

En el catálogo Drive real, tras confirmar sus columnas, usar parámetros PDO de propietario y padre autorizados y repetir por segmento con el nombre visible exacto. Resolver el archivo por la interfaz de catálogo con comprobación de ACL. Ante ambigüedad, detenerse.

```sql
SELECT COUNT(*) AS coincidencias FROM S3Folders
 WHERE user_id_=? AND ParentPrefix=? AND BINARY Nombre=BINARY ? AND Found=1;
```

Solo si se autoriza la solicitud S3 y su posible costo, verificar metadatos de la clave devuelta por Drive dentro del entorno privado. Si hay versión fijada, incluir --version-id. Un fallo de permisos deja el estado indeterminado.

```bash
aws s3api head-object --bucket "$BUCKET" --key "$KEY" --region "$S3_REGION" \
  --query '[ContentLength,ContentType,VersionId,ServerSideEncryption]'
```

La inspección de metadatos no acredita fidelidad. Con una copia ya autorizada dentro del entorno académico, usar `sha256sum "$PDF"` y `pdfinfo "$PDF" | grep '^Pages:'` en entorno aislado. Contrastar con catálogo y versión, sin importar contenido. Para Nova, comprobar documentación vigente, disponibilidad regional, cuotas, tarifas y permiso efectivo antes de cualquier piloto facturable.

## 8. Pruebas y aceptación

Ejecutadas en clon Linux de la base. GitHub para PR abiertos y ejecuciones push. Git para ramas remotas, historial, árbol y PDF. Node v24.24.0 validó sintaxis de cinco JS y build.mjs. Bash validó sintaxis del actualizador. Python 3 comparó los 71 CREATE TABLE por nombre, columna y tipo base. Reproducción desde la raíz con ruta local al SQL de referencia en EDU_DUMP.

```bash
git log -5 --oneline 3ea6bef
git ls-remote --heads origin
git ls-files '*.pdf' '.github/workflows/*'
for f in public/assets/*.js scripts/build.mjs; do node --check "$f" || exit 1; done
bash -n deploy/campus-update
python3 - "$EDU_DUMP" <<'PY'
import pathlib, re, sys
def schema(path):
    sql = pathlib.Path(path).read_text()
    tables = re.findall(r'CREATE TABLE (?:IF NOT EXISTS )?`(\w+)`\s*\((.*?)\n\)', sql, re.S)
    return {name: re.findall(r'^\s*`(\w+)`\s+(\w+)', body, re.M) for name, body in tables}
a, b = map(schema, ['database/campus-edu-schema.sql', sys.argv[1]])
assert a.keys() == b.keys() and len(a) == 71
for name in sorted(a):
    if a[name] != b[name]:
        print(name, set(a[name])-set(b[name]), set(b[name])-set(a[name]))
PY
```

Sin PHP local no se ejecutaron lint PHP ni php scripts/test-chat.php. Sin motor ni sesión autorizada no se probó SQL. No se ejecutaron scripts de diagnóstico AWS, pruebas funcionales o de carga. Para §24 queda el siguiente plan de integración, sin resultados adjudicados.

| Escenario futuro | Criterio comprobable |
|---|---|
| F1–2, dos alumnos y ciclos distintos | Solo materias inscritas. Alerta de PDF ausente o ambiguo. Dos importaciones mantienen conteos, páginas, citas, actividades y preguntas. |
| F3, diálogo y fallo del proveedor | Explicación alternativa, evidencia real, sin resolver tareas. JSON inválido o instrucción incrustada no altera permisos. Comparación docente y medición de latencia. |
| F4–6, plazo, concurrencia y fallo parcial | Texto o archivo con versiones y recibo solo al persistir. Intentos independientes hasta cierre, objetivas sin IA. API bloqueada hasta cumplir requisito. Reanudación exacta en otro dispositivo y denegación cruzada. |
| F7–9, dos materias | Perfil corregible y mínimo, comparación antes/después reproducible. Premio único, movimiento reducible y nota inalterada. Conciliar por petición errores, caché y costos compartidos sin duplicación. |
| F10, regresión | Probar chat público con dobles, login, CSRF, CRUD, PHP/JS/SQL, errores, accesibilidad móvil, carga y recuperación. Separar resultados simulados y reales. |

La evidencia permite revisar la auditoría documental. Cierre sujeto a revisión y fusión explícita. No se certifica integración real ni se autoriza la siguiente fase.

## 9. Segunda revisión del 12 de diciembre de 2026

Alcance autorizado de cierre documental del PR #43. Se mantiene la base 3ea6bef. Sin cambios de aplicación, infraestructura o fase adicional. Los siguientes resultados sustituyen el pendiente de sintaxis PHP y prueba local del chat del §8.

- PHP CLI WebAssembly 8.5.13 mediante @php-wasm/cli en Linux con Node. Se ejecutó el equivalente de `git ls-files '*.php' | xargs -P 3 -n1 php -l` usando como ejecutable `node "$P"`, con P apuntando a php-wasm.js. Resultado 24 de 24 archivos válidos. `node "$P" scripts/test-chat.php` terminó con código 0 y 22 comprobaciones correctas, incluyendo escritura condicional simulada, separación de raíz y límites. No acredita PHP-FPM, PDO, login, CRUD ni servicios reales.
- En una copia temporal de scripts y public creada con git archive, `node scripts/build.mjs` seguido de cmp contra public/index.html versionado produjo una portada idéntica byte por byte.
- Consulta autorizada de metadatos en Google Drive. En una misma carpeta visible llamada antologias hay dos candidatos de Métodos de Estudio Bíblico, uno rotulado Antología de 4 326 715 bytes y otro de 380 490 bytes. Sin descarga ni lectura del contenido. Son referencias de otro servicio. No se demostró equivalencia con el piloto declarado ni con su versión, carpeta de cuatrimestre o clave física en ArcadeCloud/S3. No seleccionar automáticamente.
- El PR estaba abierto, sin revisiones registradas y con fusión habilitada en la consulta previa. Sin cambios de base ni workflows propios. El propietario autorizó expresamente fusionar solo el PR #43. Los riesgos críticos del §5 continúan abiertos para cualquier integración real.
