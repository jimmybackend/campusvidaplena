# Campus Móvil Vida Plena

Sitio institucional de la Licenciatura en Teología. Nginx debe servir únicamente el directorio `public/`. La portada reproduce la composición del cartel del Campus con texto en HTML y ornamentos en CSS. La fotografía de los estudiantes y la imagen de la Biblia son recursos independientes. El menú principal permite abrir el cartel editable del plan de estudios. Los dos carteles incluyen un enlace de informes por WhatsApp.

## Editar y previsualizar

1. Edita `public/api/v1/programas/teologia.json` para actualizar la oferta académica y los datos de contacto.
2. Ejecuta `node scripts/build.mjs` desde la raíz y guarda el HTML generado junto al JSON.
3. Para previsualizar la página, ejecuta `python3 -m http.server 8080 --directory public` y abre `http://localhost:8080`.

Para editar los textos del cartel, abre `scripts/index.template.html`. Los valores de duración provienen del catálogo JSON y las tipografías, los colores y los ornamentos del cartel se ajustan en `public/assets/cartel.css`. El diseño del cartel académico está en `public/assets/plan.css` y sus materias provienen del catálogo JSON. Ejecuta nuevamente el generador si cambias la plantilla o el JSON.

La portada y el catálogo se sirven como archivos estáticos. El acceso al Campus requiere PHP 8.3 o superior, PDO MySQL y SMTP. La futura aplicación puede consultar la oferta académica desde `/api/v1/programas/teologia.json`.

## Portal del Campus

El menú de la portada abre el plan de estudios, el inicio de sesión y el registro. El correo electrónico sirve como usuario. El esquema EDU exige CURP y género al crear una cuenta. Docentes y personal administrativo se registran con una invitación del Campus. Tras confirmar el correo, cada cuenta nueva abre su panel según el rol guardado. Las cuentas activas existentes pueden ingresar con su correo y una contraseña compatible con `password_verify()`. El rol Administración en `Users` habilita el panel administrativo sin exigir un vínculo en `UserSchools`. Los perfiles Alumno y Docente requieren un vínculo con la escuela activa configurada.

Consulta la [guía de despliegue para la EC2](deploy/README.md) para preparar la base, el correo y el servidor.

## Datos a confirmar con el Campus

- Año y fecha de la próxima convocatoria.
