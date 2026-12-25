<template>
    <section class="n2-panel n2-compact n2-recovery" aria-labelledby="n2-title">
        <div class="n2-mark n2-success"><NovaIcon name="shield-check" /></div>
        <h1 id="n2-title" ref="title" tabindex="-1">{{ t('2FA is enabled') }}</h1>
        <p>
            {{
                t('Save your recovery code. It is shown only once and lets you sign in if you lose access to the app.')
            }}
        </p>
        <div class="n2-backup">
            <h2>{{ t('Recovery Code') }}</h2>
            <code dir="ltr">{{ code }}</code>
            <div class="n2-actions">
                <CopyButton :value="code" />
                <a class="n2-btn n2-secondary" :href="downloadUrl" download="recover_code.txt">
                    <NovaIcon name="download" />
                    {{ t('Download') }}
                </a>
            </div>
        </div>
        <button class="n2-btn n2-primary" type="button" @click="emit('finish')">
            {{ t('I saved my recovery code') }}
            <NovaIcon name="arrow-right" />
        </button>
    </section>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'
    import CopyButton from '~/shared/components/ui/copy-button/CopyButton.vue'

    // Composables
    import { computed, onMounted, ref } from 'vue'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorRegisterRecoveryProps {
        code: string
    }

    // Props
    const props = defineProps<TwoFactorRegisterRecoveryProps>()

    // Emits
    const emit = defineEmits(['finish'])

    // State
    const title = ref<HTMLHeadingElement | null>(null)

    // Computed
    const downloadUrl = computed(() => 'data:text/plain;charset=utf-8,' + encodeURIComponent(props.code))

    // Hooks
    onMounted(() => title.value?.focus())
</script>
