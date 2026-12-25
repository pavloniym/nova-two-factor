import { effectScope } from 'vue'
import { describe, expect, it, vi } from 'vitest'
import { useApi } from '~/shared/composables/use-api'

describe('useApi', () => {
    it('unwraps the Nova response and cancels outstanding requests when the scope closes', async () => {
        const post = vi.mocked(Nova.request().post)
        post.mockResolvedValueOnce({ data: { enabled: false } })
        const scope = effectScope()
        const api = scope.run(useApi)!
        const result = await api.makeRequest({ url: '/demo', payload: {}, transform: (data) => ({ value: data }) })
        expect(result).toEqual({ value: { enabled: false } })
        const { signal } = post.mock.calls[0][2]
        expect(signal.aborted).toBe(false)
        scope.stop()
        expect(signal.aborted).toBe(true)
    })
})
