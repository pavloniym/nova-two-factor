<template>
    <div class="n2-issuer">
        <div v-if="isManual" class="n2-manual">
            <h2>{{ t('Manual setup key') }}</h2>
            <code dir="ltr">{{ registration.secret }}</code>
            <p>{{ t('TOTP, SHA-1, 6 digits, 30 seconds') }}</p>
            <CopyButton :value="registration.secret" />
        </div>
        <div v-else class="n2-qr">
            <img :src="registration.qrUrl" :alt="t('Setup QR code')" />
        </div>
        <button type="button" class="n2-link" @click="emit('toggle')">
            <NovaIcon :name="isManual ? 'qrcode' : 'key'" />
            {{ isManual ? t('Show QR code') : t('Enter key manually') }}
        </button>
    </div>
</template>

<script setup lang="ts">
    // Types
    import type { Registration } from '../../../../types/two-factor.types'

    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'
    import CopyButton from '~/shared/components/ui/copy-button/CopyButton.vue'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorRegisterIssuerProps {
        isManual: boolean
        registration: Registration
    }

    // Props
    defineProps<TwoFactorRegisterIssuerProps>()

    // Emits
    const emit = defineEmits(['toggle'])
</script>
