<template>
    <form class="n2-otp" novalidate :aria-busy="isLoading" @submit.prevent="onSubmit">
        <div class="n2-digits" :class="{ 'n2-invalid': error }" dir="ltr">
            <template v-for="digit in digits" :key="digit.index">
                <span aria-hidden="true" :class="{ 'n2-current': digit.isCurrent, 'n2-empty': digit.isEmpty }"></span>
            </template>
            <input
                ref="input"
                :value="otp"
                type="text"
                name="one_time_password"
                inputmode="numeric"
                autocomplete="one-time-code"
                :pattern="OTP_PATTERN"
                :aria-label="t('Enter the 6-digit code from your authenticator app.')"
                :aria-invalid="!!error"
                :aria-describedby="error ? 'n2-otp-error' : undefined"
                :readonly="isLoading"
                required
                @input="onInput"
                @paste="onPaste"
            />
        </div>
        <p v-if="error" id="n2-otp-error" role="alert" class="n2-error">{{ error }}</p>
        <div class="n2-actions">
            <slot />
            <button class="n2-btn n2-primary" type="submit" :disabled="isLoading">
                <span v-if="isLoading" class="n2-spinner" aria-hidden="true"></span>
                {{ isLoading ? t('Verifying…') : label }}
                <NovaIcon v-if="!isLoading && shouldAutoSubmit" name="arrow-right" />
            </button>
        </div>
    </form>
</template>

<script setup lang="ts">
    // Types
    import type { VerifyOtp } from '../../types/two-factor.types'

    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'

    // Composables
    import { useOtpForm } from './composables/use-otp-form'

    // Constants
    import { OTP_PATTERN } from '../../constants/two-factor.constants'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorOtpFormProps {
        label: string
        verify: VerifyOtp
        shouldAutofocus?: boolean
        shouldAutoSubmit?: boolean
    }

    // Props
    const props = withDefaults(defineProps<TwoFactorOtpFormProps>(), {
        shouldAutofocus: false,
        shouldAutoSubmit: true,
    })

    // Bindings
    const { input, otp, error, digits, isLoading, onInput, onPaste, onSubmit } = useOtpForm(props)
</script>
