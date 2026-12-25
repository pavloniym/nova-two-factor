// Types
import type { Activation, OtpPayload, ResetPayload, SignInSetting, TogglePayload } from '../types/two-factor.types'

// Composables
import { useApi } from '~/shared/composables/use-api'
import { useTwoFactorTransformer } from '../transformers/two-factor.transformer'

const BASE_URL = '/nova-vendor/nova-two-factor'

export const useTwoFactorApi = () => {
    const { makeRequest } = useApi()
    const transform = useTwoFactorTransformer()

    const confirm = ({ otp }: OtpPayload): Promise<Activation> =>
        makeRequest({
            url: `${BASE_URL}/confirm`,
            payload: { otp },
            transform: transform.confirm,
        })

    const toggle = ({ isEnabled, otp }: TogglePayload): Promise<SignInSetting> =>
        makeRequest({
            url: `${BASE_URL}/toggle`,
            payload: { status: isEnabled, otp },
            transform: (data) => transform.toggle(data, isEnabled),
        })

    const prompt = ({ otp }: OtpPayload): Promise<void> =>
        makeRequest({
            url: `${BASE_URL}/validatePrompt`,
            payload: { one_time_password: otp },
            transform: transform.prompt,
        })

    const clear = ({ password }: ResetPayload): Promise<string> =>
        makeRequest({
            url: `${BASE_URL}/clear`,
            payload: { password },
            transform: transform.clear,
        })

    return { confirm, toggle, prompt, clear }
}
