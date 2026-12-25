import { readFileSync } from 'node:fs'
import { runInNewContext } from 'node:vm'
import { describe, expect, it, vi } from 'vitest'

describe('Blade sign-in form', () => {
    it.each([
        ['12345', false],
        ['12345a', false],
        ['1234567', false],
        ['001234', true],
        ['000\u00a0123', true],
    ] as const)('auto-submits only a full code (%#)', (value, submitted) => {
        const template = readFileSync('resources/views/sign-in.blade.php', 'utf8')
        const html = document.createElement('template')
        html.innerHTML = template
        const input = html.content.querySelector('input[name=one_time_password]')!
        const script = html.content.querySelector('script')!
        const requestSubmit = vi.fn()
        const context = { value, form: { requestSubmit } }
        runInNewContext(script.textContent + ';' + input.getAttribute('oninput'), context)
        expect(requestSubmit).toHaveBeenCalledTimes(submitted ? 1 : 0)
    })
})
