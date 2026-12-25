import { effectScope, reactive } from 'vue'
import { describe, expect, it } from 'vitest'
import { useRegistration } from '~/modules/two-factor/features/register/composables/use-registration'

describe('useRegistration', () => {
    it('reads current Inertia props and cannot finish before server confirmation', () => {
        const scope = effectScope()
        const props = reactive({ svg: false, qr_url: '/first', secret: 'first' })
        const form = scope.run(() => useRegistration(props))!
        expect(form.registration.value.qrUrl).toBe('/first')
        Object.assign(props, { qr_url: '/next', secret: 'next' })
        expect(form.registration.value).toEqual({ qrUrl: '/next', secret: 'next' })
        form.onFinish()
        expect(Nova.visit).not.toHaveBeenCalled()
        scope.stop()
    })
})
