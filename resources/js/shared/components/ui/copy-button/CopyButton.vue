<template>
    <button type="button" class="n2-btn n2-secondary" aria-live="polite" @click="onCopy">
        <NovaIcon :name="isCopied ? 'check' : 'document-duplicate'" />
        {{ isCopied ? t('Copied') : t('Copy') }}
    </button>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'

    // Composables
    import { onScopeDispose, ref } from 'vue'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface CopyButtonProps {
        value: string
    }

    // Props
    const props = defineProps<CopyButtonProps>()

    // State
    const COPIED_DURATION_MS = 2000
    const isCopied = ref(false)
    let timer: number | undefined

    // Methods
    const onCopy = async () => {
        try {
            await navigator.clipboard.writeText(props.value)
            isCopied.value = true
            window.clearTimeout(timer)
            timer = window.setTimeout(() => (isCopied.value = false), COPIED_DURATION_MS)
        } catch {
            Nova.error(t('Select the code and copy it manually.'))
        }
    }

    // Hooks
    onScopeDispose(() => window.clearTimeout(timer))
</script>
