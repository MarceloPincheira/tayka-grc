export type Name = { id:number; name:string }
export type Company = Name & {country:string}
export type Period = {period_from:string; period_until:string}
export type Scope = Period & {
    id:number; service:string; company_id:number; processes:string; stakeholders:string; needs:string
    declaration_id?:number|null; cis_edition:string|null; cis_group:number|null; extension_role?:string|null
}
export const framework = {requirement:'ISO 27001 · Requisito',annex:'ISO 27001 · Anexo A',cis:'CIS Controls'}
export type Edition = Name & {
    code:string; control_id:number; framework:keyof typeof framework; edition:string; guidance:string|null
    iso:boolean; section:string|null
}
export type IsoReference = {
    code:string; name:string; framework:'requirement'|'annex'; edition:string; section:string
    statement:string; page:number; end_page:number
    guide_title:string|null; purpose:string|null; guidance:string|null; additional:string|null
    guide_page:number|null; guide_end_page:number|null
}
export type Attachment = {id:number; title:string; number:number}
export type Assessment = {
    owner:string|null; owner_position_id:number|null; implemented:boolean; current_level:number|null; target_level:number|null
    projected_level:number|null; projected_reason:string|null; target_reason:string|null
    measure:string|null; justification:string
}
export type Cell = Omit<Assessment, 'projected_level' | 'projected_reason' | 'target_reason'> & Scope & Omit<Edition, 'section'> & {
    scope_id:number; edition_id:number; country:string; company:string; applicable:boolean; verified:boolean; editable:boolean
    testable?:boolean; reusable?:boolean; assignable?:boolean; requestable:boolean; review_on:string; documents:(Attachment & Period & {available_today:boolean})[]
    evidence_summary:{approved:number; required:number}
    risks:Name[]
    open_requests:Pick<EvidenceItem, 'id' | 'title' | 'status' | 'due_on'>[]
    topics:{id:number; title:string; resolved_at:string; status:string; actions:{id:number; name:string; progress:number; due_on:string}[]}[]
    history:(Assessment & {id:number; version_id:number|null; document_version_id:number|null; document_previewable:boolean; created_at:string; edition:string})[]
}
export type LegalCell = Pick<Cell,'id'|'code'|'name'|'country'|'company'|'company_id'|'period_from'|'period_until'|'service'|'owner_position_id'> & {
    documents: Cell['documents']; openable: boolean; writable: boolean
}
export type Row = Name & {
    code:string; cells:Cell[]; coverage:number|null; implemented_count:number; company_count:number; verified:boolean
}
export const resultNames = {pass:'Conformidad',fail:'Fallo',exception:'Excepción',untested:'Sin evaluar'}
export const legalStatus = {pending:'Pendiente',partial:'Parcial',compliant:'Cumplida',non_compliant:'Incumplida'}
export type Legal = { id:number; decision_id:number|null; company_id?:number; company_ids?:number[]; company?:string; country?:string; regulation:string; article:string; duty:string; owner_position_id:number|null
    owner:string; status:keyof typeof legalStatus; version_id:number|null; valid_from:string; valid_until:string }
export type GroupDeclaration = {
    id:number; version:number; group_name:string; statement:string; created_at:string; companies:Company[]
    requested_at:string|null; certificate_reference:string|null; certifier:string|null
    certified_on:string|null; valid_until:string|null; current:boolean
}
export type FrameworkAccess = Record<'view'|'catalog'|'import'|'map'|'scope'|'declaration'|'request'|'certify', boolean>
export type Controls = {
    frameworkAccess: FrameworkAccess
    benchmarkAccess: Record<'view'|'record'|'import',boolean>
    evidenceWork:Pick<Evidence, 'items' | 'decisions' | 'positions' | 'staffed'>
    partial?: boolean
    measures: import('./Measures/controlMeasures').ControlMeasure[]
    measureOptions: Pick<import('./Measures/controlMeasures').ControlMeasure,
        'id' | 'name' | 'owner' | 'procedure' | 'interval_days' | 'first_due_on'>[]
    declarations:GroupDeclaration[]
    decidedScopes:Record<number,number[]>
    corporateName?:string|null
    company_id?:number; manage:boolean; today:string; companies:Company[]; scopes:Scope[]; matrix:Row[]; positions:Name[]; staffed:Record<number,number[]>
    legalCells: Omit<LegalCell,'documents'|'openable'|'writable'>[]; legalEditable: number[]; legalDefaults:number[]; legalCompanies:number[]; editions:Edition[]; obligations:Legal[]; policies:Attachment[]
    evidence:(Attachment & Period & {company_id:number; control_id:number; service:string; valid_until:string})[]
    links:{id:number; control_id:number; equivalent_id:number}[]; assets:(Name & {company_id:number; recordable:boolean})[]
    benchmarks:{id:number; asset_id:number; profile:string; technology:string; version:string; tested_on:string; source:string; result:keyof typeof resultNames}[]
    maturity:{radar:{decision_id:number; label:string; current:number; target:number; gap:number; reason:string; version_id:number|null}[]; average:number|null; unrated:number; unrated_controls:string[]}
    cis:{label:string; selected:string[]; excluded:string[]; progress:number|null}[]
    filters:{company_id?:number; control_id?:number; date?:string; country?:string; scope_id?:number}
    can_risk:boolean; can_committee:boolean
}
export const stateNames = {
    draft:'Borrador',review:'En revisión',approved:'Aprobada',observed:'Observada',published:'Publicada',obsolete:'Obsoleta',open:'Pendiente',
}
export const eventNames = {promise:'Compromiso',extension:'Prórroga',follow:'Gestión',escalate:'Escalamiento'}
export const documentKinds = {policy:'Política',procedure:'Procedimiento',annex:'Anexo'}
export const pauseReasons = {
    legacy:'Falta identificar a la persona que autorizó la serie.',
    permission:'La persona que programó la serie ya no tiene los permisos necesarios.',
    owner:'El cargo responsable necesita un titular habilitado en cada empresa.',
    manual:'El oficial pausó esta serie.',
}
export type EvidenceSchedule = {
    id:number; title:string; owner_position_id:number|null; owner:string; creator:string|null; next_start:string
    interval_days:number; paused_reason:keyof typeof pauseReasons|null; decision_ids:number[]
}
export type DocumentUse = {
    scope_id:number; control_id:number; company_id:number; company:string; service:string; code:string; name:string
    assessed_on:string; period_from:string; period_until:string
}
export type DocumentVersion = Attachment & {
    sgsi_group_name:string|null
    author_name:string|null; approver_name:string|null; reviewed_at:string|null
    mime:string; transcribed:boolean; previewable:boolean; source_note:string|null; organization_wide:boolean; superseded:boolean
    document_id:number; kind:keyof typeof documentKinds; status:keyof typeof stateNames; current:boolean; can_manage:boolean; can_approve:boolean
    can_update:boolean; can_submit:boolean; can_review:boolean; can_publish:boolean; can_obsolete:boolean; can_upload:boolean
    can_file:boolean; can_download:boolean; can_export:boolean; can_readers:boolean; can_external:boolean; can_schedule:boolean
    can_history:boolean; can_compare:boolean; can_transcribe:boolean
    valid_from:string; valid_until:string|null; company_id:number; created_at:string; published_at:string|null; obsolete_at:string|null; damaged_at:string|null
    comment:string|null; target_company_id:number|null; position_id:number|null; area_id:number|null; reading_days:number|null; confirmation:boolean
}
export type EvidenceItem = Period & {
    iso_evidence?:boolean;
    control_url:string|null; control_name:string|null; is_mine:boolean
    company_id:number; owner_position_id:number|null; can_assign:boolean
    id:number; schedule_id:number; decision_id:number; company:string; service:string; code:string; title:string; owner:string; status:keyof typeof stateNames
    due_on:string; original_due_on:string; late:boolean; can_submit:boolean; can_follow:boolean; can_review:boolean; versions:(DocumentVersion & {valid_until:string})[]
    events:{id:number; note:string; kind:keyof typeof eventNames; can_decide:boolean; date:string|null; created_at:string; approved:boolean|null; comment:string|null}[]
}
export type RequestScope = Period & {
    id: number; label: string; control_label: string; scope_label: string
    company_id: number; control_id: number; scope_id: number
}
export type Evidence = {
    schedules:EvidenceSchedule[]; staffed:Record<number,number[]>
    can_create:boolean; creationCompanies:(Name & {can_upload:boolean; can_readers:boolean})[]
    manage:boolean; officer:boolean; companies:Name[]; users:Name[]; people:Name[]; areas:Name[]; positions:Name[]; roles:string[]
    rules:{company_id:number; extension_role:string; segregation:boolean}[]; scopes:Scope[]; today:string
    items:EvidenceItem[]; decisions:RequestScope[]; versions:DocumentVersion[]
    readers:Record<number,{user_id:number; granted_at:string}[]>
    documentUses: Record<number,DocumentUse[]>
    readings:(Attachment & {can_file:boolean; can_download:boolean; can_export:boolean; document_id:number; sgsi_group_name:string|null; mime:string; transcribed:boolean; previewable:boolean; organization_wide:boolean; kind:keyof typeof documentKinds; valid_from:string; valid_until:string|null; due_on:string|null; read_on:string|null})[]
    pending:Record<number,(Name & {due_on:string})[]>
    history:Record<number,{id:number; person:string|null; reader:string|null; read_on:string; proof:string|null}[]>
}
export function sharedPeriod(scopes: Period[]) {
    if (!scopes.length) return
    const start = scopes.reduce((day, s) => day > s.period_from ? day : s.period_from, scopes[0].period_from)
    const end = scopes.reduce((day, s) => day < s.period_until ? day : s.period_until, scopes[0].period_until)
    return { start, end, overlaps: start <= end }
}
export const nameFor = (options:Name[],id:number) => options.find(item=>item.id===id)?.name ?? '#'+id
export const matches = (label:string,search:string) => {
    const clean=(value:string)=>value.normalize('NFD').replace(/\p{M}/gu,'').toLowerCase().trim()
    return clean(label).includes(clean(search))
}

export type IsoGroup = 'all' | IsoReference['framework']
export function isoEntries(editions:Edition[], group:IsoGroup, section:string, search:string) {
    const code = search.trim().toUpperCase()
    const order = new Intl.Collator('es', { numeric: true })
    const entries = editions.filter(item => item.iso && (group === 'all' || item.framework === group)
        && (!section || item.section === section) && matches(item.code+' '+item.name, search))
    const exact = entries.filter(item => item.code.toUpperCase() === code
        || (group === 'annex' && item.code.toUpperCase() === 'A.'+code))
    return (exact.length ? exact : entries).sort((a,b) => order.compare(a.code, b.code))
}

type IsoBlock = { text:string } | { items:{ marker:string; text:string }[] }
/** Conserva los marcadores originales de las listas y trata todo el contenido como texto. */
export function isoBlocks(source:string):IsoBlock[] {
    const blocks:IsoBlock[] = []
    for (const paragraph of source.replaceAll('\r', '').split(/\n\s*\n/)) {
        let current:IsoBlock | undefined
        for (const raw of paragraph.split('\n')) {
            const line = raw.trim()
            if (!line) continue
            const item = line.match(/^([a-zA-Z]\)|\d+\)|[–—•●▪◦-])\s+(.+)$/)
            if (item) {
                if (!current || !('items' in current)) {
                    current = { items: [] }
                    blocks.push(current)
                }
                current.items.push({ marker:item[1], text:item[2] })
            } else if (current && 'items' in current) {
                current.items[current.items.length - 1].text += ' ' + line
            } else if (current) {
                current.text += '\n' + line
            } else {
                current = { text:line }
                blocks.push(current)
            }
        }
    }
    return blocks
}
