import { onUnmounted, ref } from 'vue'

export function useCopy() {
    const copied = ref('')
    const failed = ref('')
    let timeout: ReturnType<typeof setTimeout>

    async function copy(text: string) {
        clearTimeout(timeout)
        copied.value = failed.value = ''
        try {
            await navigator.clipboard.writeText(text)
            copied.value = text
        } catch {
            failed.value = text
        }
        timeout = setTimeout(() => { copied.value = failed.value = '' }, 2000)
    }

    onUnmounted(() => clearTimeout(timeout))
    return { copy, copied, failed }
}
