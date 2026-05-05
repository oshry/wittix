<script setup lang="ts">
import { ref, watch } from 'vue';
import type { TransferDetails } from '../services/internalTransfersApi';
import { internalTransfersApi } from '../services/internalTransfersApi';

const props = defineProps<{ transferId: number | null }>()

const loading = ref(false)
const error = ref('')
const details = ref<TransferDetails | null>(null)

async function loadDetails(transferId: number) {
  loading.value = true
  error.value = ''
  try {
    details.value = await internalTransfersApi.details(transferId)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to load transfer details'
  } finally {
    loading.value = false
  }
}

watch(
  () => props.transferId,
  (transferId) => {
    if (transferId) loadDetails(transferId)
    else details.value = null
  },
  { immediate: true },
)
</script>

<template>
  <section class="panel">
    <h2>Transfer Details</h2>
    <p v-if="!transferId">Select a transfer from the list.</p>
    <p v-else-if="error" class="error">{{ error }}</p>
    <div v-else-if="details" class="details-layout">
      <p><strong>ID:</strong> {{ details.id }}</p>
      <p><strong>UID:</strong> {{ details.uid }}</p>
      <p><strong>Status:</strong> {{ details.status }}</p>
      <p><strong>Amount:</strong> {{ details.amount }} {{ details.currency_code }}</p>
      <p><strong>Sender Balance:</strong> {{ details.sender_balance.currency_code }} {{ details.sender_balance.available_balance }}</p>
      <p><strong>Receiver Balance:</strong> {{ details.receiver_balance.currency_code }} {{ details.receiver_balance.available_balance }}</p>
      
      <div v-if="details.exchange.quote_reference" style="margin-top: 1rem; padding: 1rem; background: #f0f9ff; border-radius: 4px;">
        <h3 style="margin: 0 0 0.5rem 0; font-size: 1rem;">Exchange Details</h3>
        <p><strong>Source:</strong> {{ details.exchange.source_amount }} {{ details.exchange.source_currency }}</p>
        <p><strong>Target:</strong> {{ details.exchange.target_amount }} {{ details.exchange.target_currency }}</p>
        <p><strong>Quote Reference:</strong> {{ details.exchange.quote_reference }}</p>
      </div>
    </div>
  </section>
</template>
