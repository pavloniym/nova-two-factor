<template>
    <div class="n2">
        <TwoFactorRegisterRecovery v-if="activation" :code="activation.recoveryCode" @finish="onFinish" />
        <section v-else class="n2-panel" aria-labelledby="n2-title">
            <TwoFactorHeader>
                <p>{{ t('Use your password and a one-time code to sign in to the dashboard.') }}</p>
            </TwoFactorHeader>
            <div class="n2-setup">
                <TwoFactorRegisterIssuer :registration="registration" :is-manual="isManual" @toggle="onToggle" />
                <TwoFactorRegisterSteps :is-manual="isManual" :verify="onActivate" />
            </div>
        </section>
    </div>
</template>

<script setup lang="ts">
    // Components
    import TwoFactorHeader from '../../components/header/TwoFactorHeader.vue'
    import TwoFactorRegisterIssuer from './components/issuer/TwoFactorRegisterIssuer.vue'
    import TwoFactorRegisterRecovery from './components/recovery/TwoFactorRegisterRecovery.vue'
    import TwoFactorRegisterSteps from './components/steps/TwoFactorRegisterSteps.vue'

    // Composables
    import { useRegistration } from './composables/use-registration'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorRegisterProps {
        qr_url: string
        secret: string
        svg: boolean
    }

    // Props
    const props = defineProps<TwoFactorRegisterProps>()

    // Bindings
    const { registration, activation, isManual, onToggle, onActivate, onFinish } = useRegistration(props)
</script>
