<template>
  <div class="test-display-controls d-flex align-center justify-end ga-2 mb-3">
    <v-btn-toggle
      :model-value="script"
      mandatory
      density="compact"
      variant="outlined"
      divided
      rounded="lg"
      color="primary"
      @update:model-value="setScript"
    >
      <!-- Yorliqlar o'girilmaydi: har biri o'z alifbosida -->
      <v-btn value="latn" class="text-none">Lotin</v-btn>
      <v-btn value="cyrl" class="text-none">Кирилл</v-btn>
    </v-btn-toggle>
    <v-btn-group density="compact" variant="outlined" divided rounded="lg">
      <v-btn
        class="text-none"
        :disabled="fontLevel === 0"
        :aria-label="tx('Shriftni kichraytirish')"
        @click="setFontLevel(fontLevel - 1)"
      >A−</v-btn>
      <v-btn
        class="text-none"
        :disabled="fontLevel === FONT_SIZES.length - 1"
        :aria-label="tx('Shriftni kattalashtirish')"
        @click="setFontLevel(fontLevel + 1)"
      >A+</v-btn>
    </v-btn-group>
  </div>
</template>

<script setup>
import { useTestDisplay } from '../../composables/useTestDisplay'
import { FONT_SIZES } from '../../utils/testDisplay'

const { script, fontLevel, tx, setScript, setFontLevel } = useTestDisplay()
</script>
