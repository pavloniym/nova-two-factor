import { mount, flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorClear from '~/modules/two-factor/features/clear/TwoFactorClear.vue'

describe('TwoFactorClear', () => {
    it('warns about recovery and redirects to registration after reset', async () => {
        const post = vi.mocked(Nova.request().post)
        post.mockResolvedValue({ data: { message: 'Reset complete' } })
        const view = mount(TwoFactorClear)
        expect(view.text()).toContain('recovery code will expire.')
        await view.get('input').setValue('example password')
        await view.get('form').trigger('submit')
        await flushPromises()
        expect(post).toHaveBeenCalledExactlyOnceWith(
            '/nova-vendor/nova-two-factor/clear',
            { password: 'example password' },
            expect.any(Object),
        )
        expect(view.get('input').element.value).toBe('')
        expect(Nova.success).toHaveBeenCalledWith('Reset complete')
        expect(Nova.visit).toHaveBeenCalledExactlyOnceWith('/nova-two-factor', { replace: true })
    })
})
