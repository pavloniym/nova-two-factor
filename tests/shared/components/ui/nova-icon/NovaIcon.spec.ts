import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { h } from 'vue'
import NovaIcon from '~/shared/components/ui/nova-icon/NovaIcon.vue'

describe('NovaIcon', () => {
    it('passes type to the global Nova 4 icon', () => {
        const Icon = {
            props: ['type'],
            setup: (props: { type: string }) => () => h('svg', { 'data-icon': props.type }),
        }
        const wrapper = mount(NovaIcon, { props: { name: 'shield-check' }, global: { components: { Icon } } })
        expect(wrapper.get('svg').attributes('data-icon')).toBe('shield-check')
        expect(wrapper.attributes('aria-hidden')).toBe('true')
    })

    it('passes the name to the Nova 5 UI library and updates it with the state', async () => {
        const Icon = {
            props: ['name'],
            setup: (props: { name: string }) => () => h('svg', { 'data-icon': props.name }),
        }
        vi.stubGlobal('LaravelNovaUi', { Icon })
        const wrapper = mount(NovaIcon, { props: { name: 'eye' } })
        expect(wrapper.get('svg').attributes('data-icon')).toBe('eye')
        await wrapper.setProps({ name: 'eye-off' })
        expect(wrapper.get('svg').attributes('data-icon')).toBe('eye-off')
    })
})
