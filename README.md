# Campus Móvil Vida Plena

Sitio institucional de la Licenciatura en Teología. Nginx debe servir únicamente el directorio `public/`. La página, sus estilos y la fotografía se sirven desde el mismo dominio.

## Editar y previsualizar

1. Edita `public/api/v1/programas/teologia.json` para actualizar la oferta académica y los datos de contacto.
2. Ejecuta `node scripts/build.mjs` desde la raíz y guarda el HTML generado junto al JSON.
3. Para previsualizar la página, ejecuta `python3 -m http.server 8080 --directory public` y abre `http://localhost:8080`.

El sitio publicado se sirve como archivos estáticos y funciona sin Node.js ni JavaScript en el navegador. La futura aplicación puede consultar el mismo contenido desde `/api/v1/programas/teologia.json`.

## Datos a confirmar con el Campus

- Año y fecha de la próxima convocatoria.
- Datos del convenio académico: nombre de la institución titular, número de RVOE, autoridad y responsable de expedir el título.
- Nivel de inglés del cuarto y octavo cuatrimestre. Ambos aparecen como Inglés IV en el material de origen.
