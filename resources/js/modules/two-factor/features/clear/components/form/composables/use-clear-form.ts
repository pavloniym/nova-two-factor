// Composables
import { computed, onMounted, ref } from 'vue'
import { useTwoFactorApi } from '../../../../../api/two-factor.api'

// Constants
import { TWO_FACTOR_PATHS } from '../../../../../constants/two-factor.constants'

// Utils
import { getRequestError } from '~/shared/lib/request-error'
import { t } from '~/shared/lib/translate'

export const useClearForm = () => {
    const api = useTwoFactorApi()
    const input = ref<HTMLInputElement | null>(null)
    const password = ref('')
    const isVisible = ref(false)
    const error = ref('')
    const isLoading = ref(false)

    const isSubmitEnabled = computed(() => !isLoading.value && password.value.length > 0)

    const onToggleVisibility = () => {
        isVisible.value = !isVisible.value
    }

    const onInput = () => {
        error.value = ''
    }

    const onSubmit = async () => {
        if (!isSubmitEnabled.value) return

        isLoading.value = true
        error.value = ''

        try {
            const message = await api.clear({ password: password.value })

            password.value = ''
            Nova.success(message)
            Nova.visit(TWO_FACTOR_PATHS.register, { replace: true })
        } catch (reason) {
            error.value = getRequestError(reason, t('Could not reset 2FA. Try again.'), 'password')
            input.value?.focus()
            input.value?.select()
        } finally {
            isLoading.value = false
        }
    }

    onMounted(() => input.value?.focus())

    return { input, password, isVisible, error, isLoading, isSubmitEnabled, onToggleVisibility, onInput, onSubmit }
}
