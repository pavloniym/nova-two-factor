<template>
    <div>
        <form @submit.prevent="auth()" class="bg-white dark:bg-gray-800 shadow rounded-lg p-8 max-w-[25rem] mx-auto">
            <h2 class="text-2xl text-center font-normal mb-6 text-90">
                {{ __('Two factor authentication') }}
            </h2>

            <DividerLine />

            <div class="mb-6">
                <label class="block mb-2" for="otp">{{ __('One time password') }}</label>
                <input v-model="otp" class="form-control form-input form-input-bordered w-full"
                    inputmode="numeric" autocomplete="one-time-code" id="otp" type="text" name="otp" ref="otp" autofocus="" required />

                <HelpText class="mt-2 text-red-500" v-if="error">
                    {{ error }}
                </HelpText>
            </div>

            <DefaultButton class="w-full flex justify-center" type="submit" :disabled="loading">
                <span>
                    {{ __('Authenticate') }}
                </span>
            </DefaultButton>

        </form>
    </div>
</template>

<script>
export default {
    props: ['referer'],
    data() {
        return {
            otp: '',
            loading: false,
            error: null
        }
    },

    mounted() {
        this.$nextTick(() => this.$refs.otp.focus())
    },

    watch: {
        otp(value) {
            if (/^\d{6}$/.test(value.replace(/\s/g, ''))) {
                this.auth()
            }
        }
    },

    methods: {
        auth() {
            if (this.loading) {
                return
            }
            this.loading = true
            let self = this
            Nova.request().post('/nova-vendor/nova-two-factor/validatePrompt', {
                one_time_password: this.otp
            })
                .then(res => {
                    window.location.href = self.referer
                })
                .catch(e => {
                    this.loading = false
                    this.error = e.response?.data?.message || e.message
                })
        }
    }
}
</script>
