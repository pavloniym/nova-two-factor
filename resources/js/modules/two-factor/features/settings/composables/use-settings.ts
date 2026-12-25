// Types
import type { Ref } from 'vue'

// Composables
import { computed, ref, watch } from 'vue'
import { useTwoFactorApi } from '../../../api/two-factor.api'

// Utils
import { t } from '~/shared/lib/translate'

export const useSettings = (enabled: Ref<boolean>) => {
    const api = useTwoFactorApi()
    const isActive = ref(enabled.value)
    const hasChanges = ref(false)
    const isSaving = ref(false)

    const isEnabled = computed(() => (hasChanges.value ? !isActive.value : isActive.value))
    const icon = computed(() => (isActive.value ? 'shield-check' : 'shield-exclamation'))
    const markClass = computed(() => (isActive.value ? 'n2-success' : 'n2-muted'))
    const statusLabel = computed(() => {
        if (hasChanges.value) return t('Unsaved changes')

        return isActive.value ? t('Protection is on') : t('Protection is off')
    })

    const onToggle = () => {
        if (!isSaving.value) hasChanges.value = !hasChanges.value
    }

    const onSave = async (otp: string) => {
        if (!hasChanges.value || isSaving.value) return

        isSaving.value = true
        try {
            const result = await api.toggle({ isEnabled: isEnabled.value, otp })

            isActive.value = result.isEnabled
            hasChanges.value = false
            Nova.success(result.message)
        } finally {
            isSaving.value = false
        }
    }

    watch(enabled, (value) => {
        isActive.value = value
        hasChanges.value = false
    })

    return { isActive, isEnabled, isSaving, hasChanges, icon, markClass, statusLabel, onToggle, onSave }
}
