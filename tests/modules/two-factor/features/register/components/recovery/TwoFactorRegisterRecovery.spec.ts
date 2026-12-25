import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import TwoFactorRegisterRecovery from '~/modules/two-factor/features/register/components/recovery/TwoFactorRegisterRecovery.vue'

describe('TwoFactorRegisterRecovery', () => {
    it('focuses the result, offers a local download and waits for acknowledgement', async () => {
        const code = 'DEMO-1234'
        const view = mount(TwoFactorRegisterRecovery, { props: { code }, attachTo: document.body })
        expect(document.activeElement).toBe(view.get('h1').element)
        expect(view.get('a[download="recover_code.txt"]').attributes('href')).toBe(
            'data:text/plain;charset=utf-8,' + code,
        )
        await view.get('.n2-primary').trigger('click')
        expect(view.emitted('finish')).toHaveLength(1)
    })
})
