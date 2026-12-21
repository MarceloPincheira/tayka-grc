import { Node, ResizableNodeView, type JSONContent } from '@tiptap/core'
import { NodeSelection, TextSelection, type EditorState } from '@tiptap/pm/state'

const maxBytes = 1024 * 1024
const maxSide = 2048
export const minImageWidth = 40
export const maxImageWidth = 640

export function imageWidth(value: number) {
    return Math.max(minImageWidth, Math.min(maxImageWidth, Math.round(value)))
}

// Solo el PNG integrado puede llegar al atributo src, incluso al abrir una revisión.
export function imageSource(value: unknown) {
    return typeof value === 'string' && /^data:image\/png;base64,iVBORw0KGgo[A-Za-z\d+/]*={0,2}$/.test(value) ? value : null
}

export function imageFileError(file: File) {
    if (!['image/png', 'image/jpeg'].includes(file.type)) return 'Elige una imagen PNG o JPEG.'
    if (!file.size || file.size > maxBytes) return 'Elige una imagen de hasta 1 MiB.'
}

export async function localImage(file: File): Promise<JSONContent> {
    const error = imageFileError(file)
    if (error) throw new Error(error)

    const bitmap = await createImageBitmap(file).catch(() => { throw new Error('No se pudo abrir la imagen.') })
    try {
        if (Math.max(bitmap.width, bitmap.height) > maxSide) throw new Error('La imagen debe medir hasta 2048 px por lado.')
        // Rasteriza y descarta los metadatos de origen antes de enviar el contenido.
        const canvas = document.createElement('canvas')
        canvas.width = bitmap.width
        canvas.height = bitmap.height
        const context = canvas.getContext('2d')
        if (!context) throw new Error('No se pudo preparar la imagen.')
        context.drawImage(bitmap, 0, 0)
        const src = imageSource(canvas.toDataURL('image/png'))
        if (!src || src.length > 22 + 4 * Math.ceil(maxBytes / 3)) {
            throw new Error('La copia PNG supera 1 MiB. Reduce la resolución e inténtalo de nuevo.')
        }
        return {
            type: 'image',
            attrs: { src, width: imageWidth(Math.min(320, bitmap.width)), alt: 'Imagen del documento', align: 'center' },
        }
    } finally {
        bitmap.close()
    }
}

export function insertImage(state: EditorState, data: JSONContent, position?: number) {
    const tr = state.tr
    if (position !== undefined) tr.setSelection(TextSelection.near(tr.doc.resolve(Math.min(position, tr.doc.content.size))))
    if (tr.selection.$from.depth > 1 || tr.selection.$to.depth > 1) {
        throw new Error('Coloca la imagen en un párrafo fuera de tablas y listas.')
    }
    const node = state.schema.nodeFromJSON(data)
    tr.replaceSelectionWith(node, false)
    if (tr.doc.lastChild === node) tr.insert(tr.doc.content.size, state.schema.node('paragraph'))
    tr.doc.forEach((child, pos) => {
        if (child === node) tr.setSelection(NodeSelection.create(tr.doc, pos))
    })
    return tr.scrollIntoView()
}

export function selectedImage({ selection }: EditorState) {
    return selection instanceof NodeSelection && selection.node.type.name === 'image' ? selection.node.attrs : null
}

export function moveImage(state: EditorState, direction: -1 | 1) {
    const { selection, doc } = state
    if (!(selection instanceof NodeSelection) || selection.node.type.name !== 'image' || selection.$from.depth) return null
    const neighbor = direction < 0 ? selection.$from.nodeBefore : selection.$to.nodeAfter
    if (!neighbor) return null
    const position = selection.from + direction * neighbor.nodeSize
    const tr = state.tr.delete(selection.from, selection.to).insert(position, selection.node)
    return tr.setSelection(NodeSelection.create(tr.doc, position)).scrollIntoView()
}

export const RichImage = Node.create({
    name: 'image',
    group: 'block',
    draggable: true,
    atom: true,
    addAttributes: () => ({
        src: { default: null }, alt: { default: '' }, width: { default: 320 }, align: { default: 'center' },
    }),
    renderHTML({ node }) {
        return ['img', { src: imageSource(node.attrs.src), alt: node.attrs.alt, width: imageWidth(node.attrs.width) }]
    },
    addNodeView() {
        return ({ editor, node, getPos }) => {
            const image = document.createElement('img')
            const view = new ResizableNodeView({
                node, editor, getPos, element: image,
                options: {
                    min: { width: minImageWidth }, max: { width: maxImageWidth }, preserveAspectRatio: true,
                    directions: editor.options.editable ? ['bottom-left', 'bottom-right'] : [],
                },
                onCommit: width => {
                    if (!editor.isEditable) return
                    const pos = getPos()
                    if (pos !== undefined) editor.chain().setNodeSelection(pos)
                        .updateAttributes('image', { width: imageWidth(width) }).setNodeSelection(pos).run()
                },
                onUpdate: updated => {
                    render(updated.attrs)
                    return true
                },
            })
            function render(attrs: typeof node.attrs) {
                const src = imageSource(attrs.src)
                if (!src) image.removeAttribute('src')
                else if (src !== image.getAttribute('src')) image.src = src
                image.alt = attrs.alt
                image.style.width = imageWidth(attrs.width) + 'px'
                image.style.height = 'auto'
                view.dom.style.justifyContent = attrs.align === 'right' ? 'flex-end' : attrs.align === 'left' ? 'flex-start' : 'center'
            }
            render(node.attrs)
            return view
        }
    },
})
