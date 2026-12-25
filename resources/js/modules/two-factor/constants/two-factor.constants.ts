export const OTP_LENGTH = 6
export const OTP_PATTERN = `[0-9]{${OTP_LENGTH}}`

export const TWO_FACTOR_PATHS = {
    register: '/nova-two-factor',
    settings: '/nova-two-factor/settings',
    clear: '/nova-two-factor/clear',
} as const
