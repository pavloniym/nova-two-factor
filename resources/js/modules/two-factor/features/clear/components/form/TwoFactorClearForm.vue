<template>
    <form class="n2-reset" :aria-busy="isLoading" @submit.prevent="onSubmit">
        <label for="n2-password">{{ t('Current password') }}</label>
        <div class="n2-password" :class="{ 'n2-invalid': error }">
            <input
                id="n2-password"
                ref="input"
                v-model="password"
                :type="isVisible ? 'text' : 'password'"
                name="password"
                autocomplete="current-password"
                :readonly="isLoading"
                :aria-invalid="!!error"
                :aria-describedby="error ? 'n2-password-error' : undefined"
                required
                @input="onInput"
            />
            <button
                class="n2-reveal"
                type="button"
                :aria-label="isVisible ? t('Hide password') : t('Show password')"
                @click="onToggleVisibility"
            >
                <NovaIcon :name="isVisible ? 'eye-off' : 'eye'" />
            </button>
        </div>
        <p v-if="error" id="n2-password-error" class="n2-error" role="alert">{{ error }}</p>
        <div class="n2-actions">
            <Link class="n2-btn n2-secondary" as="button" type="button" :disabled="isLoading" :href="settingsUrl">
                {{ t('Cancel') }}
            </Link>
            <button type="submit" class="n2-btn n2-danger" :disabled="!isSubmitEnabled">
                <span v-if="isLoading" class="n2-spinner" aria-hidden="true"></span>
                {{ t('Reset 2FA') }}
            </button>
        </div>
    </form>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'

    // Composables
    import { useClearForm } from './composables/use-clear-form'

    // Constants
    import { TWO_FACTOR_PATHS } from '../../../../constants/two-factor.constants'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Bindings
    const settingsUrl = Nova.url(TWO_FACTOR_PATHS.settings)
    const { input, password, isVisible, error, isLoading, isSubmitEnabled, onToggleVisibility, onInput, onSubmit } =
        useClearForm()
</script>
