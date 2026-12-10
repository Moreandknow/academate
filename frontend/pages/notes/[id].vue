<template>
  <NotesNoteEditorScreen :note-id="noteId" />
</template>

<script setup lang="ts">
definePageMeta({
  middleware: 'auth',
})

const route = useRoute()
const noteId = computed(() => Number(route.params.id))
</script>
