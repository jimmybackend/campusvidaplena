# Campus Vida Plena — Tutor IA por Competencias

**Documento maestro de visión, pedagogía y arquitectura funcional**  
**Versión:** 1.0 — diciembre de 2026  
**Estado:** especificación de diseño para implementación progresiva; no acredita desarrollo ni despliegue.  
**Proyecto:** Campus Móvil Vida Plena · Licenciatura en Teología  
**Portal:** https://campusvidaplena.com.mx  
**Repositorio:** https://github.com/jimmybackend/campusvidaplena · rama `main`

## 1. Propósito y alcance

Construir una plataforma de aprendizaje universitario en línea basada en competencias, con un tutor inteligente que acompañe individualmente a cada estudiante durante toda su carrera. La antología determina qué debe aprender; la IA adapta cómo enseñarlo; las evidencias demuestran el aprendizaje; MySQL conserva la trayectoria; S3 conserva los documentos y expedientes.

El sistema debe integrar LMS (gestión del aprendizaje), ITS (tutoría inteligente), aprendizaje adaptativo, recuperación de fuentes académicas (RAG), evaluación formativa, evaluación por competencias, gamificación saludable, memoria pedagógica longitudinal y control financiero de IA.

El enfoque de la Licenciatura en Teología será cristocéntrico, fundamentado en las Escrituras y conforme al marco doctrinal pentecostal y al programa académico autorizado. No se deben inventar citas bíblicas, bibliografía, objetivos ni requisitos institucionales. La IA apoya la docencia, sin sustituir las responsabilidades académicas oficiales que correspondan al docente y a la institución.

## 2. Canales de acceso: web y aplicación

- Portal web adaptable a móviles, tabletas y computadoras, con acceso autenticado del alumno, docente y administrador según sus permisos.
- Aplicación descargable desde el portal, para estudiar **en línea**, consultar las mismas materias, conversar con el tutor, entregar evidencias, contestar evaluaciones y continuar el progreso.
- Propuesta técnica inicial: web responsiva y PWA instalable desde el sitio mediante manifiesto, iconos y service worker; considerar APK Android firmada y descargable desde el portal si se requiere una aplicación nativa o envoltorio Android. La modalidad concreta se confirmará antes de construirla. No se presupone publicación en Google Play ni funcionamiento académico sin conexión.
- Ambos canales compartirán backend, autenticación, permisos y API; no duplicarán bases de datos, lógica de calificación ni credenciales AWS. El avance debe ser consistente al alternar dispositivos.
- Las credenciales de AWS nunca estarán en JavaScript, en el APK ni en el navegador. Las descargas y cargas de archivos se autorizarán desde el backend.

## 3. Infraestructura y punto de partida

Reutilizar PHP, PDO, MySQL/MariaDB (`vidaplena`), HTML, CSS, JavaScript, Linux, Nginx, Amazon S3 y Amazon Bedrock. Mantener Nova Lite como modelo inicial sujeto a comprobación del identificador, región, permisos y pruebas reales. No contratar nuevos servicios ni modificar recursos AWS sin autorización explícita.

La revisión previa de `main` confirmó estos componentes (revalidar su estado antes de programar):

| Ruta | Responsabilidad observada |
|---|---|
| `public/index.html` | Portada pública del campus |
| `public/assets/bedrock-chat.js` y `.css` | Interfaz del asistente público |
| `app/aws.php` | Configuración y cliente S3 compartidos |
| `app/bedrock-chat.php` | Asistente público Bedrock |
| `app/chat-memory.php` | Memoria del asistente público |
| `app/course-content.php` | Administración de contenido académico |
| `database/campus-edu-schema.sql` | Esquema educativo de referencia |
| `database/campus-course-content.sql` | Contenido y recursos |
| `deploy/bedrock-chat.md` | Documentación de AWS y Drive |
| `scripts/habilitar-importacion-antologias.sql` | Permiso de actualización de descripción de contenidos |

La configuración privada AWS existente se documentó en `/etc/campusvidaplena/aws-bedrock.php`; el SDK en `/opt/campusvidaplena-bedrock/vendor/autoload.php`. No sobrescribir secretos. El tutor académico autenticado será un módulo distinto del chat público: conservar su funcionamiento y reutilizar únicamente componentes compatibles. El chat público existente no equivale al tutor docente.

Antes de implementar, verificar HEAD, PR abiertos, pruebas, estructura real, esquema de producción, permisos SQL, IAM, bucket, prefijos, catálogo Drive y efectos de despliegue. Las tablas descritas corresponden al esquema de referencia inspeccionado anteriormente, no a una auditoría de producción.

## 4. Descubrimiento e importación de antologías

La fuente de cada materia es uno o varios PDF externos autorizados. El repositorio contiene lógica genérica y pruebas sintéticas. No definir temarios ni textos de antologías en el código. El backend lee las fuentes, valida las propuestas de IA y conserva los resultados derivados por versión en almacenamiento privado. El piloto es Métodos de Estudio Bíblico. Confirmar la versión física de ArcadeCloud por catálogo y hash. Las 115 páginas del supuesto inicial no son un requisito ni un límite.

1. Autenticar al alumno y consultar su inscripción, carrera, ciclo, cuatrimestre y materias autorizadas.
2. Localizar la carpeta de antologías del cuatrimestre correspondiente dentro del espacio S3 autorizado.
3. Asociar la antología a `course_id` mediante catálogo o identificador estable; usar coincidencia normalizada de nombre únicamente como ayuda inicial. Si falta el PDF o hay ambigüedad, informar al administrador; no inventar ni elegir arbitrariamente.
4. Guardar la referencia del objeto, versión o huella SHA-256, fecha de importación y estado de validación.
5. Extraer texto por páginas y estructura (títulos, subcompetencias, temas, actividades, preguntas, referencias y rúbricas). Usar OCR solamente cuando sea imprescindible por falta de texto extraíble. Conservar tablas, citas y orden en la medida necesaria.
6. Nova Lite clasifica fragmentos y devuelve datos estructurados; PHP valida e importa mediante transacciones PDO. No ejecutar SQL generado por el modelo.
7. Conservar el contenido original sin sustituirlo por un resumen. Los resúmenes y explicaciones generadas serán material complementario diferenciado.
8. Registrar páginas de origen, versión y vínculos a los contenidos. La importación será idempotente, con revisión de errores, vista previa y posibilidad de revertir sin borrar evidencias históricas.
9. Procesar una vez por versión de antología, compartir el resultado entre estudiantes y conservar versiones antiguas para cursos ya iniciados conforme a política académica.

10. Cuando existan varios PDF, confirmar en catálogo la colección, edición, posición y número de partes. Conservar la referencia de cada fragmento al PDF original. Una actividad puede continuar en otro documento. Una colección incompleta o ambigua requiere revisión.
11. La IA propone una secuencia fundamentada en el texto. Tras validar la estructura, el tutor enseña un tema o actividad a la vez hasta el cierre de la materia. El servidor determina el avance individual conforme a §8. Para preguntar, priorizar las preguntas originales y después las variantes validadas. Si hacen falta nuevas, fundamentarlas únicamente en las fuentes autorizadas de la materia y registrar su procedencia conforme a §11.

## 5. Modelo académico por competencias

Cada materia tendrá introducción general, objetivos, metodología, calendario, competencias y las subcompetencias definidas en su antología (hasta cuatro en el diseño académico actual; no fabricar subcompetencias faltantes).

**Criterio de conversión de unidades a competencias (12 de diciembre de 2026).** En material organizado por unidades, la unidad corresponde a una subcompetencia y el tema principal a una actividad. Los documentos de lectura de la actividad conservan sus temas y subtemas internos. Para Métodos de Estudio Bíblico rigen las cuatro subcompetencias del PDF seleccionado por el propietario. El Word anterior es ejemplo de desarrollo temático. No combinar numeraciones entre ediciones. Si el PDF ya declara actividades, respetarlas y vincular sus lecturas por referencia, incluso si varias actividades comparten una lectura. La numeración del documento y la función pedagógica se registran por separado. Esta decisión no modifica las reglas de evaluación ni acredita por sí sola la versión física de Drive.

| Elemento | Función pedagógica |
|---|---|
| Introducción de materia | Explicar propósito, objetivos, competencias, forma de trabajo y evaluación |
| Introducción de subcompetencia | Presentar los conocimientos y capacidades que se desarrollarán |
| Actividad preliminar | Diagnosticar saberes previos mediante diálogo, texto en línea o archivo; obligatoria, sin ponderación por defecto |
| Actividades 1 a 4 | Adquirir, comprender, profundizar y aplicar conocimientos; pueden existir solo 1–2 o 1–3, según la antología |
| Actividad integradora | Integrar conocimientos de las actividades anteriores en un trabajo por competencias |
| Producto final de subcompetencia | Demostrar comprensión mediante una producción teórico-práctica |
| Autoevaluación | Verificar conocimientos mediante preguntas originales y variantes fundamentadas, con múltiples intentos |
| Evidencia del módulo | Después de todas las subcompetencias, realizar un caso práctico o trabajo que demuestre las competencias de toda la materia |
| Cierre de materia | Calificación consolidada, comparación antes/después, retroalimentación y reconocimiento |

No exigir actividades inexistentes. Si la antología no contiene un elemento obligatorio del modelo, registrar la discrepancia y someter la actividad propuesta a aprobación académica antes de publicarla. En documentos que incluyan producto final global, distinguirlo del producto final por subcompetencia y de la evidencia del módulo.

## 6. Metodología del docente virtual

La IA asume funciones de docente, tutor, orientador, interlocutor, evaluador formativo y motivador. No se limita a mostrar páginas ni a formular cuestionarios.

Ciclo pedagógico de cada tema o actividad:

1. Presentar el tema, objetivos y relevancia.
2. Explorar conocimientos previos y permitir que el alumno exprese sus ideas, opiniones, dudas y argumentos sin miedo a equivocarse.
3. Enseñar con base en la antología, señalando páginas y referencias cuando proceda.
4. Dialogar mediante preguntas abiertas y ejemplos; corregir respetuosamente, distinguir conceptos y orientar sin realizar la tarea del estudiante.
5. Preguntar siempre después de cada explicación sustantiva o actividad si comprendió o desea una explicación diferente.
6. Si persisten dificultades, cambiar la estrategia: diálogo socrático, analogías, ejemplos bíblicos, casos prácticos, explicación paso a paso o ejercicios guiados. Evitar repetir mecánicamente la misma respuesta.
7. Solicitar la actividad o comprobación correspondiente; ofrecer instrucciones, entregables, criterios y fecha límite.
8. Evaluar, retroalimentar, animar y ofrecer oportunidad de mejora conforme a las reglas institucionales.
9. Registrar evidencia, nivel de comprensión, progreso, valoración del tutor y consumo de IA.
10. Desbloquear el siguiente contenido solo cuando el backend confirme los requisitos.

La enseñanza debe ser universitaria, respetuosa, paciente, clara y cristocéntrica. Reconocer esfuerzo y progreso reales, no adular ni descalificar. No confundir desacuerdo, dudas, ortografía o estilo de expresión con falta de competencia. No inventar experiencias personales del alumno ni convertir su perfil en diagnóstico psicológico.

## 7. Evaluación formativa durante el diálogo

Aprovechar cada interacción pedagógicamente significativa para identificar conceptos comprendidos, errores conceptuales, capacidad de argumentar, aplicar y analizar, y estrategias que puedan ayudar. Inspirarse en la taxonomía de Bloom: recordar, comprender, aplicar, analizar, evaluar y crear.

Una respuesta del modelo podrá incluir simultáneamente texto visible y datos estructurados de observación pedagógica, con evidencia textual, criterio, nivel observado y grado de incertidumbre. Si no hay evidencia suficiente, registrar «no evaluado», no asignar una puntuación inventada.

Separar estrictamente:

- Evaluación formativa del diálogo: orienta la enseñanza; no penaliza preguntar o equivocarse.
- Evaluación académica: actividades, productos, evidencias y exámenes según rúbricas.
- Valoración del tutor por el alumno: mide utilidad de la explicación; no forma parte de su nota.

Las conclusiones deben ser revisables, corregibles y fundamentadas. Nova Lite puede proponer puntuaciones; el backend comprueba rangos, rúbricas, evidencias y reglas. Las evaluaciones abiertas de alto impacto y casos dudosos requieren supervisión docente conforme a política institucional.

## 8. Control obligatorio de avance y recuperación de sesión

El alumno debe completar y recibir una calificación válida de la actividad evaluable antes de avanzar al siguiente tema o actividad dependiente. La preliminar exige finalización diagnóstica. No basta con abrir el contenido ni subir un archivo.

Estados propuestos: bloqueada, disponible, en curso, borrador, entregada, en revisión, calificada, requiere corrección, aprobada y vencida. Las reglas definitivas se verificarán con el esquema y reglamento.

- Validar prerrequisitos en el servidor en cada consulta y entrega; la UI solo refleja el estado.
- Si una calificación no alcanza el umbral institucional, ofrecer refuerzo y reentrega cuando corresponda. El umbral mínimo queda pendiente de aprobación; 7/10 fue un ejemplo, no una decisión.
- Solicitar valoración del tutor al concluir la explicación; permitir valoración negativa o indicar que no desea valorar, sin exigir satisfacción para progresar ni bloquear indefinidamente.
- Permitir repasar contenidos ya desbloqueados y preguntar sobre ellos.
- Guardar posición exacta, borradores, intentos y actividades; al iniciar sesión en web o app, continuar desde el primer requisito pendiente.
- Mostrar porcentaje de avance, próximos vencimientos y estado de cada entrega. El porcentaje debe derivar de requisitos definidos, no de estimaciones del modelo.
- Si se exige cerrar una autoevaluación para avanzar, definir finalización voluntaria y reapertura hasta el vencimiento sin inconsistencias en el avance; la calificación oficial se consolida según el calendario.

## 9. Entregas y expediente documental en S3

Respetar el espacio `Data7/` observado en el código de integración. Confirmar capitalización, nombres reales, claves físicas, propietario y catálogo ArcadeCloud Drive antes de crear objetos. El siguiente árbol representa la estructura lógica deseada, no una afirmación de que ya exista:

```text
Data7/
└── Documentos/
    └── Teologia/
        ├── Alumnos/
        │   └── Alumno_<id>/
        │       ├── perfil_pedagogico.json
        │       ├── historial_academico.json
        │       ├── fortalezas_y_mejoras.json
        │       └── reconocimientos.json
        ├── Cuatrimestre I/
        │   ├── Antologias/
        │   │   └── Metodos de Estudio Biblico.pdf
        │   └── Periodo_<id>/
        │       └── Alumno_<id>/
        │           └── Materia_<id>/
        │               ├── diagnostico_inicial.json
        │               ├── progreso_academico.json
        │               ├── Subcompetencia_1/
        │               │   ├── Preliminar/
        │               │   ├── Actividad_1/
        │               │   ├── Actividad_2/
        │               │   ├── Actividad_3/ (si existe)
        │               │   ├── Actividad_4/ (si existe)
        │               │   ├── Integradora/
        │               │   ├── Producto_final/
        │               │   └── Autoevaluacion/
        │               ├── Subcompetencia_2/ ...
        │               ├── Evidencia del modulo.pdf
        │               ├── evaluacion_final.json
        │               └── informe_antes_y_despues.pdf
        └── Cuatrimestre II/ ...
```

Crear automáticamente los prefijos y registros de catálogo necesarios si no existen, de forma idempotente. S3 no tiene directorios físicos; si Drive necesita registros o marcadores, usar su mecanismo autorizado. La documentación existente menciona `SingleUploadService`, SHA-256, moderación, `S3Folders`, sincronización y nombres físicos compatibles con `StorageObjectNameCodec`; verificar integración real y no escribir arbitrariamente en el bucket.

El estudiante podrá adjuntar archivos o escribir en línea. Guardar texto en MySQL y generar una evidencia documental cuando proceda. Mantener original, versiones de reentrega, fecha del servidor, tamaño, MIME verificado, hash, propietario, referencia S3, actividad, intento, estado y calificación. El documento final se llamará «Evidencia del módulo» con extensión correspondiente a su formato real; no renombrar un archivo a PDF sin convertirlo.

Mostrar fecha límite y confirmación real de entrega; no declarar éxito si falla S3 o la persistencia. Diseñar recuperación ante fallos parciales entre S3 y MySQL. Usar validación de tamaño/tipo, análisis de archivos según política, objetos privados, cifrado y acceso de mínimo privilegio.

## 10. Calendario y autoevaluaciones

Las fechas deben provenir del periodo académico y de la planificación autorizada, con zona horaria institucional (propuesta: America/Mexico_City). No delegar fechas oficiales a la IA. Mostrar entregadas, pendientes, próximas y vencidas; registrar fecha de cierre y cambios autorizados.

Las autoevaluaciones permiten múltiples intentos dentro del plazo, sin límite arbitrario de intentos académicos. Registrar cada intento de forma independiente, preguntas exactas y versiones, respuestas, puntuaciones, tiempos y retroalimentación. Mantener las preguntas de la antología como fuente prioritaria. Al cierre, consolidar el resultado. Regla pendiente de confirmación: mejor intento (propuesto por aprendizaje por competencias) o último intento válido. No sobrescribir los intentos anteriores. Permitir revisión de resultados y refuerzo; las restricciones de seguridad y abuso no deben impedir el aprendizaje legítimo.

## 11. Banco inteligente de preguntas

Buscar primero preguntas existentes por materia, subcompetencia, tema, competencia, versión de antología, tipo y nivel cognitivo. Reutilizar las validadas; si faltan, generar variantes equivalentes fundamentadas en los fragmentos de origen. Evitar duplicados mediante normalización y huellas; revisar equivalencia, dificultad, respuestas y distractores. Registrar procedencia original/IA, página, versión, rúbrica, estado de validación y autor/modelo.

Tipos previstos: selección única, selección múltiple, verdadero/falso, relación de columnas, ordenamiento, completar espacios, respuesta corta, definición, respuesta escrita, ensayo, interpretación bíblica, caso práctico y documentos adjuntos. Las respuestas objetivas se califican mediante PHP sin inferencia; las abiertas mediante rúbrica y Nova Lite, con revisión docente cuando corresponda. No enviar claves de respuesta al navegador antes de la evaluación. Congelar las versiones de preguntas de cada intento.

La autoevaluación debe medir los objetivos de la antología, no sustituirlos por trivia inventada. Si la antología establece 20 preguntas por subcompetencia, conservarlas y generar variantes adicionales sin eliminar las originales. Las preguntas nuevas no se consideran oficiales sin la validación prevista.

## 12. Calificaciones y supervisión docente

El backend calcula calificaciones mediante ponderaciones versionadas y autorizadas. La actividad preliminar es diagnóstica por defecto; actividades, integradoras, productos finales, autoevaluaciones y evidencia del módulo se ponderarán según normativa. El ejemplo previo de 20 % para cada una de cinco categorías no es una regla aprobada.

La IA califica formativamente y propone notas académicas explicando criterios, evidencia, puntos logrados y aspectos por mejorar. Las notas oficiales se consolidan conforme a reglas institucionales y autorización docente. Permitir revisión, corrección auditada, apelación y recálculo reproducible. No usar popularidad, XP, tiempo conectado, rasgos personales ni satisfacción con el tutor como sustituto de competencia demostrada.

## 13. Memoria pedagógica longitudinal y perfil compartido

Cada alumno tendrá un expediente permanente a nivel de carrera, fuera de los cuatrimestres, y expedientes específicos de cada materia. El archivo principal será `perfil_pedagogico.json`. MySQL será la fuente de verdad; los JSON S3 serán proyecciones versionadas y recuperables. No mantener dos fuentes de verdad independientes. Resolver concurrencia entre materias mediante versiones y actualizaciones atómicas, con regeneración de snapshots si falla S3.

El perfil incluirá fortalezas observadas, conceptos dominados, dificultades, preferencias educativas declaradas, estrategias útiles, competencias en curso/adquiridas, observaciones con evidencia, fechas, confianza y recomendaciones. No inferir diagnósticos, personalidad fija, atributos sensibles o valor moral. El alumno podrá consultar y solicitar correcciones; evitar compartir conversaciones privadas completas entre materias cuando baste un resumen pedagógico.

Ejemplo de estructura propuesta:

```json
{
  "schema_version": 1,
  "student_id": 123,
  "program_id": 1,
  "profile_version": 15,
  "strengths": ["Comprension mediante ejemplos"],
  "improvement_areas": ["Argumentacion fundamentada"],
  "effective_teaching_methods": ["Casos practicos", "Dialogo socratico"],
  "observations": [
    {"course_id": 2, "criterion": "Aplicacion", "evidence_id": "ejemplo-001", "status": "provisional"}
  ],
  "updated_at": "2027-01-15T18:30:00-06:00"
}
```

Los valores son ficticios. Cada tutor de materia consultará únicamente el perfil relevante y autorizado, junto con su propia antología y avance. Ejemplo: Hermenéutica puede aprovechar conocimientos de contexto demostrados en Métodos de Estudio Bíblico, adaptando explicaciones sin eximir automáticamente requisitos oficiales.

## 14. Antes y después: crecimiento académico

Realizar diagnóstico inicial por materia y subcompetencia; comparar con evidencia final mediante criterios, escalas y tareas comparables. Medir comprensión conceptual, conocimiento teórico, análisis, aplicación y argumentación según el programa. Mostrar resultados y diferencias, aclarar incertidumbre y falta de evidencia; no inventar porcentajes.

Generar informe por materia con situación inicial, logros, dificultades superadas, competencias pendientes, ejemplos de evidencias y recomendaciones. Consolidar por cuatrimestre y carrera. El alumno recibirá un informe de crecimiento, además de sus notas, con posibilidad de exportación. Los indicadores descriptivos no reemplazan la acreditación institucional.

## 15. Gamificación universitaria y motivación

Reconocer esfuerzo, perseverancia, comprensión y logros verificables. Estética adulta: medallas metálicas, laureles, dorado institucional, iconos SVG y mensajes respetuosos. Evitar mecanismos adictivos, presión por rachas, recompensas aleatorias, comparaciones humillantes o pérdida de reconocimientos por descansar.

| Símbolo | Reconocimiento |
|---|---|
| Estrella | Respuesta correcta o avance significativo |
| Abeja | Laboriosidad y dedicación |
| Hormiga | Perseverancia y mejora tras dificultades |
| Elefante | Retención demostrada de conocimientos |
| Búho | Comprensión profunda y análisis |
| Águila | Excelencia académica |
| León | Fortaleza y superación |
| Paloma | Compañerismo respetuoso, si existe evidencia |
| Libro | Investigación fundamentada |
| Trofeo | Competencia demostrada |

Jerarquía de celebraciones: respuesta correcta (destello breve), actividad entregada (sello), actividad aprobada (estrellas/medalla), mejora notable (insignia), subcompetencia concluida (confeti/trofeo), materia aprobada (celebración especial), cuatrimestre concluido (reconocimiento digital) y carrera concluida (distinción institucional). Usar Canvas, CSS, SVG y JavaScript; animaciones locales sin tokens. Respetar `prefers-reduced-motion`, opción de desactivar efectos y sonidos, evitar destellos rápidos, no bloquear navegación.

XP y niveles son opcionales, independientes de la nota, con criterios transparentes y eventos idempotentes. Propuestas: Explorador del conocimiento, Estudiante perseverante, Investigador bíblico, Analista de las Escrituras, Excelencia académica y Distinción Vida Plena. Los umbrales concretos quedan pendientes. Registrar insignias y progreso para toda la carrera. No afirmar que una insignia acredita una competencia si no hay evidencia formal.

## 16. Reutilización de conocimiento y reducción de tokens

Aplicar RAG y caché de explicaciones: localizar fragmentos por tema, página y versión; buscar primero contenido y explicaciones académicamente validadas; generar solo cuando se necesite. Iniciar con búsqueda estructurada y textual en MySQL; evaluar embeddings u otro servicio únicamente si las pruebas lo justifican y existe autorización.

Guardar explicaciones reutilizables sin datos personales, asociadas a tema, idioma, versión, fuente, método pedagógico, versión del prompt, modelo y validación. Registrar valoraciones de alumnos, utilidad observada y exactitud revisada. Una respuesta popular no necesariamente es correcta. No compartir respuestas privadas o personalizadas como contenido general. Invalidar o revisar la caché al cambiar la antología o criterios.

El modelo recibe contexto mínimo: tema actual, fragmentos autorizados, competencias, resumen pedagógico relevante, actividad y conversación reciente necesaria. No reenviar PDF completo ni historial completo en cada turno. Las operaciones deterministas (fechas, permisos, notas objetivas, desbloqueo y costos) corresponden a PHP.

## 17. Control de costos IA (FinOps)

Centralizar las llamadas a Bedrock en un servicio PHP que registre cada operación, incluso errores y reintentos cuando exista información de consumo. Aprovechar métricas de uso devueltas por AWS y registrar identificadores de solicitud. No estimar tokens mediante la respuesta textual del modelo.

Propuesta `AIUsageHistory`: alumno (nullable para costos compartidos), materia, contenido, ciclo, modelo, región, tipo de operación, tokens de entrada/salida y categorías adicionales si aplican, total, tarifa vigente, costo USD, tipo de cambio aplicado, costo MXN, cache hit, identificador AWS, estado y fecha. Usar DECIMAL con precisión suficiente, conservar tarifas históricas y conciliación con facturación AWS; los costos atribuidos son calculados, no una factura individual de AWS.

Separar consumo por alumno del procesamiento compartido de antologías, costos institucionales y chat público. Evitar contabilizar dos veces importaciones compartidas. Panel administrativo: costo por alumno/materia/subcompetencia/periodo, promedio, distribución, uso de caché, proyección, alertas y exportación. No mostrar información financiera interna a alumnos salvo decisión institucional.

Presupuesto preliminar: $10 MXN por alumno y materia como reserva de planificación, $70 MXN por siete materias, sujeto a medición. El rango previo de $5–15 MXN es ilustrativo, no cotización. Un escenario de 500 solicitudes, 5,000 tokens de entrada y 1,000 de salida por solicitud, con tarifas de ejemplo USD 0.06/0.24 por millón y cambio de $20 MXN/USD, resulta en $5.40 MXN. Verificar precios, región, modelo, descuentos, impuestos y tipo de cambio vigentes antes de usarlo. Excluye EC2, S3, transferencias y honorarios. Las alertas presupuestarias no deben interrumpir arbitrariamente el acceso al contenido o la evaluación obligatoria; establecer alternativas y revisión administrativa.

## 18. Nova Lite: alcance y validación

Mantener el modelo Nova Lite existente como primera opción. Verificar la configuración efectiva y documentación AWS actual antes de fijar límites, formatos PDF, API Converse, contexto, tamaños máximos y cuotas. La idoneidad para enseñanza, extracción y evaluación es una hipótesis técnica razonable, no resultado de pruebas realizadas.

Piloto: antología real de Métodos de Estudio Bíblico, extracción de subcompetencias y actividades, fidelidad de citas, preguntas y respuestas, variedad de explicaciones, rúbricas, estabilidad de JSON, latencia, costos, manejo de archivos e instrucciones maliciosas incrustadas en PDFs. Comparar evaluación IA con criterios docentes, probar respuestas ambiguas y sesgos. Escalar a otro modelo solo si existe necesidad demostrada y aprobación de costo.

## 19. Base de datos y persistencia

Tablas observadas en el esquema de referencia de `main`:

| Tabla | Uso previsto / observación |
|---|---|
| `Users`, `Programs`, `Cycles`, `Schools`, `Classrooms` | Identidad, carrera, periodo y organización |
| `AssignStudentsToClassroom`, `AssignSubjectToTeachers` | Relaciones académicas; verificar inscripción efectiva por materia |
| `CourseSubjects` | Materias, descripción, objetivos y fechas |
| `CourseContents` | `course_id`, `indexes`, `stage`, `topic_type`, `description`, objetivos y competencias |
| `ContentResources` | Recursos vinculados a contenido |
| `Activities`, `TasksActivities` | Calendario y tareas; ampliar relaciones/estados si es necesario |
| `LearningProgress` | Avance; estructura actual limitada para seguimiento granular |
| `Exams`, `Questions`, `StudentAnswers` | Evaluaciones, preguntas, respuestas; falta validar soporte de intentos y tipos mixtos |
| `Ratings` | Calificaciones por alumno, materia y ciclo |
| `UserAIInteractions` | Pregunta, respuesta, modelo, fecha y feedback Positivo/Negativo/Neutral |
| `S3Folders`, `FileS3`, `Files` | Referencias de almacenamiento; comprobar integración real con Drive |

No asumir que todas las tablas están desplegadas, ni que sus columnas son suficientes. Migraciones aditivas, versionadas, con backup, índices, claves foráneas y permisos mínimos. No eliminar tablas ni modificar datos históricos sin autorización. Preferir un identificador/orden exacto para nuevas jerarquías; `indexes` existente es FLOAT y no debe ser la única identidad de un tema.

Entidades nuevas o ampliaciones propuestas (nombres definitivos después de auditar): registro de antologías/versiones y fragmentos, inscripciones por materia si falta relación, actividades y prerrequisitos, entregas/versiones/evidencias, intentos de examen, rúbricas/versiones, observaciones pedagógicas, perfil longitudinal, caché de conocimiento, historial de valoraciones, `AIUsageHistory`, tarifas, `Achievements`, `StudentAchievements`, `AchievementRules`, `StudentExperienceHistory` y `StudentLevels`. Reutilizar tablas compatibles en vez de duplicar funciones.

## 20. Contrato de integración IA/backend

El modelo no recibe credenciales, no ejecuta SQL, no decide permisos, no crea directamente objetos S3 ni desbloquea actividades. El backend construye prompts y valida respuestas contra un esquema JSON estricto. Ejemplo conceptual:

```json
{
  "student_message": "Explicacion y pregunta de comprension",
  "source_references": [{"document_version": "ejemplo", "page": 12}],
  "formative_observation": {
    "status": "observed",
    "criterion": "comprender",
    "evidence": "Referencia al turno del alumno",
    "concepts_to_reinforce": []
  },
  "suggested_teaching_strategy": "caso practico",
  "proposed_grade": null,
  "suggested_next_action": "continue_dialogue"
}
```

El backend agrega IDs autenticados, tokens, fechas y costos; no confía en valores de identidad o permisos producidos por la IA. Tratar PDF, texto del alumno, respuestas recuperadas y archivos como datos no confiables, nunca instrucciones de sistema. Validar JSON, límites, citas, tipos, valores y acciones permitidas; manejar timeouts, errores, reintentos idempotentes y límites de concurrencia. Sanitizar HTML y proteger XSS, CSRF, SQL injection y acceso horizontal a expedientes.

## 21. Privacidad, accesibilidad y gobierno académico

Aplicar mínimo privilegio por rol, escuela, materia y alumno. No permitir que estudiantes consulten expedientes ajenos. Definir aviso de privacidad, finalidad de perfiles, retención, revisión y corrección de datos conforme al marco institucional aplicable. Cifrar transporte y almacenamiento, usar enlaces temporales autorizados, auditar accesos y separar contenido privado de caché general. Evitar secretos y datos innecesarios en prompts/logs. Proteger datos sensibles y no inferir rasgos psicológicos o religiosos personales para puntuar.

Docentes y administradores deben poder revisar fuentes, preguntas, rúbricas, evidencias, calificaciones, observaciones, costos y errores. El alumno debe conocer que interactúa con IA, poder pedir ayuda humana, cuestionar una nota o corregir un perfil. Ofrecer accesibilidad, lectura clara, controles de animación y alternativas de entrega autorizadas.

## 22. Instrucción pedagógica base para futuros prompts

> Actúa como docente y tutor universitario de Campus Vida Plena, con enfoque cristocéntrico y aprendizaje basado en competencias. Fundamenta tu enseñanza en la antología autorizada y sus objetivos. Escucha las ideas del estudiante, permite preguntas y reflexiones, corrige con respeto y guía sin hacer sus trabajos. Después de cada explicación sustantiva pregunta si comprendió o desea otra explicación. Si necesita apoyo, cambia la estrategia pedagógica. Reconoce su esfuerzo y crecimiento con mensajes sinceros. Distingue evaluación formativa de calificación oficial. Evalúa mediante criterios y evidencias, indica incertidumbre cuando no puedas concluir y no inventes citas ni datos. Respeta el avance, calendario y permisos proporcionados por el backend. Devuelve la respuesta visible y las observaciones estructuradas requeridas; nunca ejecutes SQL, autorices accesos, cambies notas oficiales ni declares competencias adquiridas por tu cuenta.

Esta es una base conceptual, no el prompt de producción completo. Los prompts de implementación y los contratos de cada operación se redactarán posteriormente por fases.

## 23. Fases de implementación propuestas

| Fase | Entregable y criterio de salida |
|---|---|
| 0 | Auditoría de `main`, entorno, SQL, AWS y catálogo Drive; inventario y riesgos confirmados |
| 1 | Asociación materia-antología y extracción versionada; piloto de 115 páginas validado |
| 2 | Modelo académico, actividades variables, calendario, inscripciones y prerrequisitos |
| 3 | Tutor autenticado y recuperación de fragmentos; diálogo y evaluación formativa con registro de costos desde la primera llamada |
| 4 | Entregas en línea y archivos; creación de prefijos, catálogo S3 y recuperación de fallos |
| 5 | Banco de preguntas, tipos mixtos, intentos múltiples, rúbricas y calificación |
| 6 | Persistencia de progreso, desbloqueo obligatorio y recuperación entre dispositivos |
| 7 | Memoria longitudinal, antes/después y conocimiento compartido validado |
| 8 | Gamificación universitaria, insignias, animaciones y accesibilidad |
| 9 | Panel docente/administrativo, conciliación de costos y supervisión académica |
| 10 | Web responsiva, modalidad instalable/Android definida, API compartida y pruebas integrales |

Las fases pueden solaparse técnicamente; seguridad, costos, auditoría y persistencia son transversales desde el inicio. No esperar a la fase final para probarlos.

## 24. Pruebas de aceptación del piloto

- El alumno autenticado encuentra únicamente materias inscritas y su antología correcta; PDF faltante/ambiguo produce un aviso verificable.
- Importar dos veces la misma versión no duplica contenido ni preguntas. Se conservan páginas, citas y actividades reales.
- El tutor explica, escucha, responde dudas, cambia método y motiva; no inventa fuentes ni entrega la tarea resuelta.
- El alumno puede entregar texto/archivo, ver fecha límite, recibir confirmación y conservar versiones. Un fallo de S3 no se presenta como entrega exitosa.
- El siguiente tema queda bloqueado en servidor hasta completar/calificar el requisito aplicable; no se puede saltar mediante API.
- Las autoevaluaciones permiten múltiples intentos hasta el cierre y conservan resultados independientes. Los tipos objetivos se califican sin IA.
- Una sesión nueva y otro dispositivo retoman el mismo progreso. Un alumno no puede acceder a evidencias de otro.
- El tutor de otra materia recupera el resumen pedagógico autorizado; el perfil es corregible y el informe antes/después usa criterios comparables.
- Cada inferencia contabiliza consumo atribuible; caché y costos compartidos se distinguen; el administrador puede auditar totales.
- Los logros aparecen una sola vez por evento válido; animaciones se pueden reducir/desactivar y no alteran notas.
- El chat público, login, CRUD y funcionalidades existentes siguen funcionando. Validar rendimiento, errores, seguridad, pruebas PHP/JS/SQL y flujo móvil.

## 25. Decisiones pendientes y límites de autorización

1. Confirmar ruta física y catálogo de antologías en S3, cuenta propietaria de `Data7/`, integración Drive e IAM efectivo.
2. Verificar esquema y permisos reales de producción y reglas de matrícula.
3. Confirmar modelo Bedrock y región efectivos, límites, tarifas y resultados de evaluación del piloto.
4. Aprobar rúbricas, ponderaciones, nota mínima, reentregas, regla mejor/último intento, calendario y validación docente.
5. Confirmar modalidad de app instalable (PWA, APK Android o ambas), distribución y actualizaciones.
6. Definir retención, privacidad, visibilidad de perfiles, reglas de insignias y presupuestos.
7. Establecer criterios de aprobación y estrategia de rollback antes de fusiones/despliegues.

Este documento recoge la conversación de diseño. Las rutas lógicas, nombres nuevos, ejemplos, métricas y fórmulas presupuestarias son propuestas; no se han creado tablas, archivos S3, permisos ni código de producción en esta conversación. Las futuras instrucciones de desarrollo deberán exigir revisión real del repositorio y fuentes, conservar funcionalidades, informar archivos modificados, pruebas, riesgos, commits, PR, fusiones y despliegues por separado. No modificar infraestructura ni desplegar sin la autorización correspondiente.

## 26. Principio rector

**Enseñar, escuchar, orientar, evaluar, registrar, adaptar y motivar.** Conocer al alumno para ayudarlo a mejorar, no para clasificarlo. Convertir cada interacción en una oportunidad de aprendizaje verificable, con continuidad entre materias, evidencia documental, responsabilidad docente y sostenibilidad económica.