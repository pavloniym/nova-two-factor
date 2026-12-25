<template>
    <header class="n2-header">
        <div class="n2-mark" :class="markClass">
            <NovaIcon :name="icon" />
        </div>
        <div>
            <h1 id="n2-title">{{ t('Two factor authentication') }}</h1>
            <slot />
        </div>
    </header>
</template>

<script setup lang="ts">
    // Components
    import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'

    // Utils
    import { t } from '~/shared/lib/translate'

    // Interfaces
    export interface TwoFactorHeaderProps {
        icon?: string
        markClass?: string
    }

    // Props
    withDefaults(defineProps<TwoFactorHeaderProps>(), { icon: 'shield-check' })
</script>
