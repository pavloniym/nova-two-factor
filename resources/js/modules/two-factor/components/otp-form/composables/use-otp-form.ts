// Types
import type { VerifyOtp } from '../../../types/two-factor.types'

// Composables
import { computed, nextTick, onMounted, ref } from 'vue'

// Constants
import { OTP_LENGTH } from '../../../constants/two-factor.constants'

// Utils
import { getRequestError } from '~/shared/lib/request-error'
import { t } from '~/shared/lib/translate'

interface OtpFormOptions {
    verify: VerifyOtp
    shouldAutofocus: boolean
    shouldAutoSubmit: boolean
}

export const useOtpForm = (options: OtpFormOptions) => {
    const input = ref<HTMLInputElement | null>(null)
    const otp = ref('')
    const error = ref('')
    const isLoading = ref(false)

    const digits = computed(() =>
        Array.from({ length: OTP_LENGTH }, (_, index) => ({
            index,
            isEmpty: index >= otp.value.length,
            isCurrent: index === Math.min(otp.value.length, OTP_LENGTH - 1),
        })),
    )

    const onSubmit = async () => {
        if (isLoading.value) return
        if (otp.value.length !== OTP_LENGTH) {
            error.value = t('Enter exactly six digits.')
            input.value?.focus()
            return
        }

        isLoading.value = true
        error.value = ''

        try {
            await options.verify(otp.value)
        } catch (reason) {
            otp.value = ''
            error.value = getRequestError(reason, t('Could not verify the code. Try again.'), 'otp')
            await nextTick()
            input.value?.focus()
        } finally {
            isLoading.value = false
        }
    }

    const setCode = (code: string) => {
        otp.value = code
        error.value = ''
        if (options.shouldAutoSubmit && code.length === OTP_LENGTH) void onSubmit()
    }

    const onInput = (event: Event) => {
        const field = event.target as HTMLInputElement
        const code = field.value.replace(/\s/g, '')

        if (isLoading.value || /\D/.test(code) || code.length > OTP_LENGTH) {
            field.value = otp.value
            error.value = t('Enter exactly six digits.')
            return
        }

        if (field.value !== code) field.value = code
        setCode(code)
    }

    const onPaste = (event: ClipboardEvent) => {
        const code = event.clipboardData?.getData('text').replace(/\s/g, '')
        if (!code || code.length !== OTP_LENGTH || /\D/.test(code) || isLoading.value) return

        event.preventDefault()
        setCode(code)
    }

    onMounted(() => {
        if (options.shouldAutofocus) input.value?.focus()
    })

    return { input, otp, error, digits, isLoading, onInput, onPaste, onSubmit }
}
