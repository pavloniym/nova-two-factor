import { readFileSync } from 'node:fs'
import { runInNewContext } from 'node:vm'
import { describe, expect, it } from 'vitest'

describe('Blade theme', () => {
    it.each([
        ['dark', false, true],
        ['light', true, false],
        [undefined, true, true],
        [undefined, false, false],
    ] as const)('uses the Nova preference before the system theme (%#)', (novaTheme, matches, dark) => {
        const html = document.createElement('template')
        html.innerHTML = readFileSync('resources/views/layout/default.blade.php', 'utf8')
        const script = html.content.querySelector('script')!
        const documentElement = document.createElement('html')
        documentElement.classList.toggle('dark', !dark)
        runInNewContext(script.textContent!, {
            localStorage: novaTheme ? { novaTheme } : {},
            document: { documentElement },
            window: { matchMedia: () => ({ matches }) },
        })
        expect(documentElement.classList.contains('dark')).toBe(dark)
    })
})
