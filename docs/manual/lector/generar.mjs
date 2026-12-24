import { readFileSync, readdirSync, writeFileSync } from 'node:fs'
import MarkdownIt from 'markdown-it'

const root = new URL('../', import.meta.url)
const read = file => readFileSync(new URL(file, root), 'utf8')
const md = new MarkdownIt()
const escape = md.utils.escapeHtml
const slug = text => text.toLowerCase().replace(/[^\p{L}\p{N} -]/gu, '').replaceAll(' ', '-')
const files = ['README.md', ...readdirSync(root).filter(f => /^\d\d-.*\.md$/.test(f)).sort()]
const chapters = files.map((file, i) => {
    const [heading, ...body] = read(file).trim().split('\n')
    const number = String(i).padStart(2, '0')
    const title = heading.replace(/^# (\d\d · )?/, '')
    if (i && !file.startsWith(number + '-')) throw Error('Revisa la numeración de ' + file)
    return { file, number, id: 'cap-' + number, title, body: body.join('\n') }
})

const targets = new Set(chapters.map(c => c.id))
const references = new Set()
const renderLink = md.renderer.rules.link_open ?? ((tokens, i, options, env, self) => self.renderToken(tokens, i, options))
md.renderer.rules.link_open = (tokens, i, options, env, self) => {
    const link = tokens[i]
    const [file, anchor] = link.attrGet('href').split('#')
    const chapter = file ? chapters.find(c => c.file === file) : env.chapter
    if (chapter) {
        const target = chapter.id + (anchor ? '-' + decodeURIComponent(anchor) : '')
        references.add(target)
        link.attrSet('href', '#' + target)
    } else if (!file.startsWith('../')) throw Error('Referencia desconocida en ' + env.chapter.file + ' → ' + file)
    return renderLink(tokens, i, options, env, self)
}
md.renderer.rules.table_open = () => '<div class="tabla" role="region" aria-label="Tabla desplazable" tabindex="0"><table>\n'
md.renderer.rules.table_close = () => '</table></div>\n'
md.renderer.rules.th_open = () => '<th scope="col">'
md.renderer.rules.image = (tokens, i) => {
    const image = tokens[i]
    const src = image.attrGet('src')
    if (!/^(imagenes|diagramas)\/[\w-]+\.(png|svg)$/.test(src) || !image.content) throw Error('Revisa ' + src)
    const data = readFileSync(new URL(src, root))
    const [width, height] = src.endsWith('.png') ? [data.readUInt32BE(16), data.readUInt32BE(20)]
        : data.toString().match(/width="(\d+)" height="(\d+)"/).slice(1)
    const alt = escape(image.content)
    return `<a class="ampliar" href="${src}" aria-label="Ampliar imagen. ${alt}"><img src="${src}" width="${width}" height="${height}" alt="${alt}"></a>`
}

function article(chapter) {
    const { id, title, number, body } = chapter
    const [intro, ...sections] = body.split(/^## /m)
    const index = number === '00'
    const contents = sections.map(section => {
        const heading = section.split('\n')[0]
        const target = id + '-' + slug(heading)
        if (targets.has(target)) throw Error('Título repetido en ' + chapter.file + ' → ' + heading)
        targets.add(target)
        return { target, heading, text: section.slice(heading.length) }
    })
    const topics = contents.map(s => `<li><a href="#${s.target}">${escape(s.heading)}</a></li>`).join('\n')
    const lead = index ? intro.trim().split('\n\n')[0] : intro
    return `<article id="${id}" aria-labelledby="titulo-${number}">
<header>
<div class="etiqueta">${index ? 'Guía de usuario' : 'Capítulo ' + number}</div>
<h1 id="titulo-${number}" tabindex="-1">${escape(title)}</h1>
${md.render(lead, { chapter })}</header>
${index ? `<nav class="atajos" aria-label="Secciones del índice"><ul>${topics}</ul></nav>`
: `<details><summary>En este capítulo</summary><ol>${topics}</ol></details>`}
${contents.map(({ target, heading, text }) => `<section>
<h2 id="${target}" tabindex="-1">${escape(heading)}</h2>
${md.render(text, { chapter })}</section>`).join('\n')}
</article>`
}

const articles = chapters.map(article).join('\n')
for (const ref of references) if (!targets.has(ref)) throw Error('Falta el destino ' + ref)
const logo = read('../../public/tayka.svg').trim().replace('<svg ', '<svg aria-hidden="true" ')
const menu = chapters.map(({ id, number, title }, i) => {
    const label = i ? title : 'Índice del manual'
    return `<a href="#${id}"><span>${number}</span>${escape(label)}</a>`
}).join('\n')

writeFileSync(new URL('index.html', root), `<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manual de uso de Tayka GRC</title>
<!-- Edición generada desde los capítulos Markdown con lector/generar.mjs. -->
<link rel="stylesheet" href="lector/estilos.css">
<script src="lector/lectura.js" defer></script>
</head>
<body>
<a class="saltar" href="#manual">Saltar al contenido</a>
<nav class="lateral" aria-label="Capítulos">
<a class="marca" href="#cap-00">${logo}<b>Tayka</b> GRC</a>
<div class="etiqueta">Manual de uso</div>
<div id="capitulos">
${menu}
</div>
</nav>
<div class="pagina">
<div class="barra">
<div class="controles">
<button id="menu" aria-controls="capitulos" aria-expanded="false">Índice</button>
<div class="busqueda" role="search">
<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
<input type="search" aria-label="Buscar en el manual" id="consulta" autocomplete="off" placeholder="Buscar en el manual" aria-controls="resultados">
<kbd>Ctrl K</kbd>
<div id="resultados" hidden></div>
</div>
<button id="imprimir" aria-label="Imprimir capítulo" title="Imprimir capítulo">
<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 9V3h12v6M6 17H2V9h20v8h-4M6 14h12v7H6zM17 11.5h2"/></svg><span>Imprimir capítulo</span>
</button>
</div>
</div>
<main id="manual" tabindex="-1">
${articles}
</main>
</div>
<dialog aria-labelledby="detalle"><div><p id="detalle"></p><button autofocus>Cerrar</button></div><div class="lienzo"><img alt=""></div></dialog>
</body>
</html>
`)
console.log(`${chapters.length - 1} capítulos, ${targets.size - chapters.length} apartados y ${references.size} destinos de enlace verificados.`)
