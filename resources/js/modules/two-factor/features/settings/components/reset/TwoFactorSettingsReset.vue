<template>
    <div class="n2-row n2-setting">
        <div>
            <h2>{{ t('Change authenticator app') }}</h2>
            <p>{{ t('Reset 2FA to link a new device or app. Your current recovery code will expire.') }}</p>
        </div>
        <Link class="n2-btn n2-secondary n2-danger-text" :href="resetUrl" as="button" :disabled="isDisabled">
            <NovaIcon name="refresh" />
            {{ t('Reset 2FA') }}
        </Link>
    </div>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'

    // Constants
    import { TWO_FACTOR_PATHS } from '../../../../constants/two-factor.constants'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorSettingsResetProps {
        isDisabled: boolean
    }

    // Props
    defineProps<TwoFactorSettingsResetProps>()

    // Bindings
    const resetUrl = Nova.url(TWO_FACTOR_PATHS.clear)
</script>
