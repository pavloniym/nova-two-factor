<template>
    <div class="n2">
        <section class="n2-panel" aria-labelledby="n2-title">
            <TwoFactorHeader :icon="icon" :mark-class="markClass">
                <p class="n2-status" :class="{ 'n2-active': isActive && !hasChanges }" role="status">
                    {{ statusLabel }}
                </p>
            </TwoFactorHeader>
            <TwoFactorSettingsSwitch
                :is-enabled="isEnabled"
                :is-saving="isSaving"
                :has-changes="hasChanges"
                :verify="onSave"
                @toggle="onToggle"
            />
            <TwoFactorSettingsReset :is-disabled="isSaving" />
        </section>
    </div>
</template>

<script setup lang="ts">
    // Components
    import TwoFactorHeader from '../../components/header/TwoFactorHeader.vue'
    import TwoFactorSettingsReset from './components/reset/TwoFactorSettingsReset.vue'
    import TwoFactorSettingsSwitch from './components/switch/TwoFactorSettingsSwitch.vue'

    // Composables
    import { toRef } from 'vue'
    import { useSettings } from './composables/use-settings'

    // Interfaces
    export interface TwoFactorSettingsProps {
        enabled: boolean
    }

    // Props
    const props = defineProps<TwoFactorSettingsProps>()

    // Bindings
    const { isActive, isEnabled, isSaving, hasChanges, icon, markClass, statusLabel, onSave, onToggle } = useSettings(
        toRef(props, 'enabled'),
    )
</script>
