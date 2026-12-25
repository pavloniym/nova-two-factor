import { describe, expect, it } from 'vitest'
import { getRequestError } from '~/shared/lib/request-error'

describe('getRequestError', () => {
    it.each([
        null,
        new Error('offline'),
        { response: { status: 302 } },
        { response: { status: 500, data: { message: 'private' } } },
        { response: { status: 422 } },
        { response: { status: 422, data: { message: ' ' } } },
        { response: { status: 403, data: { message: [] } } },
    ])('keeps the safe fallback for missing or unexpected responses (%#)', (error) => {
        expect(getRequestError(error, 'Try again')).toBe('Try again')
    })

    it('prefers the requested field and otherwise returns a client error message', () => {
        const error = { response: { status: 422, data: { message: 'Invalid input', errors: { otp: ['Wrong code'] } } } }
        expect(getRequestError(error, 'Retry', 'otp')).toBe('Wrong code')
        expect(getRequestError(error, 'Retry', 'password')).toBe('Invalid input')
        expect(getRequestError(error, 'Retry')).toBe('Invalid input')
    })
})
