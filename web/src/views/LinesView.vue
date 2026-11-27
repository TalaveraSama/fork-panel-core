<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { api, type Line } from '../services/api'

const lines = ref<Line[]>([])
const loading = ref(true)
const error = ref('')
const showForm = ref(false)
const createdSecret = ref<{ username: string; secret: string } | null>(null)
const form = reactive({
  username: '',
  password: '',
  max_connections: 1,
  expires_at: '',
})

const activeCount = computed(() => lines.value.filter((line) => line.status === 'active').length)

async function load(): Promise<void> {
  loading.value = true
  try {
    lines.value = (await api.lines()).data
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load lines'
  } finally {
    loading.value = false
  }
}

async function create(): Promise<void> {
  error.value = ''
  try {
    const line = await api.createLine({
      username: form.username,
      password: form.password,
      max_connections: form.max_connections,
      expires_at: form.expires_at || null,
    })
    createdSecret.value = { username: line.username, secret: line.secret }
    form.username = ''
    form.password = ''
    form.expires_at = ''
    showForm.value = false
    await load()
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to create line'
  }
}

async function toggle(line: Line): Promise<void> {
  await api.updateLine(line.id, { status: line.status === 'active' ? 'disabled' : 'active' })
  await load()
}

async function editLimit(line: Line): Promise<void> {
  const raw = window.prompt('Max connections (1–100)', String(line.max_connections))
  if (raw === null) return
  await api.updateLine(line.id, { max_connections: Number(raw) })
  await load()
}

async function remove(line: Line): Promise<void> {
  if (!window.confirm(`Delete line ${line.username}?`)) return
  await api.deleteLine(line.id)
  await load()
}

function formatDate(value: string | null): string {
  return value ? new Date(value).toLocaleDateString() : 'Never'
}

onMounted(load)
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>
    <div v-if="createdSecret" class="notice">
      <strong>Line created.</strong>
      Save these credentials now — the secret is not stored in clear text.
      <code>{{ createdSecret.username }} / {{ createdSecret.secret }}</code>
      <button class="link-button" @click="createdSecret = null">Dismiss</button>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Lines</h2>
          <p class="muted">{{ activeCount }} active of {{ lines.length }}</p>
        </div>
        <button class="primary" @click="showForm = !showForm">{{ showForm ? 'Cancel' : 'New line' }}</button>
      </div>

      <form v-if="showForm" class="form-grid" @submit.prevent="create">
        <label>
          Username
          <input v-model="form.username" required minlength="3" pattern="[A-Za-z0-9_.\-]+" />
        </label>
        <label>
          Password
          <input v-model="form.password" type="text" minlength="8" required />
        </label>
        <label>
          Max connections
          <input v-model.number="form.max_connections" type="number" min="1" max="100" />
        </label>
        <label>
          Expires
          <input v-model="form.expires_at" type="date" />
        </label>
        <button class="primary" type="submit">Create line</button>
      </form>

      <table class="table">
        <thead>
          <tr>
            <th>Username</th>
            <th>Status</th>
            <th>Connections</th>
            <th>Expires</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="line in lines" :key="line.id">
            <td><strong>{{ line.username }}</strong></td>
            <td><span :class="['badge', line.status]">{{ line.status }}</span></td>
            <td>{{ line.max_connections }}</td>
            <td>{{ formatDate(line.expires_at) }}</td>
            <td class="actions">
              <button class="link-button" @click="editLimit(line)">Limit</button>
              <button class="link-button" @click="toggle(line)">{{ line.status === 'active' ? 'Disable' : 'Enable' }}</button>
              <button class="link-button danger" @click="remove(line)">Delete</button>
            </td>
          </tr>
          <tr v-if="!loading && lines.length === 0">
            <td colspan="5" class="muted">No lines yet.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
