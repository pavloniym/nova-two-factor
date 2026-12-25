import { mount, flushPromises } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import CopyButton from '~/shared/components/ui/copy-button/CopyButton.vue'

describe('CopyButton', () => {
    it('copies the current value and resets feedback after the last click', async () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
        const write = vi.spyOn(navigator.clipboard, 'writeText').mockResolvedValue()
        const wrapper = mount(CopyButton, { props: { value: 'first' } })
        await wrapper.trigger('click')
        await vi.advanceTimersByTimeAsync(1500)
        await wrapper.setProps({ value: 'second' })
        await wrapper.trigger('click')
        await vi.advanceTimersByTimeAsync(1000)
        expect(write).toHaveBeenLastCalledWith('second')
        expect(wrapper.text()).toBe('Copied')
        await vi.advanceTimersByTimeAsync(1000)
        expect(wrapper.text()).toBe('Copy')
        await wrapper.trigger('click')
        wrapper.unmount()
        expect(vi.getTimerCount()).toBe(0)
    })

    it('offers manual copying when clipboard permission is denied', async () => {
        vi.spyOn(navigator.clipboard, 'writeText').mockRejectedValue(new Error('Denied'))
        const wrapper = mount(CopyButton, { props: { value: 'example' } })
        await wrapper.trigger('click')
        await flushPromises()
        expect(Nova.error).toHaveBeenCalledWith('Select the code and copy it manually.')
        expect(wrapper.text()).toBe('Copy')
    })
})
