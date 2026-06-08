<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-100">
        <div class="bg-white p-8 rounded shadow-md w-full max-w-sm">
            <h2 class="text-2xl font-bold mb-2">Password Required</h2>
            <p class="text-gray-600 mb-6">This shared collection is password-protected.</p>

            <form @submit.prevent="submit">
                <input
                    v-model="password"
                    type="password"
                    class="input w-full mb-4"
                    placeholder="Enter password"
                    autofocus />

                <p v-if="error" class="text-red-500 text-sm mb-4">{{ error }}</p>

                <button
                    type="submit"
                    class="w-full bg-orange-600 text-white font-medium py-2 rounded hover:bg-orange-700"
                    :disabled="loading">
                    {{ loading ? 'Verifying...' : 'Submit' }}
                </button>
            </form>
        </div>
    </div>
</template>

<script>
export default {
    data() {
        return {
            password: '',
            error: '',
            loading: false,
        }
    },
    computed: {
        token() {
            return this.$route.query.token
        },
    },
    created() {
        if (!this.token) {
            this.$router.push({ path: '/login' })
        }
    },
    methods: {
        submit() {
            if (!this.password) {
                this.error = 'Please enter a password.'
                return
            }
            this.loading = true
            this.error = ''
            this.$store
                .dispatch('auth/verifySharePassword', {
                    token: this.token,
                    password: this.password,
                })
                .then(() => {
                    this.$router.push({ path: '/s', query: { token: this.token } })
                })
                .catch(() => {
                    this.error = 'Invalid password.'
                    this.loading = false
                })
        },
    },
}
</script>
