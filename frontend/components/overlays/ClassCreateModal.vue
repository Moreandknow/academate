<template>
  <CommonBaseModal v-model="shell.classCreateModalOpen" title="Buat Kelas Baru" size="lg">
    <OverlaysClassCreateFormPanel
      @cancel="shell.classCreateModalOpen = false"
      @created="shell.classCreateModalOpen = false"
    />
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
</script>
