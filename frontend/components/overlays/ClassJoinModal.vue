<template>
  <CommonBaseModal v-model="shell.classJoinModalOpen" title="Gabung Kelas" size="md">
    <OverlaysClassJoinFormPanel
      @cancel="shell.classJoinModalOpen = false"
      @joined="shell.classJoinModalOpen = false"
    />
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
</script>
