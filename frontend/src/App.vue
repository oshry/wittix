<script setup lang="ts">
import { ref } from 'vue'
import InternalTransferCreate from './views/InternalTransferCreate.vue'
import InternalTransferDetails from './views/InternalTransferDetails.vue'
import InternalTransferList from './views/InternalTransferList.vue'

const selectedTransferId = ref<number | null>(null)
const listRef = ref<InstanceType<typeof InternalTransferList> | null>(null)

function handleCreated(transferId: number) {
  selectedTransferId.value = transferId
  listRef.value?.loadTransfers()
}
</script>

<template>
  <main class="layout">
    <header class="page-header">
      <h1>Wittix Internal Transfer Sandbox</h1>
      <p>Laravel API + Vue UI for internal transfer operations.</p>
    </header>
    <section class="columns">
      <InternalTransferCreate @created="handleCreated" />
      <InternalTransferDetails :transfer-id="selectedTransferId" />
    </section>
    <InternalTransferList ref="listRef" @select="selectedTransferId = $event" />
  </main>
</template>
