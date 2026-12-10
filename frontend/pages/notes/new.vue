<template>
  <NotesNoteEditorScreen :note-id="null" />
</template>

<script setup lang="ts">
definePageMeta({
  middleware: 'auth',
})
</script>
