<template>
    <component :is="icon" v-bind="iconProps" aria-hidden="true" />
</template>

<script setup lang="ts">
    // Composables
    import { computed, resolveComponent } from 'vue'

    // Interfaces
    export interface NovaIconProps {
        name: string
    }

    // Props
    const props = defineProps<NovaIconProps>()

    // Bindings
    // Nova 4 registers Icon globally. Nova 5 exposes it through its UI library.
    const uiIcon = window.LaravelNovaUi?.Icon
    const icon = uiIcon ?? resolveComponent('Icon')

    // Computed
    const iconProps = computed(() => (uiIcon ? { name: props.name } : { type: props.name }))
</script>
