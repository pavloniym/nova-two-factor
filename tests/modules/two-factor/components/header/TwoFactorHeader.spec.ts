import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import TwoFactorHeader from '~/modules/two-factor/components/header/TwoFactorHeader.vue'

describe('TwoFactorHeader', () => {
    it('associates the shared title with the page and renders its status slot', () => {
        const header = mount(TwoFactorHeader, { slots: { default: 'Enabled' } })
        expect(header.get('#n2-title').text()).toBe('Two factor authentication')
        expect(header.text()).toContain('Enabled')
    })
})
