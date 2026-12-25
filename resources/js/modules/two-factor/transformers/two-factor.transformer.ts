// Types
import type { Activation, Registration, RegistrationDto, SignInSetting } from '../types/two-factor.types'

const readResponse = (data: unknown): Record<string, unknown> => {
    if (!data || typeof data !== 'object') throw new Error('Invalid 2FA response')

    return data as Record<string, unknown>
}

const readString = (value: unknown): string => {
    if (typeof value !== 'string' || !value) throw new Error('Missing 2FA response field')

    return value
}

export const useTwoFactorTransformer = () => {
    const registration = ({ qr_url, svg, secret }: RegistrationDto): Registration => ({
        secret,
        qrUrl: svg ? 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(qr_url) : qr_url,
    })

    const confirm = (data: unknown): Activation => {
        const { recovery, url } = readResponse(data)

        return { recoveryCode: readString(recovery), settingsUrl: readString(url) }
    }

    const toggle = (data: unknown, isEnabled: boolean): SignInSetting => {
        const { enabled, message } = readResponse(data)
        if (enabled !== isEnabled) throw new Error('Unexpected 2FA status')

        return { isEnabled, message: readString(message) }
    }

    const clear = (data: unknown) => readString(readResponse(data).message)

    const prompt = (data: unknown): void => {
        readResponse(data)
    }

    return { registration, confirm, toggle, clear, prompt }
}
