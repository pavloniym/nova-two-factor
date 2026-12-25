import { mount, flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { useClearForm } from '~/modules/two-factor/features/clear/components/form/composables/use-clear-form'

describe('useClearForm', () => {
    it('blocks empty and repeated submits and recovers from transport failures', async () => {
        let state!: ReturnType<typeof useClearForm>
        mount({
            setup() {
                state = useClearForm()
                return () => null
            },
        })
        const post = vi.mocked(Nova.request().post)
        post.mockRejectedValue(new Error('offline'))
        await state.onSubmit()
        expect(post).not.toHaveBeenCalled()
        state.password.value = 'example'
        const pending = state.onSubmit()
        expect(state.isLoading.value).toBe(true)
        await state.onSubmit()
        await pending
        await flushPromises()
        expect(post).toHaveBeenCalledTimes(1)
        expect(state.isSubmitEnabled.value).toBe(true)
        expect(state.error.value).toBe('Could not reset 2FA. Try again.')
        expect(Nova.visit).not.toHaveBeenCalled()
    })
})
