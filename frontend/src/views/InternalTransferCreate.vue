<script setup lang="ts">
import { reactive, ref, watch, computed } from 'vue';
import { internalTransfersApi, type ExchangeQuote } from '../services/internalTransfersApi';

const emit = defineEmits<{ (e: 'created', transferId: number): void }>()

const currencies = ['EUR', 'USD', 'GBP']

const form = reactive({
  sender_account_id: 1,
  receiver_account_id: 2,
  sender_currency_code: 'EUR',
  receiver_currency_code: 'EUR',
  amount: 100000,
  fee_amount: 0,
})

const saving = ref(false)
const error = ref('')
const exchangeQuote = ref<ExchangeQuote | null>(null)
const loadingQuote = ref(false)

const isCrossCurrency = computed(() => 
  form.sender_currency_code !== form.receiver_currency_code
)

async function fetchExchangeQuote() {
  if (!isCrossCurrency.value) {
    exchangeQuote.value = null
    return
  }

  loadingQuote.value = true
  try {
    exchangeQuote.value = await internalTransfersApi.getExchangeQuote({
      source_currency: form.sender_currency_code,
      target_currency: form.receiver_currency_code,
      source_amount: Number(form.amount),
    })
  } catch (err) {
    console.error('Failed to fetch exchange quote:', err)
    exchangeQuote.value = null
  } finally {
    loadingQuote.value = false
  }
}

watch(
  () => [form.sender_currency_code, form.receiver_currency_code, form.amount],
  () => {
    if (isCrossCurrency.value && form.amount > 0) {
      fetchExchangeQuote()
    } else {
      exchangeQuote.value = null
    }
  }
)

async function submit() {
  saving.value = true
  error.value = ''
  try {
    const payload = await internalTransfersApi.create({
      sender_account_id: Number(form.sender_account_id),
      receiver_account_id: Number(form.receiver_account_id),
      sender_currency_code: form.sender_currency_code,
      receiver_currency_code: form.receiver_currency_code,
      amount: Number(form.amount),
      fee_amount: Number(form.fee_amount),
    })
    emit('created', payload.id)
  } catch (err) {
    error.value = err instanceof Error ? err.message : 'Failed to create transfer'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="panel">
    <h2>Create Transfer</h2>
    <p class="hint">
      Default seeded accounts: 1 (WTX100001), 2 (WTX100002), 3 (WTX100003).
    </p>
    <p v-if="error" class="error">{{ error }}</p>
    <form class="form-grid" @submit.prevent="submit">
      <label>
        Sender Account ID
        <input v-model.number="form.sender_account_id" type="number" min="1" required />
      </label>
      <label>
        Sender Currency
        <select v-model="form.sender_currency_code" required>
          <option v-for="currency in currencies" :key="currency" :value="currency">
            {{ currency }}
          </option>
        </select>
      </label>
      <label>
        Receiver Account ID
        <input v-model.number="form.receiver_account_id" type="number" min="1" required />
      </label>
      <label>
        Receiver Currency
        <select v-model="form.receiver_currency_code" required>
          <option v-for="currency in currencies" :key="currency" :value="currency">
            {{ currency }}
          </option>
        </select>
      </label>
      <label>
        Amount (minor units)
        <input v-model.number="form.amount" type="number" min="1" required />
      </label>
      <label>
        Fee (minor units)
        <input v-model.number="form.fee_amount" type="number" min="0" />
      </label>
      
      <div v-if="isCrossCurrency" style="grid-column: 1 / -1; padding: 1rem; background: #f0f9ff; border-radius: 4px; margin: 0.5rem 0;">
        <h3 style="margin: 0 0 0.5rem 0; font-size: 1rem;">Exchange Preview</h3>
        <div v-if="loadingQuote">Loading exchange quote...</div>
        <div v-else-if="exchangeQuote">
          <p style="margin: 0.25rem 0;"><strong>Rate:</strong> {{ exchangeQuote.rate.toFixed(6) }}</p>
          <p style="margin: 0.25rem 0;"><strong>You send:</strong> {{ form.amount }} {{ form.sender_currency_code }}</p>
          <p style="margin: 0.25rem 0;"><strong>Exchange fee:</strong> {{ exchangeQuote.fee_amount }} {{ form.sender_currency_code }}</p>
          <p style="margin: 0.25rem 0;"><strong>Receiver gets:</strong> {{ exchangeQuote.target_amount }} {{ form.receiver_currency_code }}</p>
        </div>
        <div v-else style="color: #666;">Enter amount to see exchange preview</div>
      </div>

      <button :disabled="saving" type="submit">Create Transfer</button>
    </form>
  </section>
</template>
