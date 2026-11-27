<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import Hls from 'hls.js'
import { api, type Line, type Stream } from '../services/api'

const route = useRoute()
const stream = ref<Stream | null>(null)
const lines = ref<Line[]>([])
const lineId = ref('')
const video = ref<HTMLVideoElement | null>(null)
const loading = ref(true)
const playing = ref(false)
const error = ref('')
let hls: Hls | null = null

async function load(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const [streamsResponse, linesResponse] = await Promise.all([api.streams(), api.lines()])
    stream.value = streamsResponse.data.find((item) => item.id === route.params.id) ?? null
    lines.value = linesResponse.data.filter((line) => line.status === 'active')
    lineId.value = lines.value[0]?.id ?? ''
    if (!stream.value) error.value = 'Stream not found'
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load'
  } finally {
    loading.value = false
  }
}

async function play(): Promise<void> {
  if (!stream.value || !lineId.value) {
    error.value = 'Select an active line.'
    return
  }
  error.value = ''
  destroy()
  try {
    const episodeId = typeof route.query.episode === 'string' ? route.query.episode : ''
    const grant = episodeId
      ? await api.episodeGrant(episodeId, lineId.value)
      : await api.grant(stream.value.id, lineId.value)
    await nextTick()
    const element = video.value
    if (!element) return

    if (grant.url.includes('/v1/playlists/') && Hls.isSupported()) {
      hls = new Hls({ lowLatencyMode: false })
      hls.loadSource(grant.url)
      hls.attachMedia(element)
      hls.on(Hls.Events.MANIFEST_PARSED, () => {
        error.value = ''
        element.play().catch(() => {})
        playing.value = true
      })
      hls.on(Hls.Events.ERROR, (_event, data) => {
        if (!data.fatal) return
        if (data.type === Hls.ErrorTypes.NETWORK_ERROR) {
          hls?.startLoad()
        } else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) {
          hls?.recoverMediaError()
        } else {
          error.value = `HLS error: ${data.type}/${data.details}`
        }
      })
    } else {
      element.src = grant.url
      element.play().catch(() => {})
      playing.value = true
    }
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Playback failed'
  }
}

function destroy(): void {
  if (hls) {
    hls.destroy()
    hls = null
  }
  if (video.value) {
    video.value.removeAttribute('src')
    video.value.load()
  }
  playing.value = false
}

onMounted(load)
onBeforeUnmount(destroy)
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>

    <div class="card">
      <div class="card-head">
        <div>
          <h2>{{ stream?.name ?? 'Player' }}</h2>
          <p class="muted">{{ stream?.kind }} · signed grant, no origin URL exposed</p>
        </div>
        <router-link to="/streams" class="link-button">Back to streams</router-link>
      </div>

      <div class="player-controls">
        <label>
          Line
          <select v-model="lineId">
            <option v-for="line in lines" :key="line.id" :value="line.id">{{ line.username }}</option>
          </select>
        </label>
        <button class="primary" :disabled="loading || !lineId" @click="play">Play</button>
        <button class="secondary" :disabled="!playing" @click="destroy">Stop</button>
      </div>

      <div class="player">
        <video ref="video" controls playsinline @playing="error = ''" />
      </div>
    </div>
  </section>
</template>
