<template>
    <div class="n2-setting">
        <div class="n2-row">
            <div>
                <h2 id="n2-switch-label">{{ t('Request a code at sign-in') }}</h2>
                <p id="n2-switch-help">{{ description }}</p>
            </div>
            <button
                ref="toggle"
                type="button"
                class="n2-switch"
                role="switch"
                :aria-checked="isEnabled"
                aria-labelledby="n2-switch-label"
                aria-describedby="n2-switch-help"
                :disabled="isSaving"
                @click="emit('toggle')"
            ></button>
        </div>
        <div v-if="hasChanges" class="n2-confirm">
            <p>{{ t('Enter the 6-digit code from your authenticator app.') }}</p>
            <TwoFactorOtpForm :verify="verify" :label="label" :should-auto-submit="false" should-autofocus>
                <button type="button" class="n2-btn n2-secondary" :disabled="isSaving" @click="emit('toggle')">
                    {{ t('Cancel') }}
                </button>
            </TwoFactorOtpForm>
        </div>
    </div>
</template>

<script setup lang="ts">
    // Types
    import type { VerifyOtp } from '../../../../types/two-factor.types'

    // Components
    import TwoFactorOtpForm from '../../../../components/otp-form/TwoFactorOtpForm.vue'

    // Composables
    import { computed, ref, watch } from 'vue'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorSettingsSwitchProps {
        isSaving: boolean
        isEnabled: boolean
        hasChanges: boolean
        verify: VerifyOtp
    }

    // Props
    const props = defineProps<TwoFactorSettingsSwitchProps>()

    // Emits
    const emit = defineEmits(['toggle'])

    // State
    const toggle = ref<HTMLButtonElement | null>(null)

    // Computed
    const label = computed(() => (props.isEnabled ? t('Enable 2FA') : t('Disable 2FA')))
    const description = computed(() =>
        props.isEnabled
            ? t('Use your password and a one-time code to sign in to the dashboard.')
            : t('Only your password will be required. The app will stay linked.'),
    )

    // Watch
    watch(
        () => props.hasChanges,
        (changed) => {
            if (!changed) toggle.value?.focus()
        },
        { flush: 'post' },
    )
</script>
