import { describe, expect, it } from 'vitest'
import { TwoFactorClear, TwoFactorPrompt, TwoFactorRegister, TwoFactorSettings } from '~/modules/two-factor'

describe('Nova tool', () => {
    it('registers the four public pages under the Inertia names returned by PHP', async () => {
        await import('~/tool')
        expect(Nova.inertia).toHaveBeenCalledTimes(4)
        expect(Nova.inertia).toHaveBeenCalledWith('NovaTwoFactor.Register', TwoFactorRegister)
        expect(Nova.inertia).toHaveBeenCalledWith('NovaTwoFactor.Settings', TwoFactorSettings)
        expect(Nova.inertia).toHaveBeenCalledWith('NovaTwoFactor.Prompt', TwoFactorPrompt)
        expect(Nova.inertia).toHaveBeenCalledWith('NovaTwoFactor.Clear', TwoFactorClear)
    })
})
