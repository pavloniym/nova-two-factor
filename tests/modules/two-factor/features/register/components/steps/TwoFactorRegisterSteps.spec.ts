import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorRegisterSteps from '~/modules/two-factor/features/register/components/steps/TwoFactorRegisterSteps.vue'

describe('TwoFactorRegisterSteps', () => {
    it('updates instructions without losing a partially typed OTP', async () => {
        const view = mount(TwoFactorRegisterSteps, { props: { verify: vi.fn(), isManual: false } })
        expect(view.text()).toContain('Scan the QR code')
        await view.get('input').setValue('012')
        await view.setProps({ isManual: true })
        expect(view.text()).toContain('Enter the setup key')
        expect(view.get('input').element.value).toBe('012')
    })
})
