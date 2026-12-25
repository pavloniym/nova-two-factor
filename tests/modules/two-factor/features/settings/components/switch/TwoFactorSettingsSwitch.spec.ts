import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorSettingsSwitch from '~/modules/two-factor/features/settings/components/switch/TwoFactorSettingsSwitch.vue'

describe('TwoFactorSettingsSwitch', () => {
    it('emits toggle requests and locks both controls while saving', async () => {
        const view = mount(TwoFactorSettingsSwitch, {
            props: { isEnabled: true, isSaving: false, hasChanges: false, verify: vi.fn() },
        })
        await view.get('[role=switch]').trigger('click')
        expect(view.emitted('toggle')).toHaveLength(1)
        await view.setProps({ hasChanges: true, isEnabled: false, isSaving: true })
        expect(view.get('[role=switch]').attributes('disabled')).toBeDefined()
        expect(view.get('.n2-confirm [type=button]').attributes('disabled')).toBeDefined()
        expect(view.text()).toContain('Only your password will be required.')
    })
})
