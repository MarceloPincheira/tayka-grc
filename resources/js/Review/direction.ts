import type { Named, Suggestion } from './review'

export type Audit=Named & {company_id:number;company_name:string;country:string;internal:boolean;manage:boolean;can:Record<string,boolean>;starts_on:string;ends_on:string;dossiers:{id:number;created_at:string}[]}
export type Question={question:string;criterion:string;expected:string}
export type Checklist={id:number;name:string;revision:number;questions:Question[];answers:{point:number;text:string;result:string;version_id:number|null;finding_id:number|null}[]}
export type Catalog={
    frameworks:string[]
    cuts:{id:number;date:string;created_at:string;author_id:number}[]
    versions:{id:number;title:string;number:number}[]
    templates:(Named&{revision:number;framework:string;scope_id:number})[]
    lists:{id:number;template:number}[]
    reports:{id:number;template:string;cut_id:number;format:string;created_at:string}[]
    readers:(Named & { internal: boolean })[];findings:Named[];actions:Named[]
    committee:{id:number;official_at:string}[]
    scopes:{id:number;service:string;period_from:string;period_until:string}[]
}
export type Dossier={id:number;created_at:string;downloadable:boolean;index:{id:number;title:string;number:number;framework:string;edition:string;code:string;control:string;decision:number;service:string;sha256:string}[]}
export type Metric={key:string;label:string;value:number|null;unit:string;formula:string;goal:number|null;threshold:number|null;met:boolean|null;alert:boolean}
export type Scope={scope:number|null;framework:string|null;company:number;rule:string}
export type Snapshot=Scope&{
    id?:number;date:string;captured_at:string;author_id:number;partial:boolean;company_name:string;country:string
    controls:{membership:string;id:number;control_id:number;name:string;code:string;service:string;scope_id:number;framework:string;edition:string;owner:string;coverage:number;company_count:number;implemented_count:number;implemented:boolean;verified:boolean;gaps:string[];tests:{id:number;performed_on:string;measure_id:number;version_id:number}[];files:{id:number;number:number;title:string;valid_until:string}[]}[]
    risks:(Named&{score:number|null;scale:number|null;method:string;kind:string})[]
    actions:(Named&{progress:number;due_on:string})[]
    metrics?:Metric[]; suggestions?:Suggestion[]
}
type Agreement=Named&{minute:number|null;committee:number|null;action:number;owner_id:number|null;owner_position_id:number|null;text:string;due_on:string;late:boolean;progress:number;version_id:number|null;audit_id:number}
export type Follow={
    minutes:{id:number;cut_id:number;author_id:number;created_at:string;details:Record<string,string>;amendments:{id:number;author_id:number;text:string;created_at:string}[]}[]
    pending:Agreement[];closed:Agreement[]
}

export function thresholdStatus(metric: Pick<Metric, 'value' | 'alert'>) {
    if (metric.value === null) return 'Sin medición'
    return metric.alert ? 'Alerta' : 'Dentro del umbral'
}

export function actionProgressNote(snapshot: Pick<Snapshot, 'id'>) {
    return snapshot.id
        ? 'El avance de las acciones refleja su estado al guardar el corte.'
        : 'El avance de las acciones corresponde al momento de la consulta. Para conocer el avance en la fecha elegida, abre el corte guardado ese día.'
}

export function scopeSignature(s:Snapshot){
    const coverage = s.controls.map(c=>JSON.stringify([c.control_id,c.framework,c.edition,c.service,c.company_count,c.membership])).sort()
    return JSON.stringify([s.company,s.framework,s.rule,s.partial,coverage])
}
