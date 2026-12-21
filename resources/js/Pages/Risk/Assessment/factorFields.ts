import type { RiskFactors } from '../../../Design/guidedRisk'

type Field = {
    key: Exclude<keyof RiskFactors, 'control_type'>
    label: string
    options: string[]
    binary?: boolean
}
const yesNo = ['No', 'Sí']
const protection = ['Muy deficiente', 'Deficiente', 'Insuficiente', 'Mejorable', 'Adecuada']
export const dimensions: Field[] = [
    { key: 'confidentiality', label: 'Confidencialidad', options: ['Pública', 'Uso interno', 'Acceso limitado', 'Restringida', 'Estrictamente confidencial'] },
    { key: 'integrity', label: 'Integridad', options: ['Cambio sin consecuencias', 'Corrección sencilla', 'Daño relevante', 'Daño grave', 'Pérdida irreversible'] },
    { key: 'availability', label: 'Disponibilidad', options: ['Tolera más de 6 meses', 'De 1 a 6 meses', 'De 1 semana a 1 mes', 'De 1 a 7 días', 'Menos de 24 horas'] },
]
export const exposure: Field[] = [
    { key: 'threat', label: 'Frecuencia de la amenaza', options: ['Cada 2 años o más', 'Cada 6 a 24 meses', 'Cada 3 a 6 meses', 'Cada menos de 3 meses'] },
    { key: 'vulnerability', label: 'Probabilidad de explotación', options: ['Menos del 25 %', '25 a menos del 50 %', '50 a menos del 75 %', '75 % o más'] },
]
export const process: Field[] = [
    { key: 'exposure', label: '¿La actividad expone directamente al proceso al riesgo?', options: yesNo, binary: true },
    { key: 'frequent', label: '¿Se realiza al menos una vez al mes?', options: yesNo, binary: true },
    { key: 'participation', label: '¿Participa al menos el 10 % del personal?', options: yesNo, binary: true },
    { key: 'incidents', label: '¿Hubo incidentes propios en 5 años o en organizaciones similares durante el último año?', options: yesNo, binary: true },
    { key: 'severity', label: 'Impacto en la operación, las finanzas, el cumplimiento o la reputación', options: ['Insignificante', 'Menor', 'Moderado', 'Mayor', 'Catastrófico'] },
]
export const effectiveness: Field[] = [
    { key: 'application', label: 'Aplicación del control', options: protection },
    { key: 'monitoring', label: 'Frecuencia y seguimiento', options: protection },
    { key: 'responsibility', label: 'Responsabilidad definida', options: protection },
    { key: 'prevention', label: 'Prevención', options: protection },
    { key: 'documentation', label: 'Documentación y evidencia', options: protection },
]
export const protectionTypes = { specific: 'Específico', general: 'Genérico', none: 'Sin controles' }
