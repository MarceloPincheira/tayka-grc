<script setup lang="ts">
import { computed } from 'vue'
import { isoBlocks } from '../types'

const props = defineProps<{ text:string }>()
const blocks = computed(() => isoBlocks(props.text))
</script>

<template>
    <div class="grid max-w-[70ch] gap-3 text-[15px] leading-7 wrap-anywhere">
        <template v-for="(block,index) in blocks" :key="index">
            <p v-if="'text' in block" class="whitespace-pre-line">{{ block.text }}</p>
            <ul v-else role="list" class="grid gap-2">
                <li v-for="(item,i) in block.items" :key="i" class="flex items-start gap-2">
                    <span class="min-w-6 shrink-0 font-semibold text-brand">{{ item.marker }}</span>
                    <span>{{ item.text }}</span>
                </li>
            </ul>
        </template>
    </div>
</template>
