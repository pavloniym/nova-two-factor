import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import TwoFactorRegisterIssuer from '~/modules/two-factor/features/register/components/issuer/TwoFactorRegisterIssuer.vue'

describe('TwoFactorRegisterIssuer', () => {
    it('emits mode changes and hides the QR image during manual entry', async () => {
        const registration = { secret: 'example', qrUrl: '/qr' }
        const view = mount(TwoFactorRegisterIssuer, { props: { registration, isManual: false } })
        expect(view.get('img').attributes('src')).toBe('/qr')
        await view.get('button').trigger('click')
        expect(view.emitted('toggle')).toHaveLength(1)
        await view.setProps({ isManual: true })
        expect(view.get('code').text()).toBe('example')
        expect(view.find('img').exists()).toBe(false)
    })
})
