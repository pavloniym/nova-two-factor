import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import TwoFactorPrompt from '~/modules/two-factor/features/prompt/TwoFactorPrompt.vue'

describe('TwoFactorPrompt', () => {
    it('redirects to the protected page only after a successful prompt', async () => {
        const assign = vi.spyOn(window.location, 'assign').mockImplementation(() => {})
        const post = vi.mocked(Nova.request().post)
        post.mockRejectedValueOnce({
            response: { status: 422, data: { message: 'Wrong code' } },
        }).mockResolvedValueOnce({ data: [] })
        const view = mount(TwoFactorPrompt, { props: { referer: '/nova/demo' }, attachTo: document.body })
        const input = view.get('input')
        expect(document.activeElement).toBe(input.element)
        await input.setValue('012345')
        await flushPromises()
        expect(assign).not.toHaveBeenCalled()
        expect(view.get('[role=alert]').text()).toBe('Wrong code')
        await input.setValue('001 234')
        await flushPromises()
        expect(assign).toHaveBeenCalledExactlyOnceWith('/nova/demo')
    })
})
