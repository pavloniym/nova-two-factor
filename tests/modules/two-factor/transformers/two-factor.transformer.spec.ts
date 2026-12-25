import { describe, expect, it } from 'vitest'
import { useTwoFactorTransformer } from '~/modules/two-factor/transformers/two-factor.transformer'

describe('useTwoFactorTransformer', () => {
    const transform = useTwoFactorTransformer()

    it('encodes the offline image without changing the manual secret', () => {
        const qr_url = '<svg><path fill="#fff" /></svg>'
        const registration = transform.registration({ qr_url, svg: true, secret: 'ABC' })
        expect(registration.qrUrl).toBe('data:image/svg+xml;charset=utf-8,' + encodeURIComponent(qr_url))
        expect(registration.secret).toBe('ABC')
    })

    it('keeps external QR URLs intact', () => {
        const qr_url = 'https://example.test/qr?data=encoded'
        expect(transform.registration({ qr_url, svg: false, secret: 'ABC' }).qrUrl).toBe(qr_url)
    })

    it.each([null, '<html>login</html>', {}, { recovery: 'code', url: '' }, { recovery: 123, url: '/settings' }])(
        'rejects incomplete activation responses (%#)',
        (data) => {
            expect(() => transform.confirm(data)).toThrow()
        },
    )

    it('rejects contradictory settings and unexpected prompt or reset responses', () => {
        expect(() => transform.toggle({ enabled: true, message: 'ok' }, false)).toThrow('Unexpected 2FA status')
        expect(() => transform.prompt('redirect')).toThrow('Invalid 2FA response')
        expect(() => transform.clear({ message: null })).toThrow('Missing 2FA response field')
    })
})
