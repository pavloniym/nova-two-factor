import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorOtpForm from '~/modules/two-factor/components/otp-form/TwoFactorOtpForm.vue'

describe('TwoFactorOtpForm', () => {
    it('replaces a partial code on paste and waits for explicit confirmation in manual mode', async () => {
        const verify = vi.fn().mockResolvedValue(undefined)
        const form = mount(TwoFactorOtpForm, { props: { verify, label: 'Save', shouldAutoSubmit: false } })
        const input = form.get('input')
        await input.setValue('987')
        const clipboardData = new DataTransfer()
        clipboardData.setData('text', '000 123')
        const event = new ClipboardEvent('paste', { clipboardData, cancelable: true })
        input.element.dispatchEvent(event)
        await flushPromises()
        expect(event.defaultPrevented).toBe(true)
        expect(input.element.value).toBe('000123')
        expect(verify).not.toHaveBeenCalled()
        await form.trigger('submit')
        expect(verify).toHaveBeenCalledExactlyOnceWith('000123')
    })

    it('supports OTP autofill, leading zeros and grouped digits', async () => {
        const verify = vi.fn().mockResolvedValue(undefined)
        const form = mount(TwoFactorOtpForm, {
            attachTo: document.body,
            props: { verify, label: 'Verify', shouldAutofocus: true },
        })
        const input = form.get('input')
        expect(document.activeElement).toBe(input.element)
        expect(input.attributes('autocomplete')).toBe('one-time-code')
        await input.setValue('01')
        expect(verify).not.toHaveBeenCalled()
        await input.setValue('001\u00a0234')
        await flushPromises()
        expect(input.element.value).toBe('001234')
        expect(verify).toHaveBeenCalledExactlyOnceWith('001234')
    })

    it('restores the last valid value on non-digits and oversized input', async () => {
        const verify = vi.fn()
        const form = mount(TwoFactorOtpForm, { props: { verify, label: 'Verify' } })
        const input = form.get('input')
        await input.setValue('012')
        await input.setValue('012a')
        expect(input.element.value).toBe('012')
        await input.setValue('1234567')
        expect(input.element.value).toBe('012')
        await form.trigger('submit')
        expect(input.attributes('aria-invalid')).toBe('true')
        expect(form.get('[role="alert"]').text()).toBe('Enter exactly six digits.')
        expect(verify).not.toHaveBeenCalled()
    })

    it('waits for manual confirmation, then clears and refocuses on failure', async () => {
        const verify = vi.fn().mockRejectedValue({ response: { status: 422, data: { errors: { otp: ['Retry'] } } } })
        const form = mount(TwoFactorOtpForm, {
            attachTo: document.body,
            props: { verify, label: 'Save', shouldAutoSubmit: false },
        })
        const input = form.get('input')
        await input.setValue('001234')
        expect(verify).not.toHaveBeenCalled()
        await form.trigger('submit')
        await flushPromises()
        expect(verify).toHaveBeenCalledExactlyOnceWith('001234')
        expect(form.get('[role="alert"]').text()).toBe('Retry')
        expect(input.element.value).toBe('')
        expect(document.activeElement).toBe(input.element)
        await input.setValue('1')
        expect(form.find('[role="alert"]').exists()).toBe(false)
    })
})
