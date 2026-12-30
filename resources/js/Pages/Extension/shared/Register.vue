<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, Plus, Pencil } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import PageTitle from '../../Workspace/Shared/PageTitle.vue'
import Input from './Input.vue'
import Command from './Command.vue'
import { registerPage } from './rules'
import { shortDate, type RegisterProps, type Summary } from './types'

const props = defineProps<{
    book: RegisterProps<Summary>
    path: string
    title: string
    description: string
    create: string
    save: string
    revisable?: boolean
}>()
const form = ref(false)
const editor = ref<HTMLElement>()
const trigger = ref<HTMLElement>()
const active = computed(() => props.book.detail)
const company = ref(active.value?.company_id ?? 0)
const pageUrl = (page: number) => registerPage(props.path, page, props.book.year)
const back = computed(() => pageUrl(props.book.page))
async function edit(event: MouseEvent) {
    trigger.value = event.currentTarget as HTMLElement
    company.value = active.value?.company_id ?? 0
    form.value = true
    await nextTick()
    editor.value?.querySelector<HTMLElement>('select,input:not([type=hidden])')?.focus()
}
async function cancel() {
    form.value = false
    await nextTick()
    document.getElementById(trigger.value?.id ?? '')?.focus()
}
</script>

<template>
    <PageTitle :title="title" :description="description">
        <TButton v-if="!active && !form && book.companies.length" id="nuevo-registro" @click="edit">
            <template #icon><Plus /></template>
            {{ create }}
        </TButton>
        <Link v-if="active" class="inline-flex items-center gap-2 font-semibold text-brand" :href="back">
            <ArrowLeft aria-hidden="true" :size="16" />
            Volver al listado
        </Link>
    </PageTitle>
    <div class="grid min-w-0 gap-5 wrap-anywhere">
        <section v-if="form" ref="editor" class="ds-panel min-w-0">
            <h2 class="ds-title">{{ active ? 'Nueva versión' : create }}</h2>
            <Command
                :target="active ? path + '/' + active.id + '/versiones' : path"
                :version="active?.version"
                :submit="save"
                cancel
                @cancel="cancel"
            >
                <template v-if="active">
                    <input type="hidden" name="company_id" :value="active.company_id" />
                    <p class="col-span-full text-sm text-muted">
                        {{ active.company }} · Se conservará la versión {{ active.version }}.
                    </p>
                </template>
                <Input
                    v-else
                    label="Empresa"
                    name="company_id"
                    type="select"
                    :values="book.companies"
                    @change="company = Number($event)"
                />
                <Input label="Nombre" name="name" :initial="active?.name" />
                <Input
                    label="Cargo responsable"
                    name="owner_position_id"
                    type="select"
                    :values="book.positions"
                    :initial="active?.owner_position_id"
                />
                <div :key="company" class="contents">
                    <slot name="form" :sources="book.sources[company] ?? {}" :company="company" />
                </div>
            </Command>
        </section>
        <template v-else-if="active">
            <section class="ds-panel flex min-w-0 flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm text-muted">{{ active.company }} · {{ active.owner }}</p>
                    <h2 class="ds-title">{{ active.name }}</h2>
                    <p class="text-sm text-muted">Registro {{ active.id }} · Versión {{ active.version }}</p>
                </div>
                <TButton v-if="book.manage && revisable" id="nueva-version" variant="secondary" @click="edit">
                    <template #icon><Pencil /></template>
                    Nueva versión
                </TButton>
            </section>
            <slot />
        </template>
        <template v-else>
            <slot name="summary" />
            <section class="ds-panel min-w-0">
                <h2 class="ds-title">Registros disponibles</h2>
                <div v-if="!book.records.length && book.page > 1" class="mt-4 grid gap-2 rounded-lg bg-soft p-5">
                    <p class="font-semibold">Esta página no tiene registros.</p>
                    <Link class="font-medium text-brand hover:underline" :href="pageUrl(1)">Volver a la primera página</Link>
                </div>
                <div v-else-if="!book.records.length" class="mt-4 rounded-lg bg-soft p-5">
                    <p class="font-semibold">Sin registros en este alcance</p>
                    <p v-if="book.companies.length" class="ds-description">Usa «{{ create }}» para agregar el primero.</p>
                    <Link v-else class="font-medium text-brand hover:underline" href="/accesos">Consultar mis permisos</Link>
                </div>
                <ul class="divide-y divide-line">
                    <li v-for="row in book.records" :key="row.id">
                        <Link
                            :href="back + '&id=' + row.id"
                            class="flex flex-wrap items-center justify-between gap-3 rounded-lg py-4 hover:bg-soft"
                        >
                            <span class="grid gap-1">
                                <strong class="text-brand">{{ row.name }}</strong>
                                <span class="text-sm text-muted">{{ row.company }} · {{ row.owner }}</span>
                            </span>
                            <slot name="row" :row="row" />
                            <span v-if="row.due_on" class="text-sm text-muted">Hasta {{ shortDate(row.due_on) }}</span>
                            <TStatus
                                v-else-if="row.status"
                                :tone="
                                    row.status === 'rechazado'
                                        ? 'danger'
                                        : ['aprobado', 'cerrado'].includes(row.status)
                                          ? 'success'
                                          : 'info'
                                "
                            >
                                {{ row.status }}
                            </TStatus>
                            <span v-else class="text-sm text-muted">Versión {{ row.version }}</span>
                        </Link>
                    </li>
                </ul>
                <nav v-if="book.more || book.page > 1" class="mt-4 flex flex-wrap items-center gap-4 font-semibold text-brand" aria-label="Páginas">
                    <Link v-if="book.page > 1" :href="pageUrl(book.page - 1)">Anterior</Link>
                    <span aria-current="page" class="text-sm text-muted">Página {{ book.page }}</span>
                    <Link v-if="book.more" :href="pageUrl(book.page + 1)">Siguiente</Link>
                </nav>
            </section>
        </template>
    </div>
</template>
