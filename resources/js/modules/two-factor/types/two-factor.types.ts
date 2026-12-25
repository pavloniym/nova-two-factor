export type RegistrationDto = {
    qr_url: string
    secret: string
    svg: boolean
}

export type Registration = {
    qrUrl: string
    secret: string
}

export type Activation = {
    recoveryCode: string
    settingsUrl: string
}

export type SignInSetting = {
    isEnabled: boolean
    message: string
}

export type OtpPayload = { otp: string }
export type TogglePayload = OtpPayload & { isEnabled: boolean }
export type ResetPayload = { password: string }
export type VerifyOtp = (otp: string) => Promise<void>
