<script setup lang="ts">
import type { JSONContent } from '@tiptap/core'
import { computed, ref } from 'vue'
import RichEditor from '../Editor/RichEditor.vue'
import VersionTable from '../Documents/VersionTable.vue'
import type { VersionRow } from '../Documents/versionRows'
import PageSection from './PageSection.vue'
import LogoBlock from './LogoBlock.vue'
import type { PageSections } from './pageSections'
import { sheetText, type Layout } from './template'

const props = defineProps<{
    layout: Layout; original?: Layout; fields: Record<string,string>; logo?: string | null
    label: string; readOnly?: boolean; versionRows: VersionRow[]; confirmed?: boolean; transcription?: boolean
}>()
defineEmits<{ change: [patch: PageSections] }>()
const processingImage = defineModel<boolean>('processingImage', { default:false })
const body = defineModel<JSONContent>({required:true})
const logoActive = ref(false)
const sheet = computed(() => {
    const { paper, orientation, color, fontFamily, fontSize, margins } = props.layout
    const [w,h] = paper === 'A4' ? [210,297] : [215.9,279.4]
    const horizontal = orientation === 'landscape'
    const width = horizontal ? h : w
    const height = horizontal ? w : h
    const inset = (mm: number) => {
        const margin = Math.max(0, Math.min(35, mm))
        return `min(${margin}mm, ${margin * 100 / width}%)`
    }
    return { '--doc-accent': color, fontFamily, fontSize: fontSize+'pt', aspectRatio:width+'/'+height,
        maxWidth:width+'mm', padding: [inset(margins.top/2),inset(margins.right),inset(margins.bottom/2),inset(margins.left)].join(' ') }
})
const copies = computed(() => ({
    before: sheetText(props.layout.before,props.fields),
    after: sheetText(props.layout.after,props.fields),
}))
</script>

<template>
    <div class="min-w-0 rounded-xl bg-soft p-2 sm:p-4">
        <div class="template-paper mx-auto flex min-w-0 flex-col gap-4 rounded-sm shadow-sm"
            :data-paper-orientation="layout.orientation" :style="sheet">
            <PageSection v-model:logo-active="logoActive" zone="header" :layout :original :fields :logo :read-only="readOnly || transcription" @change="$emit('change', $event)"/>
            <div class="break-words text-[1.65em] leading-tight font-bold" :style="{color:layout.color}">{{fields['documento.titulo']}}</div>
            <VersionTable :rows="versionRows" :confirmed/>
            <template v-for="zone in (['before','after'] as const)" :key="zone">
                <LogoBlock v-model:active="logoActive" :layout :zone :original :logo :read-only="readOnly || transcription" @change="$emit('change', $event)">
                    <div v-if="copies[zone]" class="text-[0.9em] whitespace-pre-line">{{copies[zone]}}</div>
                </LogoBlock>
                <RichEditor v-if="zone==='before'" v-model="body" v-model:processing-image="processingImage" :label :read-only :fields :literal="transcription"/>
            </template>
            <PageSection v-model:logo-active="logoActive" zone="footer" :layout :original :fields :logo :read-only="readOnly || transcription" @change="$emit('change', $event)"/>
        </div>
    </div>
</template>
<style scoped>
.template-paper { background: #fff; color: #102f3c; overflow-wrap: anywhere; color-scheme: light; }
.template-paper :deep(.rich-body) { color: #102f3c; }
@media (max-width: 640px) {
    .template-paper { padding: 12px !important; }
}
</style>
