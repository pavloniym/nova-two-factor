<template>
  <div class="n2">
    <section class="n2-panel" aria-labelledby="n2-title">
      <header class="n2-header">
        <div class="n2-mark" :class="active ? 'n2-success' : 'n2-muted'">
          <Icon :type="active ? 'shield-check' : 'shield-exclamation'" aria-hidden="true" />
        </div>
        <div>
          <h1 id="n2-title">{{ __("Two factor authentication") }}</h1>
          <p class="n2-status" :class="{ 'n2-active': active && !changed }" role="status">
            {{ changed ? __("Unsaved changes") : active ? __("Protection is on") : __("Protection is off") }}
          </p>
        </div>
      </header>

      <form class="n2-setting" @submit.prevent="save">
        <div class="n2-row">
          <div>
            <h2 id="n2-switch-label">{{ __("Request a code at sign-in") }}</h2>
            <p id="n2-switch-help">
              {{ status ? __("Use your password and a one-time code to sign in to the dashboard.") : __("Only your password will be required. The app will stay linked.") }}
            </p>
          </div>
          <button
            type="button"
            class="n2-switch"
            role="switch"
            :aria-checked="status"
            aria-labelledby="n2-switch-label"
            aria-describedby="n2-switch-help"
            :disabled="loading"
            @click="toggle"
          ></button>
        </div>
        <p v-if="error" class="n2-error" role="alert">{{ error }}</p>
        <div v-if="changed" class="n2-actions">
          <button type="button" class="n2-btn n2-secondary" :disabled="loading" @click="toggle">
            {{ __("Cancel") }}
          </button>
          <button type="submit" class="n2-btn n2-primary" :disabled="loading">
            <span v-if="loading" class="n2-spinner" aria-hidden="true"></span>
            {{ status ? __("Enable 2FA") : __("Disable 2FA") }}
          </button>
        </div>
      </form>

      <div class="n2-row n2-setting">
        <div>
          <h2>{{ __("Change authenticator app") }}</h2>
          <p>{{ __("Reset 2FA to link a new device or app. Your current recovery code will expire.") }}</p>
        </div>
        <Link class="n2-btn n2-secondary n2-danger-text" :href="$url('/nova-two-factor/clear')" as="button" :disabled="loading">
          <Icon type="refresh" aria-hidden="true" />
          {{ __("Reset 2FA") }}
        </Link>
      </div>
    </section>
  </div>
</template>

<script>
export default {
  props: { enabled: Boolean },

  data() {
    return { active: this.enabled, status: this.enabled, loading: false, error: "" };
  },

  computed: {
    changed() {
      return this.status !== this.active;
    },
  },

  methods: {
    toggle() {
      this.status = !this.status;
      this.error = "";
    },

    async save() {
      if (!this.changed || this.loading) return;

      this.loading = true;
      this.error = "";
      try {
        const { data } = await Nova.request().post("/nova-vendor/nova-two-factor/toggle", {
          status: this.status,
        });
        this.active = this.status;
        Nova.success(data.message);
      } catch (error) {
        this.error = error.response?.data?.message || this.__("Could not save your settings. Try again.");
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>
