<template>
  <CommonBaseModal v-model="shell.taskModalOpen" title="Tambah Tugas" size="lg">
    <OverlaysTaskFormPanel
      :classes="classes"
      :loading-classes="loadingClasses"
      :default-date="shell.taskDefaultDate"
      :default-class-id="shell.taskDefaultClassId"
      @cancel="shell.taskModalOpen = false"
      @saved="shell.taskModalOpen = false"
    />
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
const { classes, loadingClasses } = useModalClassrooms(computed(() => shell.taskModalOpen))
</script>
