<template>
  <div class="access-code-sheet">
    <div v-for="s in pendingSessions" :key="s.id" class="slip">
      <div class="slip-name">{{ s.employee?.full_name }}</div>
      <div class="slip-exam">{{ examTitle }}</div>
      <div class="slip-code">{{ formatAccessCode(s.access_code) }}</div>
      <div class="slip-url">{{ host }}/imtihon</div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { formatAccessCode } from '../../utils/accessCode'

const props = defineProps({
  sessions: { type: Array, default: () => [] },
  examTitle: { type: String, default: '' },
})

// Faqat hali boshlanmagan testlarga ID qog'ozi kerak.
const pendingSessions = computed(() => props.sessions.filter(s => s.status === 'pending'))

const host = location.host
</script>

<style>
.access-code-sheet { display: none; }

@media print {
  body * { visibility: hidden !important; }
  .access-code-sheet, .access-code-sheet * { visibility: visible !important; }
  .access-code-sheet { display: block; position: absolute; left: 0; top: 0; width: 100%; }
  .access-code-sheet .slip {
    border-bottom: 2px dashed #555;
    padding: 14px 8px;
    break-inside: avoid;
  }
  .access-code-sheet .slip-name { font-size: 16px; font-weight: 700; }
  .access-code-sheet .slip-exam { font-size: 13px; color: #333; }
  .access-code-sheet .slip-code { font-family: monospace; font-size: 34px; font-weight: 700; letter-spacing: 4px; margin: 6px 0; }
  .access-code-sheet .slip-url { font-size: 13px; }
}
</style>
