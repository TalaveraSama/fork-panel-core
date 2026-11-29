<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '../services/api'

const enabled = ref(false)
const secret = ref('')
const uri = ref('')
const code = ref('')
const error = ref('')
const notice = ref('')
const loading = ref(true)

async function load(): Promise<void> {
  loading.value = true
  try {
    enabled.value = (await api.twoFactorStatus()).enabled
    error.value = ''
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load 2FA status'
  } finally {
    loading.value = false
  }
}

async function setup(): Promise<void> {
  error.value = ''
  notice.value = ''
  try {
    const response = await api.twoFactorSetup()
    secret.value = response.secret
    uri.value = response.otpauth_uri
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Setup failed'
  }
}

async function confirm(): Promise<void> {
  try {
    enabled.value = (await api.twoFactorConfirm(code.value)).enabled
    secret.value = ''
    uri.value = ''
    code.value = ''
    notice.value = 'Two-factor authentication enabled.'
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Invalid code'
  }
}

async function disable(): Promise<void> {
  if (!window.confirm('Disable two-factor authentication?')) return
  try {
    enabled.value = (await api.twoFactorDisable(code.value)).enabled
    code.value = ''
    notice.value = 'Two-factor authentication disabled.'
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Invalid code'
  }
}

onMounted(load)
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>
    <div v-if="notice" class="notice">{{ notice }}</div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Two-factor authentication</h2>
          <p class="muted">TOTP compatible with any authenticator app.</p>
        </div>
        <span :class="['pill', enabled ? 'ok' : 'warn']">{{ enabled ? 'enabled' : 'disabled' }}</span>
      </div>

      <template v-if="loading">
        <p class="muted">Checking status…</p>
      </template>

      <template v-else-if="!enabled">
        <button v-if="!secret" class="primary" @click="setup">Start setup</button>
        <template v-else>
          <p>Add this secret to your authenticator, then confirm with a generated code.</p>
          <p><code class="secret">{{ secret }}</code></p>
          <p class="muted">URI: <code>{{ uri }}</code></p>
          <label>
            Code
            <input v-model="code" inputmode="numeric" placeholder="123456" />
          </label>
          <button class="primary" @click="confirm">Enable 2FA</button>
        </template>
      </template>

      <template v-else>
        <p>Enter a current code to disable 2FA.</p>
        <label>
          Code
          <input v-model="code" inputmode="numeric" placeholder="123456" />
        </label>
        <button class="secondary" @click="disable">Disable 2FA</button>
      </template>
    </div>
  </section>
</template>

<style scoped>
.secret { font-size: 1.1rem; letter-spacing: 0.06em; user-select: all; }
</style>
