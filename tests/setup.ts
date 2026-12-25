import { config, enableAutoUnmount } from '@vue/test-utils'
import { afterEach, beforeEach, vi } from 'vitest'
import { h } from 'vue'

config.global.components = {
    Icon: () => h('i'),
    Link: (_, { attrs, slots }) => h('a', attrs, slots.default?.()),
}
enableAutoUnmount(afterEach)

beforeEach(() => {
    const post = vi.fn()
    vi.stubGlobal('Nova', {
        booting: (callback) => callback(),
        inertia: vi.fn(),
        config: () => ({}),
        request: () => ({ post }),
        url: (path) => '/nova' + path,
        visit: vi.fn(),
        success: vi.fn(),
        error: vi.fn(),
    } satisfies typeof Nova)
})

afterEach(() => {
    vi.useRealTimers()
    document.body.replaceChildren()
})
