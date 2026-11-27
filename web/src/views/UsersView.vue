<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '../services/api'
import Pagination from '../components/Pagination.vue'

type PanelUser = { id: string; email: string; role: string; enabled: boolean; credit_cents: number; created_at: string }

const users = ref<PanelUser[]>([])
const total = ref(0)
const page = ref(1)
const perPage = 15
const q = ref('')
const loading = ref(true)
const error = ref('')

async function load(): Promise<void> {
  loading.value = true
  try {
    const response = await api.users(page.value, perPage, q.value)
    users.value = response.data
    total.value = response.meta.total
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load users'
  } finally {
    loading.value = false
  }
}

function search(): void {
  page.value = 1
  void load()
}

function changePage(next: number): void {
  page.value = next
  void load()
}

function money(cents: number): string {
  return `$${(cents / 100).toFixed(2)}`
}

onMounted(load)
</script>

<template>
  <section class="stack">
    <div v-if="error" class="error">{{ error }}</div>

    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Panel users</h3>
        <div class="card-tools">
          <form class="input-group input-group-sm" style="width: 260px" @submit.prevent="search">
            <input v-model="q" class="form-control" placeholder="Search email…" />
            <div class="input-group-append">
              <button class="btn btn-default" type="submit"><i class="fas fa-search"></i></button>
            </div>
          </form>
        </div>
      </div>
      <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
          <thead>
            <tr><th>Email</th><th>Role</th><th>Credit</th><th>Status</th><th>Created</th></tr>
          </thead>
          <tbody>
            <tr v-for="user in users" :key="user.id">
              <td><strong>{{ user.email }}</strong></td>
              <td><span :class="['badge', user.role === 'owner' ? 'badge-warning' : user.role === 'reseller' ? 'badge-info' : 'badge-secondary']">{{ user.role }}</span></td>
              <td>{{ money(user.credit_cents) }}</td>
              <td><span :class="['badge', user.enabled ? 'badge-success' : 'badge-danger']">{{ user.enabled ? 'active' : 'disabled' }}</span></td>
              <td>{{ new Date(user.created_at).toLocaleDateString() }}</td>
            </tr>
            <tr v-if="!loading && users.length === 0"><td colspan="5" class="text-center text-muted">No users found.</td></tr>
          </tbody>
        </table>
      </div>
      <div class="card-footer">
        <Pagination :page="page" :total="total" :per-page="perPage" @update:page="changePage" />
      </div>
    </div>
  </section>
</template>
