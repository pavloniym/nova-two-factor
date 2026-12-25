import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorSettings from '~/modules/two-factor/features/settings/TwoFactorSettings.vue'

describe('TwoFactorSettings', () => {
    it.each([true, false])('requires explicit OTP confirmation when switching to %s', async (status) => {
        const post = vi.mocked(Nova.request().post)
        post.mockResolvedValue({ data: { enabled: status, message: 'Saved' } })
        const page = mount(TwoFactorSettings, { props: { enabled: !status }, attachTo: document.body })
        const toggle = page.get('[role=switch]')
        await toggle.trigger('click')
        expect(page.get('[role=status]').text()).toBe('Unsaved changes')
        expect(page.get('[type=submit]').text()).toBe(status ? 'Enable 2FA' : 'Disable 2FA')
        await page.get('input').setValue('001 234')
        expect(post).not.toHaveBeenCalled()
        await page.get('form').trigger('submit')
        await flushPromises()
        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/nova-vendor/nova-two-factor/toggle',
            { status, otp: '001234' },
            expect.any(Object),
        )
        expect(toggle.attributes('aria-checked')).toBe(String(status))
        expect(page.get('[role=status]').text()).toBe(status ? 'Protection is on' : 'Protection is off')
        expect(page.find('input').exists()).toBe(false)
        expect(document.activeElement).toBe(toggle.element)
        expect(Nova.success).toHaveBeenCalledWith('Saved')
    })

    it('discards the OTP on cancellation and restores the original value', async () => {
        const page = mount(TwoFactorSettings, { props: { enabled: true } })
        const toggle = page.get('[role=switch]')
        await toggle.trigger('click')
        await page.get('input').setValue('012345')
        await page.get('.n2-confirm [type=button]').trigger('click')
        expect(toggle.attributes('aria-checked')).toBe('true')
        expect(page.find('input').exists()).toBe(false)
        await toggle.trigger('click')
        expect(page.get('input').element.value).toBe('')
        expect(Nova.request().post).not.toHaveBeenCalled()
    })

    it('keeps edits pending after a failed OTP, then resyncs on Inertia navigation', async () => {
        vi.mocked(Nova.request().post).mockRejectedValue({
            response: { status: 422, data: { message: 'Incorrect OTP' } },
        })
        const page = mount(TwoFactorSettings, { props: { enabled: false } })
        await page.get('[role=switch]').trigger('click')
        await page.get('input').setValue('012345')
        await page.get('form').trigger('submit')
        await flushPromises()
        expect(page.get('[role=alert]').text()).toBe('Incorrect OTP')
        expect(page.get('input').element.value).toBe('')
        expect(page.get('[role=status]').text()).toBe('Unsaved changes')
        expect(Nova.success).not.toHaveBeenCalled()
        await page.setProps({ enabled: true })
        expect(page.get('[role=status]').text()).toBe('Protection is on')
        expect(page.find('input').exists()).toBe(false)
    })
})
