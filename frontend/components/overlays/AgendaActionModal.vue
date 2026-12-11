<template>
  <CommonBaseModal v-model="shell.agendaModalOpen" title="Tambah / Atur Agenda" size="lg">
    <div class="space-y-4">
      <!-- Primary Modal Tabs -->
      <div class="dc-tab-track w-full grid grid-cols-2">
        <button
          type="button"
          :class="['dc-tab-item text-center', shell.agendaModalTab === 'task' ? 'dc-tab-item-active' : '']"
          @click="shell.agendaModalTab = 'task'"
        >
          Tenggat Tugas
        </button>
        <button
          type="button"
          :class="['dc-tab-item text-center', shell.agendaModalTab === 'schedule' ? 'dc-tab-item-active' : '']"
          @click="shell.agendaModalTab = 'schedule'"
        >
          Jadwal Kuliah
        </button>
      </div>

      <!-- TAB 1: TENGGAT TUGAS -->
      <OverlaysTaskFormPanel
        v-if="shell.agendaModalTab === 'task'"
        :classes="classes"
        :loading-classes="loadingClasses"
        :default-date="shell.agendaDefaultDate"
        :default-class-id="shell.agendaDefaultClassId"
        @cancel="shell.agendaModalOpen = false"
        @saved="shell.agendaModalOpen = false"
      />

      <!-- TAB 2: JADWAL KULIAH -->
      <div v-else class="space-y-4">
        <div
          v-if="ownerClasses.length > 0"
          class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-dc-surface2/60 border border-dc-border p-2"
        >
          <div class="grid grid-cols-2 gap-1.5 w-full">
            <button
              type="button"
              :class="[
                'rounded-lg px-3 py-2 text-xs font-semibold transition-all text-center',
                scheduleAction === 'create'
                  ? 'bg-dc-primary text-white shadow-sm'
                  : 'text-dc-fgMuted hover:text-white hover:bg-white/5',
              ]"
              @click="scheduleAction = 'create'"
            >
              Jadwal Tambahan / Pengganti
            </button>
            <button
              type="button"
              :class="[
                'rounded-lg px-3 py-2 text-xs font-semibold transition-all text-center',
                scheduleAction === 'status'
                  ? 'bg-dc-primary text-white shadow-sm'
                  : 'text-dc-fgMuted hover:text-white hover:bg-white/5',
              ]"
              @click="scheduleAction = 'status'"
            >
              Ubah Status Mendatang
            </button>
          </div>
        </div>

        <OverlaysScheduleFormPanel
          v-if="scheduleAction === 'create'"
          :classes="classes"
          :loading-classes="loadingClasses"
          :default-date="shell.agendaDefaultDate"
          :default-class-id="shell.agendaDefaultClassId"
          @cancel="shell.agendaModalOpen = false"
          @saved="shell.agendaModalOpen = false"
        />

        <OverlaysScheduleStatusPanel
          v-else
          :classes="classes"
          :loading-classes="loadingClasses"
          :default-class-id="shell.agendaDefaultClassId"
          @cancel="shell.agendaModalOpen = false"
          @saved="shell.agendaModalOpen = false"
        />
      </div>
    </div>
  </CommonBaseModal>
</template>

<script setup lang="ts">
const shell = useAppShellStore()
const { classes, loadingClasses } = useModalClassrooms(computed(() => shell.agendaModalOpen))

const scheduleAction = ref<'create' | 'status'>('create')
const ownerClasses = computed(() => classes.value.filter((c) => c.my_role === 'owner'))

watch(
  () => shell.agendaModalOpen,
  (open) => {
    if (open) {
      scheduleAction.value = shell.agendaScheduleAction || 'create'
    }
  }
)
</script>
