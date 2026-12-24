<template>
  <div class="n2">
    <section class="n2-panel n2-compact" aria-labelledby="n2-title">
      <div class="n2-mark n2-warning">
        <Icon type="exclamation" aria-hidden="true" />
      </div>
      <h1 id="n2-title">{{ __("Reset 2FA?") }}</h1>
      <p>{{ __("Your app will be unlinked and your recovery code will expire. To enable 2FA again, scan a new QR code.") }}</p>
      <form class="n2-reset" @submit.prevent="reset">
        <label for="n2-password">{{ __("Current password") }}</label>
        <div class="n2-password" :class="{ 'n2-invalid': error }">
          <input
            id="n2-password"
            ref="password"
            v-model="password"
            :type="visible ? 'text' : 'password'"
            name="password"
            autocomplete="current-password"
            :readonly="loading"
            :aria-invalid="!!error"
            :aria-describedby="error ? 'n2-password-error' : null"
            required
            @input="error = ''"
          />
          <button
            class="n2-reveal"
            type="button"
            :aria-label="visible ? __('Hide password') : __('Show password')"
            @click="visible = !visible"
          >
            <Icon :type="visible ? 'eye-off' : 'eye'" aria-hidden="true" />
          </button>
        </div>
        <p v-if="error" id="n2-password-error" class="n2-error" role="alert">{{ error }}</p>
        <div class="n2-actions">
          <Link class="n2-btn n2-secondary" as="button" type="button" :disabled="loading" :href="$url('/nova-two-factor/settings')">
            {{ __("Cancel") }}
          </Link>
          <button type="submit" class="n2-btn n2-danger" :disabled="loading || !password">
            <span v-if="loading" class="n2-spinner" aria-hidden="true"></span>
            {{ __("Reset 2FA") }}
          </button>
        </div>
      </form>
    </section>
  </div>
</template>

<script>
export default {
  data() {
    return { password: "", visible: false, loading: false, error: "" };
  },

  mounted() {
    this.$refs.password.focus();
  },

  methods: {
    async reset() {
      if (this.loading || !this.password) return;

      this.loading = true;
      this.error = "";
      try {
        const { data } = await Nova.request().post("/nova-vendor/nova-two-factor/clear", {
          password: this.password,
        });
        Nova.success(data.message);
        Nova.visit("/nova-two-factor", { replace: true });
      } catch (error) {
        this.loading = false;
        this.error = error.response?.data?.errors?.password?.[0]
          || error.response?.data?.message
          || this.__("Could not reset 2FA. Try again.");
        this.$refs.password.focus();
        this.$refs.password.select();
      }
    },
  },
};
</script>
