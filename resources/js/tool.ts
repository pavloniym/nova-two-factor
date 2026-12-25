// Components
import { TwoFactorClear, TwoFactorPrompt, TwoFactorRegister, TwoFactorSettings } from '~/modules/two-factor'

Nova.booting(() => {
    Nova.inertia('NovaTwoFactor.Register', TwoFactorRegister)
    Nova.inertia('NovaTwoFactor.Settings', TwoFactorSettings)
    Nova.inertia('NovaTwoFactor.Prompt', TwoFactorPrompt)
    Nova.inertia('NovaTwoFactor.Clear', TwoFactorClear)
})
