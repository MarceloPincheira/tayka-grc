function backdrop(event: MouseEvent) {
    const dialog = event.target
    if (!(dialog instanceof HTMLDialogElement) || !dialog.open) return
    const { left, right, top, bottom } = dialog.getBoundingClientRect()
    if (event.clientX < left || event.clientX >= right || event.clientY < top || event.clientY >= bottom) {
        return dialog
    }
}

export function enableDialogBackdrop() {
    let pressed: HTMLDialogElement | undefined
    document.addEventListener('pointerdown', event => {
        pressed = event.isPrimary && event.button === 0 ? backdrop(event) : undefined
    }, true)
    document.addEventListener('pointercancel', () => { pressed = undefined }, true)
    document.addEventListener('click', event => {
        const dialog = pressed
        pressed = undefined
        if (!dialog || event.detail === 0 || backdrop(event) !== dialog) return

        // Esperar al clic evita activar el contenido que queda debajo al cerrar.
        event.preventDefault()
        event.stopPropagation()
        if (typeof dialog.requestClose === 'function') dialog.requestClose()
        else if (dialog.dispatchEvent(new Event('cancel', { cancelable: true }))) dialog.close()
    }, true)
}
