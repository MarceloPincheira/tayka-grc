import MarkdownIt, { type Token } from 'markdown-it'
import { h, type VNode } from 'vue'

const parser = new MarkdownIt({ html: false, linkify: false, maxNesting: 20 })
    .disable(['autolink', 'link', 'image', 'reference'])

const elements: Record<string, string> = {
    h1: 'font-display text-2xl font-bold leading-8',
    h2: 'mt-5 font-display text-lg font-bold leading-7 first:mt-0',
    h3: 'mt-4 font-display text-base font-bold first:mt-0',
    h4: 'font-bold', h5: 'font-bold', h6: 'font-bold',
    p: '', strong: '', em: '', s: '',
    ul: 'list-disc space-y-1 pl-6', ol: 'list-decimal space-y-1 pl-6', li: 'space-y-1',
    blockquote: 'border-l-4 border-brand bg-soft px-4 py-2',
    table: 'w-full text-left text-sm', thead: '', tbody: '', tr: '',
    th: 'min-w-28 border border-line bg-soft px-3 py-2 font-semibold text-ink',
    td: 'min-w-24 border border-line px-3 py-2 align-top',
}

function plainText(source: string) {
    return h('div', [
        h('p', { class: 'mb-3 text-sm text-muted' }, 'Por la complejidad del formato se muestra el texto original.'),
        h('pre', { class: 'whitespace-pre-wrap wrap-anywhere font-mono text-sm' }, source),
    ])
}

// Solo se crean nodos de la lista permitida. El contenido siempre se pasa como texto a Vue.
export function markdownPreview(source: string): VNode {
    return formattedDocument(source) ?? plainText(source)
}

export function formattedDocument(source: string): VNode | null {
    if (source.split('\n', 5001).length > 5000) return null

    const root: (VNode | string)[] = []
    const stack = [root]
    let remaining = 20000
    function append(tokens: Token[]): boolean {
        for (const token of tokens) {
            if (--remaining < 0 || token.level >= 19) return false
            if (token.hidden) continue
            const parent = stack[stack.length - 1]
            if (token.type === 'inline') {
                if (!append(token.children ?? [])) return false
            } else if (token.nesting) {
                if (!Object.hasOwn(elements, token.tag)) return false
                if (token.nesting === -1) {
                    stack.pop()
                    continue
                }
                const children: (VNode | string)[] = []
                const attributes = {
                    class: elements[token.tag],
                    start: token.tag === 'ol' ? token.attrGet('start') : null,
                    scope: token.tag === 'th' ? 'col' : null,
                }
                const node = h(token.tag, attributes, children)
                parent.push(token.tag === 'table' ? h('div', {
                    class: 'overflow-x-auto rounded-lg border border-line', tabindex: 0,
                    role: 'group', 'aria-label': 'Tabla del documento',
                }, [node]) : node)
                stack.push(children)
            } else if (token.type === 'code_block' || token.type === 'fence') {
                const language = token.info.trim().match(/^[\w.+-]{1,40}(?=\s|$)/)?.[0]
                const code = h('code', language ? { class: 'language-' + language } : null, token.content.replace(/\n$/, ''))
                parent.push(h('pre', { class: 'overflow-x-auto rounded-lg bg-soft p-3' }, [code]))
            } else if (token.type === 'code_inline') {
                parent.push(h('code', { class: 'rounded bg-soft px-1' }, token.content))
            } else if (token.type === 'hr') {
                parent.push(h('hr', { class: 'border-line' }))
            } else if (token.type === 'hardbreak' || token.type === 'softbreak') {
                parent.push(h('br'))
            } else {
                parent.push(token.content)
            }
        }
        return true
    }
    if (!append(parser.parse(source, { tableCellBudget: 1000 }))) return null
    return h('div', { class: 'space-y-3 wrap-anywhere text-sm leading-6 text-ink' }, root)
}
