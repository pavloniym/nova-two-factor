// Types
import type { Activation, RegistrationDto } from '../../../types/two-factor.types'

// Composables
import { computed, ref } from 'vue'
import { useTwoFactorApi } from '../../../api/two-factor.api'
import { useTwoFactorTransformer } from '../../../transformers/two-factor.transformer'

export const useRegistration = (props: RegistrationDto) => {
    const api = useTwoFactorApi()
    const transform = useTwoFactorTransformer()
    const isManual = ref(false)
    const activation = ref<Activation | null>(null)

    const registration = computed(() => transform.registration(props))

    const onToggle = () => {
        isManual.value = !isManual.value
    }

    const onActivate = async (otp: string) => {
        activation.value = await api.confirm({ otp })
    }

    const onFinish = () => {
        if (activation.value) Nova.visit(activation.value.settingsUrl, { replace: true })
    }

    return { registration, activation, isManual, onToggle, onActivate, onFinish }
}
