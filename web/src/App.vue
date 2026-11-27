<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from './stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const publicRoute = computed(() => Boolean(route.meta.public))
const pageTitle = computed(() => {
  const titles: Record<string, string> = {
    dashboard: 'Dashboard',
    lines: 'Lines',
    streams: 'Streams',
    movies: 'Movies',
    series: 'Series',
    'series-detail': 'Series detail',
    epg: 'EPG',
    bouquets: 'Bouquets',
    resellers: 'Resellers',
    billing: 'Billing',
    library: 'Library',
    settings: 'Settings',
    player: 'Test player',
  }
  return titles[String(route.name)] ?? 'Panel'
})

function logout(): void {
  auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <router-view v-if="publicRoute" />

  <div v-else class="shell">
    <aside class="sidebar">
      <div class="brand">
        <span class="brand-mark">F</span>
        <div>
          <strong>Fork Panel</strong>
          <small>Core</small>
        </div>
      </div>

      <nav class="nav">
        <router-link to="/" class="nav-link">Dashboard</router-link>
        <router-link to="/lines" class="nav-link">Lines</router-link>
        <router-link to="/streams" class="nav-link">Streams</router-link>
        <router-link to="/movies" class="nav-link">Movies</router-link>
        <router-link to="/series" class="nav-link">Series</router-link>
        <router-link to="/epg" class="nav-link">EPG</router-link>
        <router-link to="/bouquets" class="nav-link">Bouquets</router-link>
        <router-link v-if="['owner', 'admin'].includes(auth.user?.role ?? '')" to="/resellers" class="nav-link">Resellers</router-link>
        <router-link v-if="['owner', 'admin'].includes(auth.user?.role ?? '')" to="/billing" class="nav-link">Billing</router-link>
        <router-link v-if="['owner', 'admin'].includes(auth.user?.role ?? '')" to="/library" class="nav-link">Library</router-link>
        <router-link v-if="['owner', 'admin'].includes(auth.user?.role ?? '')" to="/settings" class="nav-link">Settings</router-link>
      </nav>

      <div class="sidebar-footer">
        <div class="user">
          <span class="avatar">{{ auth.user?.email?.[0]?.toUpperCase() ?? '?' }}</span>
          <div class="user-meta">
            <strong>{{ auth.user?.email }}</strong>
            <small>{{ auth.user?.role }}</small>
          </div>
        </div>
        <button class="link-button" @click="logout">Sign out</button>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div>
          <p class="eyebrow">Control plane</p>
          <h1>{{ pageTitle }}</h1>
        </div>
        <span class="pill">tenant {{ auth.user?.tenant?.slice(0, 8) }}</span>
      </header>

      <router-view />
    </main>
  </div>
</template>
