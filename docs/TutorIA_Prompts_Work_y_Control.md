# Tutor IA por Competencias — Prompts de implementación para ChatGPT Work

**Versión:** 1.0 · diciembre de 2026  
**Estado:** Fase 0 documental completada y fusionada. Fase 1 fusionada, con integración real pendiente. Fase 2 fusionada sin despliegue.<br>
**Repositorio:** `jimmybackend/campusvidaplena` · `main`  
**Fuente normativa:** [Especificación maestra](CampusVidaPlena_TutorIA_Especificacion_Maestra.md), secciones 1–26.  
**Piloto:** Métodos de Estudio Bíblico, versión determinada por el catálogo y la huella del original autorizado.

## 1. Cómo utilizar este documento en Work

Abrir ChatGPT Work, seleccionar el proyecto Campusvidaplena cuando esté disponible y habilitar las conexiones autorizadas necesarias. Enviar:

> Trabaja en jimmybackend/campusvidaplena. Lee en main docs/TutorIA_Prompts_Work_y_Control.md y docs/CampusVidaPlena_TutorIA_Especificacion_Maestra.md. Ejecuta únicamente el prompt de la fase 0 conforme al protocolo común. Actualiza el registro de control con evidencias reales. No despliegues ni modifiques infraestructura.

Para las demás fases sustituir 0 por el número solicitado. Para consultar sin modificar: «Lee el registro de control del Tutor IA en main y dime qué fase sigue y qué bloqueos existen». Para retomar: «Continúa la fase N desde su último commit/PR y sus pendientes; no repitas trabajo verificado». La orden de ejecutar una fase no autoriza automáticamente gastos, cambios en producción, fusiones ni fases posteriores. Work debe utilizar herramientas efectivamente disponibles; no asumir acceso a EC2, S3 o MySQL.

## 2. Protocolo común obligatorio (parte de todos los prompts)

Actúa como colaborador técnico especializado en PHP/PDO, MySQL/MariaDB, Linux, Nginx, AWS S3, Bedrock, seguridad, arquitectura LMS, evaluación por competencias y pruebas. Ejecuta trabajo real, no te limites a escribir una propuesta cuando la fase autorice implementar. Respeta los requisitos de la especificación maestra, preserva funcionalidades existentes y reporta discrepancias en lugar de inventar datos.

1. Lee ambos documentos desde HEAD de main, README, documentación deploy y código pertinente. Inspecciona commits, PR abiertos, ramas, workflows y resultados de CI; comprueba dependencias y estado del registro. No repitas una fase completada. Si una dependencia no está satisfecha, documenta el bloqueo; realiza únicamente tareas independientes seguras.
2. Identifica esquema, relaciones, rutas, permisos y configuración reales. Distingue datos de referencia, entorno de pruebas y producción. Si necesitas comprobar producción, usa exclusivamente accesos autorizados de lectura; si no están disponibles, entrega instrucciones de verificación y marca el requisito pendiente. No inventes confirmaciones ni expongas secretos.
3. Antes de cambios, registra alcance y criterios; trabaja en rama dedicada propuesta `feat/tutor-ia-fNN-<tema>` (o rama de documentación para auditoría); reutiliza una rama/PR existente si corresponde. Evita commits sobre main durante implementación. No sobrescribas trabajo ajeno. Revisa efectos de Actions/despliegues antes de escribir o fusionar. Si el workflow implica una acción de producción no autorizada, detente antes de activarlo.
4. Código modular y compatible con PHP existente, PDO preparado, validación servidor, CSRF, XSS, autorización por alumno/materia/rol, mínimo privilegio, errores controlados, idempotencia, concurrencia, accesibilidad y pruebas. Migraciones aditivas versionadas con estrategia de respaldo/reversión; nunca ejecutes DDL ni cambios de datos en producción sin aprobación explícita. No borres tablas ni evidencias históricas.
5. Mantén secretos fuera del repo, navegador, APK y logs. Conserva chat público, login y CRUD. Reutiliza SDK/config AWS existentes; no cambies IAM, bucket, EC2, S3 real, modelo ni presupuesto, ni invoques servicios facturables para pruebas sin autorización. Usa fixtures sintéticos y mocks; datos académicos reales solo mediante permisos y finalidad autorizados.
6. Ejecuta pruebas reproducibles de la fase y regresión aplicable. Registra comandos, entorno, resultados, fallos y pruebas no ejecutadas. Nunca declares que una prueba pasó si no se ejecutó. Distingue implementación local, commit, PR, merge, despliegue y validación real.
7. Abre PR con alcance, riesgos, migraciones, pruebas y rollback si herramientas/permisos lo permiten. Solicita autorización explícita para fusionar, salvo que la orden de la fase la incluya expresamente y no active producción sin autorización. No fusionar si faltan revisiones obligatorias, pruebas críticas o aprobación. No desplegar automáticamente.
8. Actualiza el registro de control de este documento mediante cambio revisable en la rama/PR; en cada cierre autorizado, actualizar main con evidencias reales (commit/PR, fecha, pruebas, pendientes y siguiente fase). No marcar completado en main antes de confirmar la fusión y criterios. Si falta acceso de escritura, devuelve la actualización exacta y reporta el bloqueo. No iniciar otra fase sin orden.

**Formato de entrega Work:** fase y estado; alcance; archivos; migraciones; pruebas ejecutadas/no ejecutadas; hallazgos y bloqueos; commit/PR/merge; producción (sin cambios o evidencia); decisiones pendientes; siguiente fase recomendada. No inventes enlaces, SHA ni resultados.

## 3. Prompts de fases

Cada bloque siguiente se interpreta junto con el protocolo común. Ejecutar una fase a la vez. Seguridad, costos y trazabilidad son transversales. Las dependencias son puertas de integración; se puede preparar código aislado con mocks mientras se resuelve un bloqueo, sin declarar aceptación real.

### Fase 0 — Auditoría y diseño ejecutable

**Prompt Work:** Audita main y el entorno autorizado de solo lectura conforme a §§3,18,19,21,23–25. Localiza autenticación, roles, matrícula efectiva por materia/ciclo, catálogo académico, chat público, SDK AWS, configuración privada (solo existencia y metadatos no secretos), Nova Lite, permisos SQL, S3/Drive y despliegues. Inspecciona las tablas citadas, incluyendo Activities, TasksActivities, LearningProgress, Exams, Questions, StudentAnswers, Ratings y UserAIInteractions. Confirma si el PDF piloto y la carpeta de antologías del cuatrimestre son accesibles; distingue ruta lógica y objeto físico. No descargues datos privados fuera del entorno autorizado ni hagas escrituras. Genera un informe de inventario y matriz de brechas, riesgos, decisiones, dependencias, pruebas y permisos. Incluye comandos de diagnóstico no destructivos para aquello que no puedas comprobar. Define contratos técnicos iniciales y estrategia de migraciones/rollback, sin aplicar cambios.

**Entregable:** informe en docs, registro actualizado, mapa de archivos/tablas y decisiones pendientes.  
**Aceptación:** referencias verificables y diferencias explícitas entre repo y producción; plan de validación y permisos; ninguna operación cloud de escritura.  
**Dependencias:** ninguna. La implementación integrada de fases siguientes requiere resolver hallazgos críticos pertinentes.

### Fase 1 — Antologías S3 e importación versionada

**Prompt Work:** Deriva el programa a partir de uno o varios PDF externos por materia sin codificar temarios. Valida colección, versión, integridad, orden y marcas de IA con trazabilidad a página y línea. Implementa asociación de materia-antología y extracción conforme a §§4,9,11,16–20. Usa catálogo autorizado de Drive y prefijo real confirmado; detecta coincidencias ambiguas o faltantes. Vincula IDs estables y versión/hash; extrae texto por página, títulos, temas, actividades, preguntas, rúbricas y referencias sin reemplazar originales por resumen. OCR solo cuando sea imprescindible. Diseña importación por lotes idempotente, vista previa, validación, revisión y rollback sin destruir historial. Trata PDF como datos no confiables. Reutiliza CourseContents y ContentResources donde sean compatibles. Implementa desde esta fase el servicio común de llamadas Bedrock y registro de uso/tarifas (núcleo FinOps) si hay inferencia; ningún llamado queda sin atribución o estado de error. Prueba con fixture; solo usa el PDF real y Bedrock real con accesos y autorización correspondientes. Registra discrepancias de elementos obligatorios sin inventarlos.

**Aceptación:** doble importación no duplica; faltante/ambiguo se reporta; trazabilidad por página/versión; fidelidad y validación estructural; original conservado; métricas de consumo; ningún objeto real alterado sin autorización. Piloto real pendiente hasta verificarlo.  
**Dependencias:** 0 y acceso/catálogo confirmado para integración real.

### Fase 2 — Modelo académico, matrícula, calendario y prerrequisitos

**Prompt Work:** Implementa dominio académico conforme a §§5,8,10,12,19. Verifica inscripción efectiva por materia y ciclo, no solo rol. Modela introducciones, hasta cuatro subcompetencias según antología, preliminar diagnóstica, actividades 1–4 variables, integradora, producto final por subcompetencia, autoevaluación y evidencia global del módulo. Registra discrepancias y exige aprobación de propuestas de actividades faltantes. Modela estados, dependencias exactas, fechas autorizadas, zona horaria institucional, ponderaciones versionadas, rúbricas y configuración de nota mínima; no fijes valores ilustrativos como oficiales. API y UI básica para materias inscritas, estado y calendario. Implementa el núcleo de autorización y bloqueo servidor desde ahora; fase 6 lo integra exhaustivamente. Usa migraciones aditivas y fixtures.

**Aceptación:** casos con 2, 3 y 4 actividades, múltiples ciclos, usuario no inscrito, fechas límite y prerrequisitos; no se crean actividades ficticias; configuraciones sin aprobación no emiten notas oficiales.  
**Dependencias:** 0–1 (contrato de antología).

### Fase 3 — Tutor autenticado y evaluación conversacional

**Prompt Work:** Enseña un tema o actividad a la vez siguiendo la secuencia validada de los PDF. Implementa tutor académico separado del chat público conforme a §§6–8,16–18,20–22. Usa Nova Lite mediante servicio común y contexto mínimo (tema, fragmentos autorizados, objetivos, avance y resumen pertinente); primero busca explicaciones validadas. Diseña prompts de producción versionados para enseñar, escuchar ideas, orientar sin resolver tareas, preguntar si comprendió o desea otra explicación, cambiar estrategia y animar con respeto. Devuelve texto visible, referencias de página, observaciones formativas con evidencia/incertidumbre y siguiente acción sugerida en JSON estricto; backend valida todo. Guarda interacciones, valoraciones positivas/negativas/omitidas y consumo; evita perfilar rasgos sensibles o convertir diálogo en nota oficial. Maneja inyección de instrucciones, respuestas inválidas, timeout, reintentos y aislamiento. Integra UI de tutor y navegación autorizada.

**Aceptación:** sesión autenticada, referencias reales verificables, diálogo de refuerzo, estrategia alternativa, no inventar citas, feedback no penaliza, costos por inferencia, fallo seguro y regresión del chat público.  
**Dependencias:** 1–2, núcleo de costos, permisos/modelo verificados para pruebas reales.

### Fase 4 — Entregas y expedientes S3

**Prompt Work:** Implementa conforme a §§8–9,21. Permite borrador y entrega escrita o adjunta, muestra fecha límite y confirmación real. Crea automáticamente prefijos lógicos de carrera/cuatrimestre/periodo/alumno/materia/subcompetencia/actividad mediante catálogo autorizado de Drive, no escribiendo arbitrariamente en S3. Verifica SingleUploadService, S3Folders, StorageObjectNameCodec, sincronización y permisos efectivos antes de integrar; si no hay interfaz autorizada, documenta el contrato y usa adaptador de prueba. Conserva archivos originales y versiones, hash, MIME real, tamaño, fecha, propietario, relación con actividad/entrega, evidencia final. Controla autorizaciones, URLs temporales, cifrado, validación y recuperación de operaciones parciales mediante reintentos idempotentes. No falsees extensiones ni confirmes entrega incompleta.

**Aceptación:** carpeta inexistente, reentrega, archivo inválido, usuario ajeno, fallo S3/DB, recuperación sin duplicados y confirmación comprobable; no escritura real sin aprobación.  
**Dependencias:** 1–2 y contrato Drive de fase 0.

### Fase 5 — Banco de preguntas, intentos, rúbricas y notas

**Prompt Work:** Implementa §§7,10–12,19. Reutiliza preguntas originales y variantes validadas por tema/competencia/versión; genera faltantes con Nova Lite y fragmentos, procedencia, páginas, dificultad, nivel cognitivo, respuesta, distractores y rúbrica. Deduplica y congela versión por intento. Soporta selección única/múltiple, V/F, relación, ordenamiento, completar, definición, respuesta abierta, ensayo, interpretación y casos/adjuntos según corresponda. Califica objetivas en PHP sin tokens; abiertas con rúbrica y propuesta IA, revisión docente en casos de alto impacto. Registra intentos independientes hasta fecha límite, sin exponer claves al cliente, finalización voluntaria y reapertura conforme a política. Configura mejor/último intento, umbral, ponderaciones y reentregas solo con aprobación. Calcula nota reproducible y permite corrección auditada y apelación.

**Aceptación:** tipos mixtos, intento repetido, concurrencia, vencimiento, versiones congeladas, cálculo reproducible, rechazo de manipulación, IA sin autoridad sobre nota oficial, supervisión y costo registrado.  
**Dependencias:** 1–4; políticas académicas aprobadas para consolidación oficial.

### Fase 6 — Progreso persistente y desbloqueo integral

**Prompt Work:** Integra fases 2–5 conforme a §§5,8,10,12,24. Implementa recuperación exacta de posición, borradores, estados, entregas, notas e intentos por alumno/materia/ciclo. Toda ruta API y UI valida prerrequisitos servidor; solo una calificación válida y requisitos aprobados desbloquean siguiente actividad evaluable; preliminar diagnóstica exige finalización. Permite repaso de temas previos, refuerzo y reentrega autorizados. Define la transición de autoevaluación finalizada voluntariamente versus cierre oficial y reapertura sin inconsistencias. Calcula avance desde requisitos reales. Prueba cambio de dispositivo, doble solicitud, notas corregidas, vencimientos y accesos manipulados.

**Aceptación:** flujo de punta a punta desde introducción hasta evidencia del módulo y cierre; reanudación idéntica entre sesiones; no se salta ninguna actividad por API; feedback negativo/omitido no penaliza; estado consistente tras fallos.  
**Dependencias:** 2–5.

### Fase 7 — Memoria longitudinal, antes/después y caché pedagógica

**Prompt Work:** Implementa §§7,13–16,20–21. MySQL es fuente de verdad; crea proyecciones JSON versionadas en S3 mediante flujo autorizado, perfil a nivel carrera y expedientes por materia. Consolida fortalezas, conceptos, dificultades, métodos efectivos y observaciones con evidencia/confianza/fecha; no inferir personalidad fija ni datos sensibles. Resuelve concurrencia, recuperación y corrección; acceso mínimo entre materias y por alumno. Diagnóstico inicial y evaluación final con criterios comparables, informes por materia/ciclo/carrera y faltantes explícitos. Implementa caché compartida de explicaciones sin datos personales, versión de fuente/prompt/modelo, revisión académica, feedback e invalidación; popularidad no equivale a exactitud. Optimiza contexto sin reenviar PDF completo.

**Aceptación:** dos materias comparten solo perfil permitido; cambios simultáneos no se pierden; snapshot se regenera; informe antes/después reproducible; caché validada evita llamada y no filtra datos privados.  
**Dependencias:** 3–6 y políticas de privacidad/retención para uso real.

### Fase 8 — Reconocimientos, gamificación y accesibilidad

**Prompt Work:** Implementa §15 y §21. Catálogo de estrellas, abeja, hormiga, elefante, búho, águila, león, paloma, libro y trofeo, estética universitaria dorada, medallas y laureles. Reconoce esfuerzo, mejora, retención y competencia con evidencia; eventos idempotentes de backend y celebraciones jerárquicas (destello, sello, medalla, confeti, materia/ciclo/carrera). XP y niveles opcionales configurables, independientes de notas. Canvas/CSS/SVG/JS local, sin llamadas IA para animaciones, controles de sonido y movimiento reducido, sin destellos rápidos ni bloqueo de navegación. No rachas punitivas, comparaciones humillantes ni recompensas aleatorias. Conserva historial en perfil.

**Aceptación:** un premio por evento, sin duplicados por reintento, mejora real reconocida, ningún cambio de calificación, accesibilidad y rendimiento móvil.  
**Dependencias:** 6–7.

### Fase 9 — Panel docente, administración y FinOps

**Prompt Work:** Integra §§12,17,19,21. Crea panel de supervisión de materias/alumnos autorizados, fuentes, preguntas, rúbricas, entregas, notas propuestas/oficiales, correcciones, observaciones y excepciones. Completa FinOps iniciado en fase 1: uso por alumno/materia/tema/ciclo/modelo/región/operación, tokens reales, tarifa histórica, USD/MXN con DECIMAL, request ID, errores/reintentos, caché y costo compartido sin doble conteo. Verifica tarifas vigentes y distingue estimación atribuida de factura AWS; conciliación y exportación con datos autorizados. Alertas y presupuestos configurables sin bloquear arbitrariamente estudio obligatorio. No inventar precios, umbrales ni costos reales. Prueba permisos de docente/admin y no exponer finanzas a alumnos.

**Aceptación:** sumas reproducibles con fixtures y tarifas versionadas, caché sin inferencia, costos compartidos separados, corrección auditada, reportes y control de acceso.  
**Dependencias:** 1–8; conciliación real condicionada a permisos de facturación y datos disponibles.

### Fase 10 — Web, aplicación instalable y validación integral

**Prompt Work:** Implementa §§2,21,24–25. Consolida experiencia web responsiva para alumno/docente/admin. Presenta decisión PWA instalable, APK Android firmada o ambas con implicaciones y requiere aprobación de modalidad antes de construir/distribuir; no publicar en Google Play ni desplegar sin autorización. Reutiliza backend, autenticación y API; no secretos en cliente, no cachear expedientes privados de forma insegura, invalidar sesión y cachés al salir. Implementa modalidad aprobada, actualizaciones y pruebas en móvil/tableta/escritorio. Ejecuta suite integral del piloto (PDF de versión confirmada si autorizado), fidelidad, evaluación comparada con docente, seguridad, carga, latencia y costos reales autorizados. Documenta instalación, operación, respaldo, rollback, checklist de lanzamiento y pendientes. Mantén chat público/login/CRUD.

**Aceptación:** todos los criterios §24 trazados a pruebas y evidencias, continuidad multidispositivo, modalidad aprobada, sin regresiones críticas; informe de preparación y autorización separada para producción.  
**Dependencias:** 0–9; decisiones institucionales y autorización de modalidad.

## 4. Registro de control persistente

Actualizar esta tabla sin borrar historial. Estados permitidos: PENDIENTE, EN CURSO, BLOQUEADA, EN PR, FUSIONADA, COMPLETADA (criterios verificados). FUSIONADA no equivale a desplegada. Una fase puede tener implementación fusionada y validación real pendiente; anotarlo expresamente, sin marcar COMPLETADA. Si se requieren decisiones, mantener el bloqueo visible. La auditoría puede completarse con hallazgos documentados, pero no autoriza fases dependientes con riesgos críticos sin resolver.

| Fase | Nombre | Estado | Fecha / commit / PR / pruebas | Pendiente |
|---|---|---|---|---|
| 0 | Auditoría | COMPLETADA | 2026-12-12 · [ad9f90d](https://github.com/jimmybackend/campusvidaplena/commit/ad9f90dde8b3dd586a60e7fb041cb7b21dd41dab) · [PR #43](https://github.com/jimmybackend/campusvidaplena/pull/43) · [fusión c709c28](https://github.com/jimmybackend/campusvidaplena/commit/c709c2883df920069dfe9e1ad27d179c6e9388b1) · PHP, JS, Bash, DDL estático | Validaciones operativas abiertas en informe §§5–9 |
| 1 | Antologías + núcleo FinOps | FUSIONADA | 2026-12-12 · [d2418a0](https://github.com/jimmybackend/campusvidaplena/commit/d2418a04251b73b1c7fcf3b8703ab9ff75c32679) · [PR #44](https://github.com/jimmybackend/campusvidaplena/pull/44) · [d875364](https://github.com/jimmybackend/campusvidaplena/commit/d875364b8c8e4f03cc4d88e35a7e7ca93f11c028) · [9d9f5e7](https://github.com/jimmybackend/campusvidaplena/commit/9d9f5e7df014c6c74e198391895401c58118e1de) · [1369bc4](https://github.com/jimmybackend/campusvidaplena/commit/1369bc4d576ce7476a5fcf236cd3c456f15dcf15) · [e05f1e5](https://github.com/jimmybackend/campusvidaplena/commit/e05f1e54b355f4029aa7de5c42859e42f652bf14) · [fusión e314946](https://github.com/jimmybackend/campusvidaplena/commit/e314946db6f85767f56b2c6b3a7703bfca351fbe) · 66 + 22, OCR y SQL | Catálogo, piloto, PDO–MariaDB, IAM y revisión |
| 2 | Modelo académico | FUSIONADA | 2026-12-12 · [37258c3](https://github.com/jimmybackend/campusvidaplena/commit/37258c3d8568f28d857394e5fe6bd6767383e90e) · [PR #45](https://github.com/jimmybackend/campusvidaplena/pull/45) · [fusión 9898556](https://github.com/jimmybackend/campusvidaplena/commit/9898556280803b36f60612e3c953fb79469a148c) · 41 comprobaciones F2 | Validación real y decisiones académicas |
| 3 | Tutor IA | PENDIENTE | — | F1–2 |
| 4 | Entregas S3 | PENDIENTE | — | F1–2 |
| 5 | Evaluación | PENDIENTE | — | F1–4 |
| 6 | Progreso y desbloqueo | PENDIENTE | — | F2–5 |
| 7 | Memoria y caché | PENDIENTE | — | F3–6 |
| 8 | Reconocimientos | PENDIENTE | — | F6–7 |
| 9 | Supervisión y FinOps | PENDIENTE | — | F1–8 |
| 10 | Web/app y validación | PENDIENTE | — | F0–9 |

**Siguiente paso** — Siguiente fase prevista: F3, tutor autenticado. Mantener separados los ensayos aislados y el piloto. Para integración real confirmar el catálogo, la matrícula por materia y ciclo, las reglas académicas y el entorno.
**Producción:** sin cambios acreditados por este documento.

### Bitácora (agregar entradas, no sustituir las anteriores)

- 2026-12-12: creación de prompts y registro; 0 de 11 fases ejecutadas. Especificación maestra previamente incorporada a main. No se afirma ejecución de Work, migración, despliegue ni prueba real del piloto.

- 2026-12-12 · F0 · PENDIENTE → EN PR. Orden limitada a auditoría, diseño y registro. Base main 3ea6bef555358acf12a1e6524d272019dfbe2780, rama docs/tutor-ia-f00-auditoria. [Informe](TutorIA_Fase_0.md) ad9f90d y actualización de este control en [PR #43](https://github.com/jimmybackend/campusvidaplena/pull/43). Sin fusión, migración, despliegue, cambios de infraestructura ni uso de inferencia.
  - Pruebas del §8 del informe. node --check sobre cinco JS y build.mjs, bash -n deploy/campus-update y git diff --check del informe sin errores. Python comparó 71 tablas en ambos esquemas y detectó dos columnas adicionales en el repositorio. Sin runs push para la base. Git local no autenticó el envío, se publicó por la conexión GitHub.
  - Pendientes PHP y regresión funcional, esquema y permisos efectivos, matrícula por materia/ciclo, propietario y clave del piloto, IAM, SDK y Nova. El puente de estado no permite estas consultas. Revisar PR y solicitar autorización de fusión. No se inició F1.

- 2026-12-12 · Cierre F0 · EN PR → FUSIONADA → COMPLETADA en alcance de auditoría documental. Autorización explícita del propietario para PR #43. Informe ampliado en a6345b6. Fusión c709c2883df920069dfe9e1ad27d179c6e9388b1 confirmada en main, árbol idéntico al PR. Solo docs/TutorIA_Fase_0.md y este control.
  - Informe §9. PHP WebAssembly 8.5.13 validó 24 archivos y 22 comprobaciones locales del chat. Portada regenerada idéntica. git diff --check limpio. Sin ejecuciones Actions pull_request en la consulta del último cambio. Dos candidatos por metadatos en Google Drive, sin equivalencia S3 demostrada.
  - Pendientes para integración real según §§5–8 del informe. Confirmar matrícula, esquema y permisos, catálogo y PDF, IAM, SDK, Nova y regresión operativa. Sin migraciones, despliegue, cambios cloud ni inferencia. F1 no iniciada y sujeta a nueva autorización.

- 2026-12-12 · F1 · PENDIENTE → EN PR. Implementación aislada autorizada desde main a1c8e18 en feat/tutor-ia-f01-antologias, commit d2418a0, PR #44 en borrador. [Informe y operación](TutorIA_Fase_1.md). Archivos app/tutor-{drive,import,usage}.php, scripts/tutor-extract.py, tests/tutor-*, este control y database/tutor-001.sql (DDL propuesto sin aplicar al Campus).
  - bash tests/tutor-run.sh con PHP 8.5.13 WebAssembly y PDO SQLite. 28 comprobaciones propias y 22 del chat correctas. SHA-256 del PDF sintético intacto. Lint de cuatro PHP, bash -n y git diff --check correctos. El OCR en páginas con texto se omitió correctamente. Sin prueba de imágenes en español por falta de spa.
  - Sin integración productiva, inferencia facturable ni cambio cloud. Pendientes adaptadores de entorno, piloto, permisos, tarifas y pruebas MariaDB. Requiere autorización para fusión. Sin despliegue ni F2.

- 2026-12-12 · Continuación de F1 desde 21be8de en PR #44, commit d875364. Estado EN PR. Incorporados cotejo OCR con autorización y huellas por página, prueba mixta en español, segundo PDF sintético de 115 páginas y ensayo SQL reproducible. Detalles en [informe F1](TutorIA_Fase_1.md). Sin cambios del DDL.
  - bash tests/tutor-run.sh pasó 35 comprobaciones propias y 22 del chat tanto con PHP nativo 8.4.28 como con WebAssembly 8.5.13 usando SQLite. Lint de los 28 PHP correcto. python3 tests/tutor-ocr.py pasó con spa. bash tests/tutor-mariadb.sh --bootstrap pasó en MariaDB 10.11.18 y 11.8.9 aisladas con aplicación doble del esquema.
  - Prueba por socket rechazada por el entorno. Pendientes conexión PDO–MariaDB, concurrencia, catálogo, PDF académico, IAM, modelo y tarifas. Sin operaciones de producción, inferencia real, fusión o F2.

- 2026-12-12 · F1 desde e289a23, PR #44, commit 9d9f5e7. EN PR. Prueba privada autorizada de extracción con Google Drive. Se detectó una diferencia de paginación respecto al supuesto inicial y se corrigió unit_limit por cabeceras repetidas en app/tutor-import.php. Segunda importación sin duplicados. Las incidencias estructurales bloquean publicación hasta revisión. Sin contenido privado incorporado.
  - tests/tutor-import.php ampliado. bash tests/tutor-run.sh pasó 40 comprobaciones propias y 22 del chat en PHP 8.4.28 y WASM 8.5.13. scripts/tutor-preflight.php y tests/tutor-preflight.sh validaron fallos controlados de configuración sin secretos. Detalles en [informe F1](TutorIA_Fase_1.md).
  - El puente de estado no permite consultar el catálogo ni ejecutar el diagnóstico. Falta confirmar equivalencia S3, entorno PDO–MariaDB, IAM y criterios académicos. Sin cambio de DDL, AWS, producción, fusión ni inicio de F2.

- 2026-12-12 · F1 desde 71af88c · PR #44 · 1369bc4. EN PR. Decisión del propietario en §5 de la especificación. Para Métodos de Estudio Bíblico rigen las cuatro subcompetencias del PDF. El Word sirve como ejemplo. En material por unidades, el tema principal corresponde a una actividad y las lecturas contienen temas y subtemas.
  - app/tutor-outline.php, app/tutor-import.php, tests/tutor-import.php y [documentación F1](TutorIA_Fase_1.md). Vista previa privada verificada sin lecturas numeradas huérfanas. bash tests/tutor-run.sh pasó 46 comprobaciones del módulo y 22 del chat tanto en PHP nativo como en WebAssembly. Sin modificaciones a la base ni a producción.
  - Pendientes revisión académica de incidencias, equivalencia S3, PDO–MariaDB e IAM. Sin fusión ni inicio de F2.

- 2026-12-12 · F1 desde 97d4e2f · PR #44 · e05f1e5. EN PR. Especificación §§4–5 y prompts actualizados. Organizador para uno o varios PDF en app/tutor-import.php, tutor-program.php y tutor-usage.php. DDL aditivo database/tutor-002.sql. [Informe y reversión](TutorIA_Fase_1.md).
  - bash tests/tutor-run.sh pasó 66 comprobaciones del módulo y 22 del chat en ambos entornos PHP. Dos migraciones repetidas en dos motores MariaDB aislados con tests/tutor-mariadb.sh --bootstrap. Lint de 31 PHP, OCR y diagnóstico correctos.
  - Solo transporte simulado para las marcas de IA. Pendientes validación docente del borrador, Drive, IAM, tarifas, PDO–MariaDB y autorización de inferencia. Sin fusión, cambios de producción ni fase posterior.

- 2026-12-12 · F1 · EN PR → FUSIONADA. Autorización del propietario. PR #44 fusionado en main mediante e314946db6f85767f56b2c6b3a7703bfca351fbe. Árbol idéntico al revisado en 337f6ab. Sin despliegue, aplicación de migraciones al Campus, cambios AWS ni inicio de F2.
  - Revalidación local antes de fusionar. 31 PHP sin errores de sintaxis, bash tests/tutor-run.sh con 66 pruebas de F1 y 22 del chat, OCR, diagnóstico, git diff --check y doble aplicación de ambos DDL por bootstrap en MariaDB 10.11.18 y 11.8.9 correctos. Sin ejecuciones Actions registradas para la cabeza del PR.
  - Pendientes para completar F1: versión y permisos de ArcadeCloud, PDO–MariaDB y concurrencia, IAM, tarifas e inferencia autorizada, revisión docente de la propuesta. deploy/campus-update exige mantenimiento por los cambios en database/. No aplicar automáticamente. F2 requiere adaptar el contrato de borrador a una versión académica aprobada antes de exponerla a alumnos.

- 2026-12-12 · F2 desde main eb841ae · PENDIENTE → EN PR. Rama feat/tutor-ia-f02-academico, commit 37258c3 y PR #45. Orden de instalación SQL idempotente y continuación por fases. [Informe F2](TutorIA_Fase_2.md). Cambios al instalador, SQL 003 y permisos, servicios de planes y matrícula, calendario de solo lectura y pruebas. Sin cambios de infraestructura.
  - bash tests/campus-install.sh en MariaDB 10.11.18 y 11.8.9 aisladas. Dos instalaciones por motor, sin duplicar escuela ni sobrescribir datos. php tests/tutor-academic.php con 41 comprobaciones en PHP nativo y WASM. bash tests/tutor-run.sh con 66 del módulo y 22 del chat. OCR, diagnóstico y sintaxis de 35 PHP correctos.
  - Sin ejecución en producción, activación de calendario ni AWS. Pendientes socket, integración PDO–MariaDB, HTTP y autorización institucional de planes y matrículas.

- 2026-12-12 · F2 · EN PR → FUSIONADA. PR #45 integrado en main por solicitud del propietario, commit 9898556280803b36f60612e3c953fb79469a148c. Árbol idéntico al PR 1b08b83. La revisión conserva F1. Sin ejecuciones de Actions registradas para el PR. Sin instalación en EC2, migración productiva ni cambios AWS. Permanecen pendientes las verificaciones reales descritas en el informe de F2. F3 no iniciada.

Plantilla por ejecución:

```text
Fecha y fase:
Orden autorizada:
HEAD inicial / rama:
Estado anterior -> nuevo:
Archivos y migraciones:
Pruebas ejecutadas (comando, resultado):
Pruebas pendientes / bloqueos:
Commit(s) / PR / merge verificado:
Producción / AWS / DB (acciones reales):
Decisiones y autorizaciones:
Siguiente paso:
```

## 5. Decisiones de planificación

Se conserva la numeración 0–10 de la especificación maestra. Se adelanta el núcleo FinOps a la primera fase que invoque IA y el control servidor de prerrequisitos a fase 2; fase 6 realiza integración. Se adopta PR como mecanismo de revisión, no autorización automática de merge o despliegue. Los nombres de ramas, contratos y tablas nuevos son propuestas hasta auditar. El registro de este archivo es el índice operativo; la especificación maestra permanece intacta y prevalece para requisitos pedagógicos. Si un requisito cambia, documentar la decisión del propietario y actualizar ambas referencias de forma revisada.
