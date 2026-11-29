<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api, type AuditEntry } from '../services/api'

const entries = ref<AuditEntry[]>([])
const loading = ref(true)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  try {
    const response = await api.audit()
    entries.value = response.data
    error.value = ''
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load audit log'
  } finally {
    loading.value = false
  }
}

function statusClass(status: number): string {
  if (status >= 500) return 'pill danger'
  if (status >= 400) return 'pill warn'
  return 'pill ok'
}

onMounted(load)
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Audit log</h2>
          <p class="muted">Mutating API calls with actor, IP and result. Bodies are never stored.</p>
        </div>
        <button class="secondary" @click="load">Refresh</button>
      </div>

      <table class="table">
        <thead>
          <tr>
            <th>Time</th>
            <th>Actor</th>
            <th>Method</th>
            <th>Path</th>
            <th>Status</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="entry in entries" :key="entry.id">
            <td>{{ new Date(entry.created_at).toLocaleString() }}</td>
            <td>{{ entry.actor || '—' }}</td>
            <td><code>{{ entry.method }}</code></td>
            <td><code>{{ entry.path }}</code></td>
            <td><span :class="statusClass(entry.status)">{{ entry.status }}</span></td>
            <td>{{ entry.ip || '—' }}</td>
          </tr>
          <tr v-if="!loading && entries.length === 0">
            <td colspan="6" class="muted">No mutations recorded yet.</td>
          </tr>
          <tr v-if="loading">
            <td colspan="6" class="muted">Loading audit log…</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
