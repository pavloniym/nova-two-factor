type RequestError = {
    response?: {
        status?: number
        data?: { message?: unknown; errors?: Record<string, unknown> }
    }
}

export const getRequestError = (error: unknown, fallback: string, field?: string): string => {
    const response = (error as RequestError | null)?.response
    if (!response?.status || response.status < 400 || response.status >= 500) return fallback

    const errors = field ? response.data?.errors?.[field] : null
    const message = Array.isArray(errors) ? errors[0] : response.data?.message

    return typeof message === 'string' && message.trim() ? message : fallback
}
