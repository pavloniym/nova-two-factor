<template>
  <form class="n2-otp" novalidate @submit.prevent="submit" :aria-busy="loading">
    <div class="n2-digits" :class="{ 'n2-invalid': error }" dir="ltr">
      <span
        v-for="i in 6"
        :key="i"
        aria-hidden="true"
        :class="{ 'n2-current': i === Math.min(otp.length + 1, 6), 'n2-empty': i > otp.length }"
      ></span>
      <input
        ref="input"
        :value="otp"
        type="text"
        name="one_time_password"
        inputmode="numeric"
        autocomplete="one-time-code"
        pattern="[0-9]{6}"
        :aria-label="__('Enter the 6-digit code from your authenticator app.')"
        :aria-invalid="!!error"
        :aria-describedby="error ? 'n2-otp-error' : null"
        :readonly="loading"
        required
        @input="update"
        @paste="paste"
      />
    </div>
    <p v-if="error" id="n2-otp-error" role="alert" class="n2-error">{{ error }}</p>
    <button class="n2-btn n2-primary" type="submit" :disabled="loading">
      <span v-if="loading" class="n2-spinner" aria-hidden="true"></span>
      {{ loading ? __("Verifying…") : label }}
      <Icon v-if="!loading" type="arrow-right" aria-hidden="true" />
    </button>
  </form>
</template>

<script>
export default {
  props: {
    verify: { type: Function, required: true },
    label: { type: String, required: true },
    autofocus: Boolean,
  },

  data() {
    return { otp: "", loading: false, error: "" };
  },

  mounted() {
    if (this.autofocus) this.$refs.input.focus();
  },

  methods: {
    paste(event) {
      const code = event.clipboardData?.getData("text").replace(/\s/g, "");
      if (!/^\d{6}$/.test(code) || this.loading) return;

      event.preventDefault();
      this.otp = code;
      this.submit();
    },

    update(event) {
      const value = event.target.value.replace(/\s/g, "");
      if (!/^\d{0,6}$/.test(value)) {
        event.target.value = this.otp;
        this.error = this.__("Enter exactly six digits.");
        return;
      }

      if (event.target.value !== value) event.target.value = value;
      this.otp = value;
      this.error = "";
      if (value.length === 6) this.submit();
    },

    async submit() {
      if (this.loading) return;
      if (this.otp.length !== 6) {
        this.error = this.__("Enter exactly six digits.");
        this.$refs.input.focus();
        return;
      }

      this.loading = true;
      this.error = "";
      try {
        await this.verify(this.otp);
      } catch (error) {
        this.loading = false;
        this.error = error.response?.data?.message || this.__("Could not verify the code. Try again.");
        this.otp = "";
        await this.$nextTick();
        this.$refs.input?.focus();
      }
    },
  },
};
</script>
