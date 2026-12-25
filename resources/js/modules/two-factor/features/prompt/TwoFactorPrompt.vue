<template>
    <div class="n2">
        <section class="n2-panel n2-compact" aria-labelledby="n2-title">
            <div class="n2-mark"><NovaIcon name="lock-closed" /></div>
            <h1 id="n2-title">{{ t('Confirm your identity') }}</h1>
            <p>{{ t('To continue, enter the six-digit code from your authenticator app.') }}</p>
            <TwoFactorOtpForm :verify="onVerify" :label="t('Confirm')" should-autofocus />
        </section>
    </div>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'
    import TwoFactorOtpForm from '../../components/otp-form/TwoFactorOtpForm.vue'

    // Composables
    import { useTwoFactorApi } from '../../api/two-factor.api'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorPromptProps {
        referer: string
    }

    // Props
    const props = defineProps<TwoFactorPromptProps>()

    // Bindings
    const api = useTwoFactorApi()

    // Methods
    const onVerify = async (otp: string) => {
        await api.prompt({ otp })
        window.location.assign(props.referer)
    }
</script>
