<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { api, type Stream } from '../services/api'
import Pagination from '../components/Pagination.vue'

const streams = ref<Stream[]>([])
const loading = ref(true)
const error = ref('')
const showForm = ref(false)
const page = ref(1)
const total = ref(0)
const perPage = 15
const form = reactive({
  name: '',
  kind: 'live',
  source_url: '',
})

async function load(): Promise<void> {
  loading.value = true
  try {
    const response = await api.streams(page.value, perPage)
    streams.value = response.data
    total.value = response.meta.total
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load streams'
  } finally {
    loading.value = false
  }
}

function changePage(next: number): void {
  page.value = next
  void load()
}

async function create(): Promise<void> {
  error.value = ''
  try {
    await api.createStream({ ...form })
    form.name = ''
    form.source_url = ''
    showForm.value = false
    await load()
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to create stream'
  }
}

async function toggle(stream: Stream): Promise<void> {
  await api.updateStream(stream.id, { enabled: !stream.enabled })
  await load()
}

async function remove(stream: Stream): Promise<void> {
  if (!window.confirm(`Delete stream ${stream.name}?`)) return
  await api.deleteStream(stream.id)
  await load()
}

onMounted(load)
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>Streams</h2>
          <p class="muted">HLS and VOD origins. Signed grants are issued per playback.</p>
        </div>
        <button class="primary" @click="showForm = !showForm">{{ showForm ? 'Cancel' : 'New stream' }}</button>
      </div>

      <form v-if="showForm" class="form-grid" @submit.prevent="create">
        <label>
          Name
          <input v-model="form.name" required maxlength="255" />
        </label>
        <label>
          Kind
          <select v-model="form.kind">
            <option value="live">Live</option>
            <option value="movie">Movie</option>
            <option value="series">Series</option>
          </select>
        </label>
        <label class="span-2">
          Source URL
          <input v-model="form.source_url" type="url" required placeholder="https://origin.example.com/live.m3u8" />
        </label>
        <button class="primary" type="submit">Create stream</button>
      </form>

      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Kind</th>
            <th>Status</th>
            <th>Source</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="stream in streams" :key="stream.id">
            <td><strong>{{ stream.name }}</strong></td>
            <td><span class="pill">{{ stream.kind }}</span></td>
            <td>
              <span :class="['dot', stream.enabled ? 'on' : 'off']"></span>
              {{ stream.enabled ? 'Enabled' : 'Disabled' }}
            </td>
            <td class="truncate">{{ stream.source_url }}</td>
            <td class="actions">
              <router-link :to="`/streams/${stream.id}/player`" class="link-button">Play</router-link>
              <button class="link-button" @click="toggle(stream)">{{ stream.enabled ? 'Disable' : 'Enable' }}</button>
              <button class="link-button danger" @click="remove(stream)">Delete</button>
            </td>
          </tr>
          <tr v-if="!loading && streams.length === 0">
            <td colspan="5" class="muted">No streams yet.</td>
          </tr>
        </tbody>
      </table>
      <Pagination :page="page" :total="total" :per-page="perPage" @update:page="changePage" />
    </div>
  </section>
</template>
