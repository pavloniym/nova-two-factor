import { describe, expect, it, vi } from 'vitest'
import { t } from '~/shared/lib/translate'

describe('t', () => {
    it('uses the Nova locale and falls back to the source key only when missing', () => {
        vi.spyOn(Nova, 'config').mockReturnValue({ Copy: 'Копировать', Copied: '' })
        expect(t('Copy')).toBe('Копировать')
        expect(t('Copied')).toBe('')
        expect(t('Cancel')).toBe('Cancel')
    })
})
