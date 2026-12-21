import { existsSync, readdirSync, readFileSync, writeFileSync } from 'node:fs'
import { compile } from 'tailwindcss'

const flows = process.argv.includes('--flujos')
const root = 'storage/framework/testing/' + (flows ? 'ux-flows' : 'ux-review')
const views = {
    panel: 'Resumen', bandeja: 'Bandeja', acciones: 'Acciones', comunicaciones: 'Comunicaciones',
    controles: 'Controles', evidencias: 'Evidencias', biblioteca: 'Biblioteca', auditorias: 'Auditorías',
    inventario: 'Inventario', riesgos: 'Riesgos', incidentes: 'Incidentes',
    'inventario-suppliers': 'Proveedores', 'inventario-clients': 'Clientes',
    'inventario-contracts': 'Contratos', 'inventario-integrations': 'Integraciones', terceros: 'Debida diligencia',
    organizacion: 'Personas y cuentas', 'organizacion-empresas': 'Empresas',
    'organizacion-catalogos': 'Áreas y cargos', 'organizacion-asignaciones': 'Asignaciones',
    'organizacion-raci': 'Responsabilidades', accesos: 'Accesos',
    comite: 'Comité', indicadores: 'Indicadores', bitacora: 'Bitácora', intercambio: 'Excel',
    perfil: 'Mi perfil', buscar: 'Búsqueda',
}
function capture(slug, device, wide = false) {
    const file = (wide ? '/1440/' : '/') + slug + '.png'
    const folder = readdirSync(root).find(entry => entry.endsWith('-' + device) && existsSync(root + '/' + entry + file))
    if (!folder) throw Error('Falta la captura ' + device + file)
    return (folder + file).split('/').map(encodeURIComponent).join('/')
}

// Solo se incluyen pantallas identificadas del entorno de pruebas. No se recorre el directorio de credenciales.
const steps = [
    ['Indicadores y bitácora', [
        ['medicion-duplicada', 'Corregir una fecha repetida antes de guardar'],
        ['historial-indicador', 'Consultar el alta y ambas mediciones del mismo indicador'],
    ]],
    ['Inventario y contratos', [
        ['termino-contrato', 'Revisar el último día de vigencia y el efecto de confirmar'],
        ['contrato-finalizado', 'Consultar el contrato finalizado y sus relaciones'],
    ]],
    ['Organización y accesos', [
        ['verificacion-acceso', 'Fundamentar la verificación del permiso'],
        ['cuenta-inactiva', 'Comprobar la baja global de la cuenta'],
    ]],
    ['Documentos y evidencias', [
        ['editor-markdown', 'Editar una política con la barra de formato'],
        ['lectura-markdown', 'Consultar la publicación vigente en la biblioteca'],
        ['politica-observada', 'Consultar la observación de la primera versión'],
        ['politica-retirada', 'Retirar la versión corregida tras confirmar la lectura'],
        ['correccion-de-evidencia', 'Revisar la corrección sin heredar la decisión anterior'],
        ['aprobacion-separada', 'Comprobar la aprobación desde la cuenta que presentó la evidencia'],
    ]],
    ['Controles y cumplimiento', [
        ['control-verificado', 'Verificar el control con evidencia aprobada'],
        ['obligacion-cumplida', 'Consultar la obligación cumplida y su respaldo'],
        ['prueba-cis', 'Revisar el resultado de la prueba CIS'],
    ]],
    ['Riesgos y comité', [
        ['riesgo', 'Consultar la excepción elevada al comité'],
        ['acta-oficial', 'Consultar el acta oficializada con su enmienda'],
    ]],
    ['Incidentes, auditorías y acciones', [
        ['incidente', 'Consultar el cierre del incidente'],
        ['auditoria', 'Localizar la no conformidad recién registrada'],
        ['accion', 'Comprobar el respaldo del avance y el cierre'],
    ]],
    ['Terceros', [
        ['antes-descarga', 'Identificar el requisito de descarga del paquete'],
        ['entrega-confirmada', 'Consultar el envío de prueba confirmado'],
    ]],
    ['Excel', [
        ['exportar', 'Verificar las columnas antes de exportar'],
        ['importar', 'Elegir la plantilla y el archivo'],
        ['revision', 'Comparar las filas antes de aplicar la carga'],
        ['carga-revertida', 'Comprobar la reversión desde el historial'],
    ]],
    ['Bandeja, comunicaciones y perfil', [
        ['campana', 'Ver los últimos tres avisos'],
        ['bandeja-leida', 'Completar la lectura sin perder el filtro'],
        ['hilo-lectura', 'Abrir el compromiso señalado con el canal desactivado'],
        ['perfil', 'Actualizar los datos de la cuenta de prueba'],
        ['seguridad', 'Cambiar la contraseña antes de volver a entrar'],
    ]],
]
function flowCards() {
    const folders = readdirSync(root).filter(name => name.endsWith('-escritorio'))
    const links = steps.map(([title], i) => `<a href="#grupo-${i}" class="rounded-lg border border-slate-200 bg-white px-3 py-2">${title}</a>`).join('')
    const content = steps.map(([title, items], i) => {
        const captures = items.map(([slug, label], n) => {
            const folder = folders.find(dir => existsSync(root + '/' + dir + '/' + slug + '.png'))
            if (!folder) throw Error('Falta la captura ' + slug)
            const url = encodeURIComponent(folder) + '/' + slug + '.png'
            return `<a class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" href="${url}">
                <img class="aspect-video w-full object-cover object-top" alt="" loading="lazy" src="${url}">
                <span class="block border-t border-slate-200 p-4">${n + 1} · ${label}</span></a>`
        }).join('')
        return `<section class="mt-9" id="grupo-${i}">
            <div class="mb-3 flex items-center justify-between gap-4">
            <h2 class="text-xl font-bold">${title}</h2><a href="#inicio">Índice ↑</a></div>
            <div class="grid gap-5 md:grid-cols-2">${captures}</div></section>`
    }).join('')
    return `<nav class="flex flex-wrap gap-2" aria-label="Recorridos">${links}</nav>${content}`
}
const cards = flows ? flowCards() : Object.entries(views).map(([slug, title]) => {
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
            ${slug === 'biblioteca' ? `<a href="${capture('versiones', 'escritorio')}">Versiones</a>
            <a href="${capture('visor', 'escritorio')}">Visor</a>` : ''}
        </div>
    </article>`
}).join('\n')
const title = flows ? 'Recorridos de escritorio' : 'Revisión de escritorio'
const summary = flows ? steps.flatMap(([, items]) => items).length + ' capturas' : Object.keys(views).length + ' vistas'
const body = `<main id="inicio" class="mx-auto max-w-[1600px] p-6 font-sans text-[#102f3c]">
    <h1 class="text-3xl font-extrabold">Tayka GRC · ${title}</h1>
    <p class="mb-6 mt-2 text-slate-600">${summary} con datos ficticios. Abre una captura para verla a tamaño completo.</p>
    <div class="${flows ? '' : 'grid gap-6 md:grid-cols-2'} text-sm font-semibold [&_a]:text-[#08796b] [&_a:hover]:underline">${cards}</div>
</main>`

// Estilos autónomos para abrir el informe sin servidor ni fuentes externas.
const css = file => readFileSync(new URL(import.meta.resolve('tailwindcss/' + file + '.css')), 'utf8')
const compiler = await compile(css('theme') + css('preflight') + css('utilities'))
const classes = [...body.matchAll(/class="([^"]+)"/g)].flatMap(match => match[1].split(' '))
writeFileSync(root + '/index.html', `<!doctype html><html lang="es"><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${title} · Tayka GRC</title><style>${compiler.build(classes)}</style>
<body>${body}</body></html>`)
