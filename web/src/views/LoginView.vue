<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const email = ref('')
const password = ref('')
const code = ref('')
const error = ref('')

async function submit(): Promise<void> {
  error.value = ''
  try {
    await auth.login(email.value, password.value, code.value)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    await router.push(redirect)
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Login failed'
  }
}
</script>

<template>
  <div class="login-page">
    <div class="login-card">
      <div class="brand login-brand">
        <span class="brand-mark">F</span>
        <div>
          <strong>Fork Panel</strong>
          <small>Core</small>
        </div>
      </div>
      <h1>Sign in</h1>
      <p class="muted">Clean-room control plane. Tenant-scoped access.</p>

      <form @submit.prevent="submit">
        <label>
          Email
          <input v-model="email" type="email" autocomplete="username" required />
        </label>
        <label>
          Password
          <input v-model="password" type="password" autocomplete="current-password" required />
        </label>
        <label>
          2FA code <small class="muted">(if enabled)</small>
          <input v-model="code" inputmode="numeric" autocomplete="one-time-code" placeholder="123456" />
        </label>
        <p v-if="error" class="error">{{ error }}</p>
        <button type="submit" class="primary" :disabled="auth.loading">
          {{ auth.loading ? 'Signing in…' : 'Sign in' }}
        </button>
      </form>
    </div>
  </div>
</template>
