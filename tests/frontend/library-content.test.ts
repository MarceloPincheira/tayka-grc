import { expect, it } from 'vitest'
import { availability, mayTranscribe, formatName } from '../../resources/js/Pages/Compliance/Documents/libraryContent'

const file = { previewable: false, transcribed: false, damaged_at: null, can_manage: true, mime: 'application/pdf' }

it('distingue la disponibilidad de la edición seleccionada y prioriza los daños', () => {
    expect(availability(file)).toBe('file')
    expect(availability({ ...file, transcribed: true })).toBe('transcribed')
    expect(availability({ ...file, previewable: true })).toBe('direct')
    expect(availability({ ...file, transcribed: true, damaged_at: '2027-05-15' })).toBe('damaged')
})

it('ofrece transcribir únicamente un Word o PDF intacto sin extracción y con permiso', () => {
    const docx = { ...file, mime: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' }
    expect(formatName(docx.mime)).toBe('Word')
    expect(mayTranscribe(docx)).toBe(true)
    expect(mayTranscribe(file)).toBe(true)
    for (const change of [{ can_manage: false }, { transcribed: true }, { damaged_at: '2027-05-15' }, { mime: 'image/png' }]) {
        expect(mayTranscribe({ ...file, ...change })).toBe(false)
    }
})

it('respeta la delegación de transcripción y los límites de acceso al archivo', () => {
    expect(mayTranscribe({ ...file, can_manage: false, can_transcribe: true })).toBe(true)
    expect(availability({ ...file, previewable: true, can_file: false, can_download: false })).toBe('restricted')
})
