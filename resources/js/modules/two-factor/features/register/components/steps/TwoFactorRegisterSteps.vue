<template>
    <div class="n2-steps">
        <div class="n2-step">
            <span aria-hidden="true">1</span>
            <div>
                <h2>{{ isManual ? t('Enter the setup key') : t('Scan the QR code') }}</h2>
                <p>{{ t('Open your authenticator app and add a new account.') }}</p>
            </div>
        </div>
        <div class="n2-step">
            <span aria-hidden="true">2</span>
            <div>
                <h2>{{ t('Enter the code from the app') }}</h2>
                <TwoFactorOtpForm :verify="verify" :label="t('Activate 2FA')" />
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
    // Types
    import type { VerifyOtp } from '../../../../types/two-factor.types'

    // Components
    import TwoFactorOtpForm from '../../../../components/otp-form/TwoFactorOtpForm.vue'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorRegisterStepsProps {
        isManual: boolean
        verify: VerifyOtp
    }

    // Props
    defineProps<TwoFactorRegisterStepsProps>()
</script>
