import { mount, flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { useOtpForm } from '~/modules/two-factor/components/otp-form/composables/use-otp-form'

const setup = (verify: (otp: string) => Promise<void>) => {
    let form: ReturnType<typeof useOtpForm>
    mount({
        setup() {
            form = useOtpForm({ verify, shouldAutoSubmit: true, shouldAutofocus: false })
            return () => null
        },
    })
    return form!
}

const paste = (value?: string) => {
    const clipboardData = value === undefined ? null : new DataTransfer()
    clipboardData?.setData('text', value ?? '')
    return new ClipboardEvent('paste', { cancelable: true, clipboardData })
}

describe('useOtpForm', () => {
    it.each([undefined, '', '12', '12345a', '1234567'])('ignores incomplete or malformed paste (%#)', (value) => {
        const verify = vi.fn()
        const form = setup(verify)
        const event = paste(value)
        form.onPaste(event)
        expect(event.defaultPrevented).toBe(false)
        expect(form.otp.value).toBe('')
        expect(verify).not.toHaveBeenCalled()
    })

    it('accepts a complete paste once and blocks repeat submissions until resolved', async () => {
        let resolve!: () => void
        const verify = vi.fn(
            () =>
                new Promise<void>((done) => {
                    resolve = done
                }),
        )
        const form = setup(verify)
        const event = paste('000 123')
        form.onPaste(event)
        expect(event.defaultPrevented).toBe(true)
        expect(form.isLoading.value).toBe(true)
        form.onPaste(paste('654321'))
        await form.onSubmit()
        expect(verify).toHaveBeenCalledExactlyOnceWith('000123')
        expect(form.otp.value).toBe('000123')
        resolve()
        await flushPromises()
        expect(form.isLoading.value).toBe(false)
    })
})
