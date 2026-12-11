<template>
  <CommonBaseModal v-model="shell.scheduleStatusModalOpen" title="Ubah Status Pertemuan" size="lg">
    <OverlaysScheduleStatusPanel
      :classes="classes"
      :loading-classes="loadingClasses"
      :default-class-id="shell.scheduleStatusDefaultClassId"
      @cancel="shell.scheduleStatusModalOpen = false"
      @saved="shell.scheduleStatusModalOpen = false"
    />
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
const { classes, loadingClasses } = useModalClassrooms(computed(() => shell.scheduleStatusModalOpen))
</script>
