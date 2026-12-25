import type { Component, DefineComponent } from 'vue'

interface NovaClient {
    post: (path: string, payload: object, options: { signal: AbortSignal }) => Promise<{ data: unknown }>
}

declare global {
    interface Window {
        LaravelNovaUi?: { Icon: Component }
    }

    const Nova: {
        booting: (callback: () => void) => void
        inertia: (name: string, component: Component) => void
        config: (name: 'translations') => Record<string, string>
        request: () => NovaClient
        url: (path: string) => string
        visit: (path: string, options: { replace: boolean }) => void
        success: (message: string) => void
        error: (message: string) => void
    }
}

declare module 'vue' {
    interface GlobalComponents {
        Link: DefineComponent<{ href: string; as: string; type?: string; disabled?: boolean }>
    }
}
