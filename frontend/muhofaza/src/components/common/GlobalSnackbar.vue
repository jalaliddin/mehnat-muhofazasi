<template>
  <v-snackbar v-model="snackbar.show" :color="snackbar.color" :timeout="6000" location="bottom" multi-line>
    {{ snackbar.text }}
    <template #actions>
      <v-btn variant="text" @click="snackbar.show = false">Yopish</v-btn>
    </template>
  </v-snackbar>
</template>

<script setup>
import { snackbar } from '../../services/notify'
</script>
