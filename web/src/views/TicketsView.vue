<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { api, type Ticket, type TicketDetail } from '../services/api'

const tickets = ref<Ticket[]>([])
const selected = ref<TicketDetail | null>(null)
const loading = ref(true)
const error = ref('')
const form = reactive({ subject: '', body: '' })
const reply = ref('')

async function load(): Promise<void> {
  loading.value = true
  try {
    const response = await api.tickets()
    tickets.value = response.data
    error.value = ''
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to load tickets'
  } finally {
    loading.value = false
  }
}

async function open(ticket: Ticket): Promise<void> {
  try {
    selected.value = await api.ticket(ticket.id)
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to open ticket'
  }
}

async function create(): Promise<void> {
  if (!form.subject.trim() || !form.body.trim()) return
  try {
    const created = await api.createTicket({ ...form })
    form.subject = ''
    form.body = ''
    selected.value = created
    await load()
  } catch (exception) {
    error.value = exception instanceof Error ? exception.message : 'Failed to create ticket'
  }
}

async function send(): Promise<void> {
  if (!selected.value || !reply.value.trim()) return
  await api.addTicketMessage(selected.value.id, reply.value)
  reply.value = ''
  await open(selected.value)
  await load()
}

async function setStatus(status: string): Promise<void> {
  if (!selected.value) return
  await api.updateTicket(selected.value.id, { status })
  await open(selected.value)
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
          <h2>Tickets</h2>
          <p class="muted">Support conversations for this tenant.</p>
        </div>
      </div>
      <form class="form-grid" @submit.prevent="create">
        <label>
          Subject
          <input v-model="form.subject" required maxlength="160" />
        </label>
        <label>
          Message
          <textarea v-model="form.body" required rows="3" />
        </label>
        <button class="primary" type="submit">Open ticket</button>
      </form>
    </div>

    <div class="two-col">
      <div class="card">
        <table class="table">
          <thead>
            <tr><th>Subject</th><th>Status</th><th>Updated</th></tr>
          </thead>
          <tbody>
            <tr v-for="ticket in tickets" :key="ticket.id" class="row-click" @click="open(ticket)">
              <td>{{ ticket.subject }}</td>
              <td><span :class="['pill', ticket.status]">{{ ticket.status }}</span></td>
              <td>{{ new Date(ticket.updated_at).toLocaleString() }}</td>
            </tr>
            <tr v-if="!loading && tickets.length === 0">
              <td colspan="3" class="muted">No tickets yet.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="selected" class="card">
        <div class="card-head">
          <div>
            <h3>{{ selected.subject }}</h3>
            <p class="muted">{{ selected.author }} · {{ selected.priority }} · {{ selected.status }}</p>
          </div>
          <div>
            <button v-if="selected.status !== 'closed'" class="small" @click="setStatus('closed')">Close</button>
            <button v-else class="small" @click="setStatus('open')">Reopen</button>
          </div>
        </div>

        <div class="ticket-thread">
          <article v-for="message in selected.messages" :key="message.id" class="ticket-message">
            <header><strong>{{ message.author }}</strong> <small>{{ new Date(message.created_at).toLocaleString() }}</small></header>
            <p>{{ message.body }}</p>
          </article>
        </div>

        <form class="form-grid" @submit.prevent="send">
          <label>
            Reply
            <textarea v-model="reply" rows="3" required />
          </label>
          <button class="primary" type="submit">Send reply</button>
        </form>
      </div>
      <div v-else class="card muted">Select a ticket to read it.</div>
    </div>
  </section>
</template>

<style scoped>
.two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 900px) { .two-col { grid-template-columns: 1fr; } }
.row-click { cursor: pointer; }
.ticket-thread { display: grid; gap: 10px; margin: 12px 0 18px; }
.ticket-message { border-left: 3px solid #0d5f6b; padding: 8px 12px; background: #f7f9fc; border-radius: 0 8px 8px 0; }
.ticket-message p { margin: 6px 0 0; white-space: pre-wrap; }
</style>
