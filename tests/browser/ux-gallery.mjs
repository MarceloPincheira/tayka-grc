import { existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs'
import { compile } from 'tailwindcss'

const root = 'storage/framework/testing/ux-review'
const views = {
    panel: 'Resumen', bandeja: 'Bandeja', inventario: 'Inventario', controles: 'Controles',
    evidencias: 'Evidencias', riesgos: 'Riesgos', acciones: 'Acciones', incidentes: 'Incidentes',
    auditorias: 'Auditorías', comite: 'Comité', terceros: 'Terceros', comunicaciones: 'Comunicaciones',
    intercambio: 'Excel', organizacion: 'Organización', accesos: 'Accesos', bitacora: 'Bitácora',
    perfil: 'Mi perfil', buscar: 'Búsqueda',
}
function capture(slug, device, wide = false) {
    const folder = readdirSync(root).find(entry => entry.endsWith('-' + device))
    const path = folder + (wide ? '/1440/' : '/') + slug + '.png'
    if (!folder || !existsSync(root + '/' + path)) throw Error('Falta la captura ' + path)
    return path.split('/').map(encodeURIComponent).join('/')
}

const cards = Object.entries(views).map(([slug, title]) => {
    const wide = capture(slug, 'escritorio', true)
    return `<article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <a href="${wide}" class="block focus-visible:outline-4 focus-visible:-outline-offset-4">
            <img loading="lazy" width="1440" height="900" class="w-full" src="${wide}" alt="Ampliar ${title} en escritorio">
        </a>
        <div class="flex flex-wrap items-center gap-4 border-t border-slate-200 px-5 py-4">
            <h2 class="mr-auto text-lg font-bold">${title}</h2>
            <a href="${wide}">1440 × 900</a>
            <a href="${capture(slug, 'escritorio')}">1280 × 720</a>
            <a href="${capture(slug, 'móvil')}">Móvil</a>
        </div>
    </article>`
}).join('\n')
const body = `<main class="mx-auto max-w-[1600px] p-6 font-sans text-[#102f3c]">
    <h1 class="text-3xl font-extrabold">Tayka GRC · Revisión de escritorio</h1>
    <p class="mb-6 mt-2 text-slate-600">${Object.keys(views).length} vistas con datos ficticios. Abre una captura para verla a tamaño completo.</p>
    <div class="grid gap-6 text-sm font-semibold md:grid-cols-2 [&_a]:text-[#08796b] [&_a:hover]:underline">${cards}</div>
</main>`

// Estilos autónomos para abrir el informe sin servidor ni fuentes externas.
const css = file => readFileSync(new URL(import.meta.resolve('tailwindcss/' + file + '.css')), 'utf8')
const compiler = await compile(css('theme') + css('preflight') + css('utilities'))
const classes = [...body.matchAll(/class="([^"]+)"/g)].flatMap(match => match[1].split(' '))
writeFileSync(root + '/index.html', `<!doctype html><html lang="es"><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Revisión de escritorio · Tayka GRC</title><style>${compiler.build(classes)}</style>
<body>${body}</body></html>`)
