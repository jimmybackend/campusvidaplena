import { readFile, writeFile } from 'node:fs/promises';

const publicDir = new URL('../public/', import.meta.url);
const data = JSON.parse(await readFile(new URL('api/v1/programas/teologia.json', publicDir), 'utf8'));
const template = await readFile(new URL('index.template.html', import.meta.url), 'utf8');
const roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
const entities = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
const escape = (value) => String(value).replace(/[&<>"']/g, (char) => entities[char]);
const items = (values) => values.map((value) => `<li>${escape(value)}</li>`).join('\n');
const fields = {
  campus: escape(data.campus),
  programa: escape(data.programa),
  ubicacion: escape(data.ubicacion),
  cuatrimestres: escape(data.duracion.cuatrimestres),
  semanas: escape(data.duracion.semanasPorCiclo),
  duracion: escape(data.duracion.texto),
  whatsapp: escape(data.whatsapp.texto),
  contacto: `https://wa.me/${escape(data.whatsapp.numero)}?text=${encodeURIComponent('Hola, quisiera información sobre la Licenciatura en Teología de Campus Móvil Vida Plena.')}`,
  objetivo: escape(data.objetivo),
  egreso: items(data.egreso),
  campo: items(data.campoLaboral),
  admision: items(data.admision),
  titulacion: items(data.titulacion),
  notaPlan: escape(data.notaPlan),
  modalidades: data.opciones.map(({ nombre, detalle }) => `
    <div class="study-option"><h3>${escape(nombre)}</h3><p>${escape(detalle)}</p></div>`).join('\n'),
  plan: data.plan.map(({ cuatrimestre, materias }) => `
    <details class="term">
      <summary><span class="term-number">${roman[cuatrimestre - 1]}</span><span>${cuatrimestre}.º cuatrimestre</span><span class="term-toggle" aria-hidden="true"></span></summary>
      <ul>${items(materias)}</ul>
    </details>`).join('\n'),
};

const html = template.replace(/{{(\w+)}}/g, (_, field) => {
  if (!Object.hasOwn(fields, field)) throw new Error(`Campo desconocido: ${field}`);
  return fields[field];
});

await writeFile(new URL('index.html', publicDir), html);
