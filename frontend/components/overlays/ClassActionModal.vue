<template>
  <CommonBaseModal
    v-model="shell.classModalOpen"
    title="Ruang Kelas"
    :size="shell.classModalTab === 'create' ? 'lg' : 'md'"
  >
    <div class="space-y-4">
      <div class="dc-tab-track w-full grid grid-cols-2">
        <button
          type="button"
          :class="['dc-tab-item', shell.classModalTab === 'join' ? 'dc-tab-item-active' : '']"
          @click="shell.classModalTab = 'join'"
        >
          Gabung Kelas
        </button>
        <button
          type="button"
          :class="['dc-tab-item', shell.classModalTab === 'create' ? 'dc-tab-item-active' : '']"
          @click="shell.classModalTab = 'create'"
        >
          Buat Kelas Baru
        </button>
      </div>

      <OverlaysClassJoinFormPanel
        v-if="shell.classModalTab === 'join'"
        @cancel="shell.classModalOpen = false"
        @joined="shell.classModalOpen = false"
      />

      <OverlaysClassCreateFormPanel
        v-else
        @cancel="shell.classModalOpen = false"
        @created="shell.classModalOpen = false"
      />
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
</script>
