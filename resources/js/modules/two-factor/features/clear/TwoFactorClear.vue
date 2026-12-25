<template>
    <div class="n2">
        <section class="n2-panel n2-compact" aria-labelledby="n2-title">
            <div class="n2-mark n2-warning">
                <NovaIcon name="exclamation" />
            </div>
            <h1 id="n2-title">{{ t('Reset 2FA?') }}</h1>
            <p>
                {{
                    t(
                        'Your app will be unlinked and your recovery code will expire. To enable 2FA again, scan a new QR code.',
                    )
                }}
            </p>
            <TwoFactorClearForm />
        </section>
    </div>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'
    import TwoFactorClearForm from './components/form/TwoFactorClearForm.vue'

    // Utils
    import { t } from '~/shared/lib/translate'
</script>
