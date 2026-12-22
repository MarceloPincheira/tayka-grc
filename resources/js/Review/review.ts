import { diffArrays } from 'diff'
import { ref } from 'vue'

export function evolution(left: number | null, right: number | null, oldMethod: string, newMethod: string) {
    return left == null || right == null || oldMethod !== newMethod ? null : Math.round((right - left) * 100) / 100
}

type Difference = { section: string; before: string | null; after: string | null; oldLine: number; newLine: number }
export function compareLines(before: string, after: string) {
    const rows: Difference[] = []
    const changes = diffArrays(before.split('\n'), after.split('\n'), { maxEditLength: 3000 })
    if (!changes) return [{section:'Cotejo completo por volumen',before,after,oldLine:1,newLine:1}]
    let section = 'Inicio', oldLine = 1, newLine = 1
    const locate = (line: string) => {
        const heading = line.match(/^#{1,6}\s+(.+)/)
        if (heading) section = heading[1]
    }
    for (let i=0;i<changes.length;i++) {
        const change = changes[i]
        if (!change.added && !change.removed) {
            change.value.forEach(locate)
            oldLine += change.value.length
            newLine += change.value.length
            continue
        }
        const removed = change.removed ? change.value : []
        const added = change.added ? change.value : changes[i+1]?.added ? changes[++i].value : []
        for(let j=0;j<Math.max(removed.length,added.length);j++) {
            locate(added[j] ?? removed[j])
            rows.push({section,before:removed[j]??null,after:added[j]??null,oldLine,newLine})
            if(removed[j]!=null) oldLine++
            if(added[j]!=null) newLine++
        }
    }
    return rows
}

export function useReview() {
    const error = ref(''), busy = ref(false), status = ref('')
    async function request<T>(url: string, data?: object): Promise<T> {
        const token = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1]
        const headers = new Headers({Accept:'application/json','X-XSRF-TOKEN':decodeURIComponent(token ?? '')})
        if(data && !(data instanceof FormData)) headers.set('Content-Type','application/json')
        const response = await fetch(url,{headers,cache:'no-store',method:data?'POST':'GET',body:data instanceof FormData?data:JSON.stringify(data)})
        if(!response.ok || response.redirected) {
            const validation= response.status===422 ? await response.json().catch(()=>null):null
            throw new Error(response.status===409?'El registro ya cambió. Vuelve a consultarlo antes de continuar.': response.status===403?'No tienes acceso vigente a la operación o sus fuentes.': validation?.errors?Object.values(validation.errors).flat().join(' '):'No se pudo completar la operación. Revisa los datos y los permisos.')
        }
        return response.json()
    }
    async function run(task:()=>Promise<void>) {
        if(busy.value)return
        busy.value=true
        error.value=status.value=''
        try { await task() } catch(e) { error.value=e instanceof Error?e.message:'No se pudo guardar.' }
        finally {busy.value=false}
    }
    return {error,busy,status,request,run}
}

export type Suggestion = {id:number; text:string; sources:{type:string;id:number;fragment:string}[]; accepted:boolean|null; decision:string|null; unsupported:boolean}
export type Named = {id:number;name:string}
