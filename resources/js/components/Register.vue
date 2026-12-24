<template>
  <div class="n2">
    <section v-if="!recovery" class="n2-panel" aria-labelledby="n2-title">
      <header class="n2-header">
        <div class="n2-mark"><Icon type="shield-check" aria-hidden="true" /></div>
        <div>
          <h1 id="n2-title">{{ __("Two factor authentication") }}</h1>
          <p>{{ __("Use your password and a one-time code to sign in to the dashboard.") }}</p>
        </div>
      </header>

      <div class="n2-setup">
        <div class="n2-issuer">
          <div v-if="manual" class="n2-manual">
            <h2>{{ __("Manual setup key") }}</h2>
            <code dir="ltr">{{ secret }}</code>
            <p>{{ __("TOTP, SHA-1, 6 digits, 30 seconds") }}</p>
            <CopyButton :value="secret" />
          </div>
          <div v-else class="n2-qr">
            <div v-if="svg" role="img" :aria-label="__('Setup QR code')" v-html="qr_url"></div>
            <img v-else :src="qr_url" :alt="__('Setup QR code')" />
          </div>
          <button type="button" class="n2-link" @click="manual = !manual">
            <Icon :type="manual ? 'qrcode' : 'key'" aria-hidden="true" />
            {{ manual ? __("Show QR code") : __("Enter key manually") }}
          </button>
        </div>

        <div class="n2-steps">
          <div class="n2-step">
            <span aria-hidden="true">1</span>
            <div>
              <h2>{{ manual ? __("Enter the setup key") : __("Scan the QR code") }}</h2>
              <p>{{ __("Open your authenticator app and add a new account.") }}</p>
            </div>
          </div>
          <div class="n2-step">
            <span aria-hidden="true">2</span>
            <div>
              <h2>{{ __("Enter the code from the app") }}</h2>
              <OtpForm :verify="activate" :label="__('Activate 2FA')" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <section v-else class="n2-panel n2-compact n2-recovery" aria-labelledby="n2-title">
      <div class="n2-mark n2-success"><Icon type="shield-check" aria-hidden="true" /></div>
      <h1 id="n2-title" ref="title" tabindex="-1">{{ __("2FA is enabled") }}</h1>
      <p>{{ __("Save your recovery code. It is shown only once and lets you sign in if you lose access to the app.") }}</p>
      <div class="n2-backup">
        <h2>{{ __("Recovery Code") }}</h2>
        <code dir="ltr">{{ recovery }}</code>
        <div class="n2-actions">
          <CopyButton :value="recovery" />
          <a class="n2-btn n2-secondary" :href="downloadUrl" download="recover_code.txt">
            <Icon type="download" aria-hidden="true" />
            {{ __("Download") }}
          </a>
        </div>
      </div>
      <button class="n2-btn n2-primary" type="button" @click="finish">
        {{ __("I saved my recovery code") }}
        <Icon type="arrow-right" aria-hidden="true" />
      </button>
    </section>
  </div>
</template>

<script>
import CopyButton from "./CopyButton.vue";
import OtpForm from "./OtpForm.vue";

export default {
  components: { CopyButton, OtpForm },

  props: {
    qr_url: String,
    secret: String,
    svg: Boolean,
  },

  data() {
    return { manual: false, recovery: null, settingsUrl: null };
  },

  computed: {
    downloadUrl() {
      return "data:text/plain;charset=utf-8," + encodeURIComponent(this.recovery);
    },
  },

  methods: {
    async activate(otp) {
      const { data } = await Nova.request().post("/nova-vendor/nova-two-factor/confirm", { otp });
      this.recovery = data.recovery;
      this.settingsUrl = data.url;
      await this.$nextTick();
      this.$refs.title.focus();
    },

    finish() {
      Nova.visit(this.settingsUrl, { replace: true });
    },
  },
};
</script>
