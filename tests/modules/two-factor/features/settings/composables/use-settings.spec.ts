import { effectScope, ref } from 'vue'
import { describe, expect, it, vi } from 'vitest'
import { useSettings } from '~/modules/two-factor/features/settings/composables/use-settings'

describe('useSettings', () => {
    it('ignores unchanged, duplicate and concurrent operations', async () => {
        const post = vi.mocked(Nova.request().post)
        post.mockResolvedValue({ data: { enabled: true, message: 'Saved' } })
        const scope = effectScope()
        const state = scope.run(() => useSettings(ref(false)))!
        await state.onSave('123456')
        expect(post).not.toHaveBeenCalled()
        state.onToggle()
        const first = state.onSave('123456')
        expect(state.isSaving.value).toBe(true)
        state.onToggle()
        expect(state.hasChanges.value).toBe(true)
        await state.onSave('123456')
        await first
        expect(post).toHaveBeenCalledTimes(1)
        expect(state.isSaving.value).toBe(false)
        expect(state.isActive.value).toBe(true)
        scope.stop()
    })

    it('does not commit a contradictory status returned by the server', async () => {
        const scope = effectScope()
        const state = scope.run(() => useSettings(ref(true)))!
        vi.mocked(Nova.request().post).mockResolvedValue({ data: { enabled: true, message: 'Unexpected' } })
        state.onToggle()
        await expect(state.onSave('012345')).rejects.toThrow('Unexpected 2FA status')
        expect(state.isActive.value).toBe(true)
        expect(state.hasChanges.value).toBe(true)
        expect(state.isSaving.value).toBe(false)
        expect(Nova.success).not.toHaveBeenCalled()
        scope.stop()
    })
})
