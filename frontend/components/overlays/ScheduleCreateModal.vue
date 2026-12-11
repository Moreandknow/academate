<template>
  <CommonBaseModal
    v-model="shell.scheduleCreateModalOpen"
    title="Tambah Jadwal Kuliah"
    subtitle="Tambahkan kuliah pengganti atau sesi tambahan di luar jadwal tetap kelas"
    size="lg"
  >
    <OverlaysScheduleFormPanel
      :classes="classes"
      :loading-classes="loadingClasses"
      :default-date="shell.scheduleCreateDefaultDate"
      :default-class-id="shell.scheduleCreateDefaultClassId"
      :show-intro="false"
      @cancel="shell.scheduleCreateModalOpen = false"
      @saved="shell.scheduleCreateModalOpen = false"
    />
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
const { classes, loadingClasses } = useModalClassrooms(computed(() => shell.scheduleCreateModalOpen))
</script>
