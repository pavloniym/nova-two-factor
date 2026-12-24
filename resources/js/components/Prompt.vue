<template>
  <div class="n2">
    <section class="n2-panel n2-compact" aria-labelledby="n2-title">
      <div class="n2-mark"><Icon type="lock-closed" aria-hidden="true" /></div>
      <h1 id="n2-title">{{ __("Confirm your identity") }}</h1>
      <p>{{ __("To continue, enter the six-digit code from your authenticator app.") }}</p>
      <OtpForm :verify="verify" :label="__('Confirm')" autofocus />
    </section>
  </div>
</template>

<script>
import OtpForm from "./OtpForm.vue";

export default {
  components: { OtpForm },
  props: { referer: { type: String, required: true } },

  methods: {
    async verify(otp) {
      await Nova.request().post("/nova-vendor/nova-two-factor/validatePrompt", {
        one_time_password: otp,
      });
      window.location.assign(this.referer);
    },
  },
};
</script>
