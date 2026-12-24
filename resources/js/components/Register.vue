<template>
  <LoadingView :loading="false">
    <heading class="mb-6">{{ __("Two factor auth (Google 2FA)") }}</heading>
    <LoadingCard :loading="false">
      <div v-if="!recovery" class="tw-grid lg:tw-grid-cols-2 tw-gap-4 p-4">
        <div>
          <p>
            {{ __("Scan the QR code or enter the setup key in your authenticator app.") }}
          </p>
          <details class="tw-my-4">
            <summary class="tw-cursor-pointer">{{ __("Manual setup key") }}</summary>
            <code class="tw-block tw-my-2 tw-break-all tw-select-all">{{ secret }}</code>
            <p>{{ __("TOTP, SHA-1, 6 digits, 30 seconds") }}</p>
          </details>
          <form @submit.prevent="confirmOtp">
            <label for="otp">{{ __("Enter the 6-digit code from your authenticator app.") }}</label>
            <br />
            <input
              id="otp"
              v-model="otp"
              :placeholder="__('Enter OTP here')"
              type="text"
              inputmode="numeric"
              autocomplete="one-time-code"
              :disabled="loading"
              required
              class="form-control form-input form-input-bordered tw-my-4"
            />
            <br />
            <DefaultButton type="submit" :disabled="loading || !validOtp">
              {{ __("Activate 2FA") }}
            </DefaultButton>
          </form>
        </div>
        <div class="tw-flex tw-justify-center tw-items-center">
          <img
            v-if="!svg"
            width="250"
            height="250"
            :src="qr_url"
            alt="QR"
            class="tw-shadow-md tw-p-5 tw-rounded-lg"
          />
          <div v-else v-html="qr_url"></div>
        </div>
      </div>
      <div v-else class="p-4">
        <h3 class="tw-my-2 tw-text-xl">{{ __("Recovery Code") }}</h3>
        <p class="tw-mb-3">
          {{ __("Save this code now. It is shown only once and is used to recover access if you lose your authenticator.") }}
        </p>
        <div class="tw-mb-4 tw-border-dashed tw-border-2 tw-p-4 tw-rounded-lg tw-text-center">
          <h2 class="tw-text-xl tw-select-all">{{ recovery }}</h2>
          <a
            class="tw-text-blue-700"
            @click.prevent="downloadAsText('recover_code.txt', recovery)"
            href="#"
          >{{ __("Download") }}</a>
        </div>
        <DefaultButton @click="finish">{{ __("I saved my recovery code") }}</DefaultButton>
      </div>
    </LoadingCard>
  </LoadingView>
</template>

<script>
export default {
  props: ["qr_url", "secret", "svg"],
  data() {
    return {
      otp: "",
      recovery: null,
      settingsUrl: null,
      loading: false,
    };
  },

  computed: {
    validOtp() {
      return /^\d{6}$/.test(this.otp.replace(/\s/g, ""));
    },
  },

  watch: {
    otp() {
      this.confirmOtp();
    },
  },

  methods: {
    confirmOtp() {
      if (this.loading || this.recovery || !this.validOtp) {
        return;
      }

      this.loading = true;
      Nova.request()
        .post("/nova-vendor/nova-two-factor/confirm", { otp: this.otp })
        .then((res) => {
          Nova.success(res.data.message);
          this.recovery = res.data.recovery;
          this.settingsUrl = res.data.url;
        })
        .catch((err) => {
          Nova.error(err.response?.data?.message || err.message);
        })
        .finally(() => {
          this.loading = false;
        });
    },

    finish() {
      Nova.visit(this.settingsUrl, { replace: true });
    },

    downloadAsText(filename, text) {
      var element = document.createElement("a");
      element.setAttribute(
        "href",
        "data:text/plain;charset=utf-8," + encodeURIComponent(text)
      );
      element.setAttribute("download", filename);

      element.style.display = "none";
      document.body.appendChild(element);

      element.click();

      document.body.removeChild(element);
    },
  },
};
</script>
