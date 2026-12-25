import { mount, flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorClearForm from '~/modules/two-factor/features/clear/components/form/TwoFactorClearForm.vue'

describe('TwoFactorClearForm', () => {
    it('focuses and masks the password and supports toggling visibility', async () => {
        const form = mount(TwoFactorClearForm, { attachTo: document.body })
        const password = form.get('input')
        expect(document.activeElement).toBe(password.element)
        expect(password.attributes('type')).toBe('password')
        expect(form.get('[type=submit]').attributes('disabled')).toBeDefined()
        expect(form.get('a').attributes('href')).toBe('/nova/nova-two-factor/settings')
        await form.get('[aria-label="Show password"]').trigger('click')
        expect(password.attributes('type')).toBe('text')
        await form.get('[aria-label="Hide password"]').trigger('click')
        expect(password.attributes('type')).toBe('password')
    })

    it('selects an invalid password for correction and clears the error on input', async () => {
        vi.mocked(Nova.request().post).mockRejectedValue({
            response: { status: 422, data: { errors: { password: ['Incorrect password'] } } },
        })
        const form = mount(TwoFactorClearForm, { attachTo: document.body })
        const password = form.get('input')
        await password.setValue('wrong')
        await form.trigger('submit')
        await flushPromises()
        expect(form.get('[role=alert]').text()).toBe('Incorrect password')
        expect(password.element.selectionStart).toBe(0)
        expect(password.element.selectionEnd).toBe(5)
        expect(Nova.visit).not.toHaveBeenCalled()
        await password.setValue('corrected')
        expect(form.find('[role=alert]').exists()).toBe(false)
    })
})
