import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorRegister from '~/modules/two-factor/features/register/TwoFactorRegister.vue'

describe('TwoFactorRegister', () => {
    const props = { secret: 'DEMO', svg: true, qr_url: '<svg/>' }

    it('switches setup modes and shows recovery only after successful activation', async () => {
        vi.mocked(Nova.request().post).mockResolvedValue({ data: { recovery: 'DEMO-CODE', url: '/settings' } })
        const page = mount(TwoFactorRegister, { props, attachTo: document.body })
        expect(page.get('img').attributes('src')).toContain('data:image/svg+xml')
        expect(page.find('code').exists()).toBe(false)
        await page.get('.n2-link').trigger('click')
        expect(page.get('code').text()).toBe(props.secret)
        expect(page.text()).toContain('Enter the setup key')
        await page.get('input').setValue('004 523')
        await flushPromises()
        expect(page.get('code').text()).toBe('DEMO-CODE')
        expect(page.find('input').exists()).toBe(false)
        expect(page.text()).not.toContain('Manual setup key')
        expect(Nova.visit).not.toHaveBeenCalled()
        await page.get('.n2-primary').trigger('click')
        expect(Nova.visit).toHaveBeenCalledExactlyOnceWith('/settings', { replace: true })
    })

    it('keeps setup open after a failed confirmation', async () => {
        vi.mocked(Nova.request().post).mockRejectedValue(new Error('offline'))
        const page = mount(TwoFactorRegister, { props })
        await page.get('input').setValue('012345')
        await flushPromises()
        expect(page.get('[role="alert"]').text()).toContain('Could not verify')
        expect(page.find('.n2-recovery').exists()).toBe(false)
        expect(Nova.visit).not.toHaveBeenCalled()
    })
})
