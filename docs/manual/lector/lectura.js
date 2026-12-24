const chapters = [...document.querySelectorAll('article')]
const navigation = document.querySelector('.lateral')
const links = [...document.querySelectorAll('#capitulos a')]
const menu = document.getElementById('menu')
const query = document.getElementById('consulta')
const results = document.getElementById('resultados')
const dialog = document.querySelector('dialog')
const preview = dialog.querySelector('img')
if (/Mac|iPhone|iPad/.test(navigator.platform)) document.querySelector('kbd').textContent = '⌘ K'

function toggleMenu(open) {
    navigation.classList.toggle('abierto', open)
    menu.setAttribute('aria-expanded', String(open))
    if (open) links.find(a => a.hasAttribute('aria-current')).focus()
}

function showChapter() {
    let id
    try { id = decodeURIComponent(location.hash.slice(1)) } catch { id = '' }
    if (id === 'manual' && chapters.some(c => c.hidden)) return
    const target = document.getElementById(id)
    const chapter = target?.closest('article') ?? chapters[0]
    for (const article of chapters) article.hidden = article !== chapter
    for (const link of links) {
        if (link.hash === '#' + chapter.id) link.setAttribute('aria-current', 'page')
        else link.removeAttribute('aria-current')
    }
    toggleMenu(false)
    results.hidden = true
    const heading = chapter.querySelector('h1')
    document.title = heading.textContent + ' · Tayka GRC'
    if (id) (target?.matches('h2') ? target : heading).focus({ preventScroll: true })
    if (target?.matches('h2')) target.scrollIntoView()
    else window.scrollTo(0, 0)
}

window.addEventListener('hashchange', showChapter)
menu.addEventListener('click', () => toggleMenu(!navigation.classList.contains('abierto')))
document.getElementById('imprimir').addEventListener('click', () => window.print())
showChapter()

const normalize = s => s.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '')
const topics = chapters.flatMap(article => {
    const title = article.querySelector('h1').textContent
    return [...article.querySelectorAll('section')].map(section => {
        const heading = section.querySelector('h2')
        const text = section.textContent.trim().slice(heading.textContent.length).trim().replace(/\s+/g, ' ')
        return { title, heading, text, content: normalize(heading.textContent + ' ' + text) }
    })
})

function search() {
    const terms = normalize(query.value.trim()).split(/\s+/)
    results.replaceChildren()
    results.hidden = !terms[0]
    if (results.hidden) return
    const matches = topics.filter(t => terms.every(term => t.content.includes(term)))
    const rank = t => terms.filter(term => normalize(t.heading.textContent).includes(term)).length
    matches.sort((a, b) => rank(b) - rank(a))
    const count = document.createElement('p')
    count.role = 'status'
    count.textContent = matches.length ? 'Apartados encontrados · ' + matches.length : 'Sin resultados. Prueba otra palabra.'
    results.append(count)
    for (const { title, heading, text } of matches) {
        const link = document.createElement('a')
        link.href = '#' + heading.id
        const source = document.createElement('small')
        source.textContent = title
        const snippet = document.createElement('span')
        const start = Math.max(0, normalize(text).indexOf(terms[0]) - 42)
        snippet.textContent = (start ? '…' : '') + text.slice(start, start + 145) + (text.length > start + 145 ? '…' : '')
        link.append(source, heading.textContent, snippet)
        results.append(link)
    }
}

query.addEventListener('input', search)
query.addEventListener('focus', search)
query.addEventListener('click', search)
document.addEventListener('keydown', event => {
    if (dialog.open) return
    if (event.key === 'Escape') {
        if (navigation.classList.contains('abierto')) {
            toggleMenu(false)
            menu.focus()
        } else if (!results.hidden) {
            query.focus()
            results.hidden = true
        }
    } else if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        toggleMenu(false)
        query.focus()
        query.select()
    } else if (event.target === query && !results.hidden) {
        const first = results.querySelector('a')
        if (event.key === 'Enter') first?.click()
        if (event.key === 'ArrowDown') first?.focus()
    }
})
document.addEventListener('focusin', event => {
    if (!event.target.closest('.busqueda')) results.hidden = true
    if (!event.target.closest('.lateral, #menu')) toggleMenu(false)
})
document.addEventListener('click', event => {
    const link = event.target.closest('a')
    if (!event.target.closest('.busqueda') || link) results.hidden = true
    if (!event.target.closest('.lateral, #menu') || link) toggleMenu(false)
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
    if (link.matches('.ampliar') && dialog.showModal) {
        event.preventDefault()
        preview.src = link.href
        preview.alt = link.querySelector('img').alt
        document.getElementById('detalle').textContent = preview.alt
        dialog.showModal()
        preview.parentElement.scrollTo(0, 0)
    } else if (link.hash && link.href === location.href) {
        event.preventDefault()
        showChapter()
    }
})
dialog.querySelector('button').addEventListener('click', () => dialog.close())
dialog.addEventListener('click', event => {
    if (event.target === dialog) dialog.close()
})
