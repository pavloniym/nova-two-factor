import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import TwoFactorSettingsReset from '~/modules/two-factor/features/settings/components/reset/TwoFactorSettingsReset.vue'

describe('TwoFactorSettingsReset', () => {
    it('points to the Nova reset screen and disables navigation while saving', async () => {
        const view = mount(TwoFactorSettingsReset, { props: { isDisabled: false } })
        expect(view.get('a').attributes('href')).toBe('/nova/nova-two-factor/clear')
        await view.setProps({ isDisabled: true })
        expect(view.get('a').attributes('disabled')).toBeDefined()
    })
})
