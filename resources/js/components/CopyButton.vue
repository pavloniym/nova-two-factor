<template>
  <button type="button" class="n2-btn n2-secondary" @click="copy" aria-live="polite">
    <Icon :type="copied ? 'check' : 'document-duplicate'" aria-hidden="true" />
    {{ copied ? __("Copied") : __("Copy") }}
  </button>
</template>

<script>
export default {
  props: { value: { type: String, required: true } },

  data() {
    return { copied: false, timer: null };
  },

  beforeUnmount() {
    clearTimeout(this.timer);
  },

  methods: {
    async copy() {
      try {
        await navigator.clipboard.writeText(this.value);
        this.copied = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.copied = false), 2000);
      } catch {
        Nova.error(this.__("Select the code and copy it manually."));
      }
    },
  },
};
</script>
