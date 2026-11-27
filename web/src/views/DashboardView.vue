<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api, type Line, type Stream } from '../services/api'

const lines = ref<Line[]>([])
const streams = ref<Stream[]>([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
  try {
    const [lineResponse, streamResponse] = await Promise.all([api.lines(), api.streams()])
    lines.value = lineResponse.data
    streams.value = streamResponse.data
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load dashboard'
  } finally {
    loading.value = false
  }
})

function count(status: string): number {
  return lines.value.filter((line) => line.status === status).length
}
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>
    <div class="grid cards">
      <article class="card">
        <p class="muted">Lines</p>
        <strong class="metric">{{ loading ? '—' : lines.length }}</strong>
        <small>{{ count('active') }} active · {{ count('expired') }} expired</small>
      </article>
      <article class="card">
        <p class="muted">Streams</p>
        <strong class="metric">{{ loading ? '—' : streams.length }}</strong>
        <small>{{ streams.filter((stream) => stream.enabled).length }} enabled</small>
      </article>
      <article class="card">
        <p class="muted">Live</p>
        <strong class="metric">{{ streams.filter((stream) => stream.kind === 'live').length }}</strong>
        <small>HLS through the Go data plane</small>
      </article>
      <article class="card">
        <p class="muted">VOD</p>
        <strong class="metric">{{ streams.filter((stream) => stream.kind === 'movie').length }}</strong>
        <small>Movies catalogued as streams</small>
      </article>
    </div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Recent streams</h2>
          <p class="muted">Newest first</p>
        </div>
        <router-link to="/streams" class="link-button">Manage</router-link>
      </div>
      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Kind</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="stream in streams.slice(0, 6)" :key="stream.id">
            <td>{{ stream.name }}</td>
            <td><span class="pill">{{ stream.kind }}</span></td>
            <td>
              <span :class="['dot', stream.enabled ? 'on' : 'off']"></span>
              {{ stream.enabled ? 'Enabled' : 'Disabled' }}
            </td>
            <td class="right"><router-link :to="`/streams/${stream.id}/player`" class="link-button">Play</router-link></td>
          </tr>
          <tr v-if="!loading && streams.length === 0">
            <td colspan="4" class="muted">No streams yet.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>
