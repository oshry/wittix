<script setup lang="ts">
import { onMounted, ref } from 'vue';
import type { TransferListItem } from '../services/internalTransfersApi';
import { internalTransfersApi } from '../services/internalTransfersApi';

const emit = defineEmits<{ (e: 'select', transferId: number): void }>()
const loading = ref(false)
const error = ref('')
const transfers = ref<TransferListItem[]>([])

async function loadTransfers() {
  loading.value = true
  error.value = ''
  try {
    const payload = await internalTransfersApi.list()
    transfers.value = payload.items
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to load transfers'
  } finally {
    loading.value = false
  }
}

onMounted(loadTransfers)
defineExpose({ loadTransfers })
</script>

<template>
  <section class="panel">
    <div class="panel-header">
      <h2>Internal Transfers</h2>
      <button @click="loadTransfers" :disabled="loading">Refresh</button>
    </div>
    <p v-if="error" class="error">{{ error }}</p>
    <table v-if="transfers.length > 0" class="transfers-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Status</th>
          <th>Amount</th>
          <th>Currency</th>
          <th>Sender</th>
          <th>Receiver</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="transfer in transfers" :key="transfer.id">
          <td>{{ transfer.id }}</td>
          <td>{{ transfer.status }}</td>
          <td>{{ transfer.amount }}</td>
          <td>{{ transfer.currency_code }}</td>
          <td>{{ transfer.sender_account.number }}</td>
          <td>{{ transfer.receiver_account.number }}</td>
          <td><button @click="emit('select', transfer.id)">Details</button></td>
        </tr>
      </tbody>
    </table>
    <p v-else-if="!loading">No transfers found.</p>
  </section>
</template>
