import { effectScope } from 'vue'
import { describe, expect, it, vi } from 'vitest'
import { useTwoFactorApi } from '~/modules/two-factor/api/two-factor.api'

describe('useTwoFactorApi', () => {
    it('sends each payload using its PHP field names and normalizes responses', async () => {
        const scope = effectScope()
        const api = scope.run(useTwoFactorApi)!
        const post = vi.mocked(Nova.request().post)
        post.mockResolvedValueOnce({ data: { recovery: 'recovery', url: '/settings' } })
            .mockResolvedValueOnce({ data: { enabled: false, message: 'Off' } })
            .mockResolvedValueOnce({ data: [] })
            .mockResolvedValueOnce({ data: { message: 'Cleared' } })
        const otp = '012345'
        await expect(api.confirm({ otp })).resolves.toEqual({ recoveryCode: 'recovery', settingsUrl: '/settings' })
        await expect(api.toggle({ isEnabled: false, otp })).resolves.toEqual({ isEnabled: false, message: 'Off' })
        await expect(api.prompt({ otp })).resolves.toBeUndefined()
        await expect(api.clear({ password: 'demo' })).resolves.toBe('Cleared')
        expect(post.mock.calls.map(([url, payload]) => [url, payload])).toEqual([
            ['/nova-vendor/nova-two-factor/confirm', { otp }],
            ['/nova-vendor/nova-two-factor/toggle', { status: false, otp }],
            ['/nova-vendor/nova-two-factor/validatePrompt', { one_time_password: otp }],
            ['/nova-vendor/nova-two-factor/clear', { password: 'demo' }],
        ])
        scope.stop()
    })
})
