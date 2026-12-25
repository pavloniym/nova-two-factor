// Composables
import { onScopeDispose } from 'vue'

interface RequestOptions<T> {
    url: string
    payload: object
    transform: (data: unknown) => T
}

export const useApi = () => {
    const controller = new AbortController()

    const makeRequest = async <T>({ url, payload, transform }: RequestOptions<T>): Promise<T> => {
        const { data } = await Nova.request().post(url, payload, { signal: controller.signal })

        return transform(data)
    }

    onScopeDispose(() => controller.abort())

    return { makeRequest }
}
