<template>
  <div class="space-y-6">
    <!-- Loading -->
    <div v-if="loading && !classroom" class="space-y-4">
      <div class="h-24 rounded-2xl bg-dc-surface2/50 animate-pulse" />
      <div class="h-64 rounded-2xl bg-dc-surface2/50 animate-pulse" />
    </div>

    <template v-else-if="classroom">
      <!-- Breadcrumb & Class Header (3.2A–3.2E) -->
      <div class="space-y-4">
        <div class="flex items-center gap-2 text-xs text-dc-fgMuted">
          <NuxtLink to="/classrooms" class="hover:text-white transition">Ruang Kelas</NuxtLink>
          <span>/</span>
          <span class="text-dc-body truncate">{{ classroom.name }}</span>
        </div>

        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
          <div class="space-y-1">
            <h1 class="text-2xl font-bold text-white">{{ classroom.name }}</h1>
            <p class="text-xs text-dc-fgMuted flex flex-wrap items-center gap-x-1.5 gap-y-1">
              <span v-if="classroom.class_type === 'praktikum'" class="text-dc-cyan font-semibold">Praktikum</span>
              <span v-if="classroom.lecturer_name">{{ classroom.lecturer_name }}</span>
              <span v-if="classroom.default_location">
                <template v-if="classroom.class_type === 'praktikum' || classroom.lecturer_name">· </template>
                {{ classroom.default_location }}
              </span>
              <span v-if="classroom.schedule_summary">
                <template v-if="classroom.class_type === 'praktikum' || classroom.lecturer_name || classroom.default_location">· </template>
                {{ classroom.schedule_summary }}
              </span>
              <a
                v-if="classroom.virtual_class_url"
                :href="classroom.virtual_class_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1 text-dc-cyan font-semibold hover:underline"
              >
                <span v-if="classroom.class_type === 'praktikum' || classroom.lecturer_name || classroom.default_location || classroom.schedule_summary">·</span>
                <ExternalLink class="h-3 w-3" />
                <span>{{ classroom.class_type === 'praktikum' ? 'Link Praktikum Online' : 'Virtual Class (Moodle)' }}</span>
              </a>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <button
              type="button"
              class="inline-flex items-center gap-1.5 rounded-xl bg-dc-surface border border-dc-border px-3 py-2 font-mono text-xs text-dc-body hover:border-dc-primary transition"
              @click="copyCode(classroom.class_code)"
            >
              <Copy class="h-3.5 w-3.5 text-dc-fgMuted" />
              Kode: {{ classroom.class_code }}
            </button>

            <button
              v-if="myRole === 'owner'"
              type="button"
              class="dc-btn-secondary text-xs py-2"
              @click="editModalOpen = true"
            >
              <Pencil class="h-3.5 w-3.5" />
              Edit Kelas
            </button>

            <button type="button" class="dc-btn-secondary text-xs py-2" @click="uploadModalOpen = true">
              <Upload class="h-3.5 w-3.5" />
              Tambah Materi
            </button>

            <button
              type="button"
              class="dc-btn-primary text-xs py-2"
              @click="shell.openTaskModal({ classId: classroom.id })"
            >
              <Plus class="h-3.5 w-3.5" />
              Tambah Tugas
            </button>
          </div>
        </div>

        <!-- Sub-Tab Navigation -->
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="dc-tab-track overflow-x-auto max-w-full">
            <button
              v-for="tab in subTabs"
              :key="tab.key"
              type="button"
              :class="[
                'dc-tab-item inline-flex items-center gap-1.5',
                activeTab === tab.key ? 'dc-tab-item-active' : '',
              ]"
              @click="selectTab(tab.key)"
            >
              <span>{{ tab.label }}</span>
              <span
                v-if="tab.key === 'schedules' && scheduleModeCounts.upcoming_tbd > 0"
                class="rounded-full bg-dc-amber/20 border border-dc-amber/45 px-1.5 py-0.2 font-mono text-[10px] font-bold text-amber-300"
                title="Pertemuan mendatang belum ditentukan Offline/Online"
              >
                {{ scheduleModeCounts.upcoming_tbd }} TBD
              </span>
            </button>
          </div>

          <CommonStatusBadge :variant="myRole === 'owner' ? 'mint' : 'neutral'">
            {{ myRole === 'owner' ? 'Ketua Kelas' : 'Anggota' }}
          </CommonStatusBadge>
        </div>
      </div>

      <!-- TAB 1: RINGKASAN (3.2A) -->
      <div v-if="activeTab === 'summary' && summaryData" class="grid gap-6 lg:grid-cols-12 items-start">
        <div class="min-w-0 lg:col-span-8 space-y-6">
          <section class="dc-card rounded-2xl p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <h2 class="text-sm sm:text-base font-bold text-white">Jadwal Perkuliahan Terdekat</h2>
              <div class="flex flex-wrap items-center gap-2">
                <button
                  v-if="myRole === 'owner'"
                  type="button"
                  class="dc-btn-secondary py-1.5 px-3 text-xs"
                  @click="shell.openScheduleStatusModal({ classId: classroom.id })"
                >
                  Atur Status
                </button>
                <button
                  type="button"
                  class="dc-btn-secondary py-1.5 px-3 text-xs"
                  @click="shell.openScheduleCreateModal({ classId: classroom.id })"
                >
                  <Plus class="h-3.5 w-3.5" />
                  Tambah Jadwal
                </button>
              </div>
            </div>

            <div v-if="summaryData.upcoming_schedules.length === 0" class="dc-subcard rounded-xl p-4 text-xs text-dc-fgMuted text-center">
              Belum ada jadwal perkuliahan mendatang di kelas ini.
            </div>
            <div v-else class="space-y-2.5">
              <div
                v-for="sched in summaryData.upcoming_schedules"
                :key="sched.id"
                :class="[
                  'dc-subcard rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 cursor-pointer hover:border-dc-primary/55 transition',
                  DELIVERY_MODE_META[normalizeDeliveryMode(sched.delivery_mode)].accentClass,
                ]"
                @click="openScheduleDetail(sched.id)"
              >
                <div class="min-w-0">
                  <div class="text-xs sm:text-sm font-bold text-white truncate">{{ sched.title }}</div>
                  <div class="font-mono text-[11px] text-dc-fgMuted mt-0.5 flex flex-wrap items-center gap-1.5">
                    <span>{{ formatShortDate(sched.start_time) }} · {{ formatTimeRange(sched.start_time, sched.end_time) }}</span>
                    <span
                      v-if="sched.time_slot_label"
                      class="rounded bg-dc-primary/15 border border-dc-primary/35 px-1.5 py-0.5 text-[10px] text-dc-primary"
                    >
                      Sesi {{ sched.time_slot_label }}
                    </span>
                    <template v-if="sched.location && !isHttpUrl(sched.location)">
                      <span>· {{ sched.location }}</span>
                    </template>
                  </div>
                </div>
                <div class="flex items-center gap-2 shrink-0" @click.stop>
                  <a
                    v-if="sched.delivery_mode === 'online' && isHttpUrl(sched.location)"
                    :href="sched.location || '#'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 rounded-lg border border-dc-cyan/45 bg-dc-cyan/15 px-2 py-1 text-[11px] font-semibold text-dc-cyan hover:bg-dc-cyan/25"
                  >
                    <ExternalLink class="h-3 w-3" />
                    Meeting
                  </a>
                  <CommonDeliveryModeBadge :mode="sched.delivery_mode" size="xs" compact />
                </div>
              </div>

              <div class="flex justify-end pt-1">
                <button
                  type="button"
                  class="text-xs font-semibold text-dc-cyan hover:underline"
                  @click="selectTab('schedules')"
                >
                  Lihat seluruh pertemuan →
                </button>
              </div>
            </div>
          </section>

          <section class="dc-card rounded-2xl p-5 space-y-4">
            <h2 class="text-sm sm:text-base font-bold text-white">Pembaruan Kelas Terbaru</h2>

            <div
              v-if="summaryData.recent_materials.length === 0 && summaryData.recent_tasks.length === 0"
              class="dc-subcard rounded-xl p-4 text-xs text-dc-fgMuted text-center"
            >
              Belum ada materi atau tugas di kelas ini.
            </div>

            <div v-else class="space-y-2.5">
              <div
                v-for="mat in summaryData.recent_materials"
                :key="`rm-${mat.id}`"
                class="dc-subcard rounded-xl p-3.5 flex items-center justify-between gap-3"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <span class="rounded bg-dc-primary/20 text-dc-primary px-2 py-0.5 font-mono text-[10px] font-bold uppercase">
                    {{ mat.file_format }}
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ mat.title }}</div>
                    <div class="text-[11px] text-dc-fgMuted truncate">
                      Materi Kuliah
                      <template v-if="mat.file_size_bytes"> · {{ formatFileSize(mat.file_size_bytes) }}</template>
                      <template v-if="mat.uploader"> · {{ mat.uploader.name }}</template>
                    </div>
                  </div>
                </div>
                <button type="button" class="dc-btn-secondary py-1.5 px-3 text-xs shrink-0" @click="openMaterial(mat)">
                  {{ mat.material_type === 'link' ? 'Buka' : 'Unduh' }}
                </button>
              </div>

              <div
                v-for="task in summaryData.recent_tasks"
                :key="`rt-${task.id}`"
                class="dc-subcard rounded-xl p-3.5 flex items-center justify-between gap-3"
              >
                <div class="flex items-center gap-3 min-w-0">
                  <span class="rounded bg-dc-danger/20 text-red-300 px-2 py-0.5 font-mono text-[10px] font-bold uppercase">
                    TUGAS
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ task.title }}</div>
                    <div class="text-[11px] text-dc-fgMuted truncate">Tenggat {{ formatDueReadable(task.due_date) }}</div>
                  </div>
                </div>
                <button type="button" class="dc-btn-secondary py-1.5 px-3 text-xs shrink-0" @click="selectTab('tasks')">
                  Lihat
                </button>
              </div>
            </div>
          </section>
        </div>

        <!-- Right Sidebar Info (3.2A) -->
        <aside class="min-w-0 lg:col-span-4 dc-card rounded-2xl p-5 space-y-4">
          <div class="space-y-1.5">
            <h3 class="text-sm font-bold text-white">Informasi Kelas</h3>
            <p class="text-xs text-dc-fgMuted leading-relaxed">
              {{ classroom.description || 'Bagikan kode kelas kepada teman satu mata kuliah untuk bergabung.' }}
            </p>
          </div>

          <button type="button" class="dc-btn-secondary w-full py-2.5 text-xs font-mono" @click="copyCode(classroom.class_code)">
            <Copy class="h-3.5 w-3.5" />
            Salin Kode {{ classroom.class_code }}
          </button>

          <a
            v-if="classroom.virtual_class_url"
            :href="classroom.virtual_class_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-dc-cyan/45 bg-dc-cyan/10 px-4 py-2.5 text-xs font-semibold text-dc-cyan hover:bg-dc-cyan/20 transition"
          >
            <ExternalLink class="h-3.5 w-3.5" />
            <span>{{ classroom.class_type === 'praktikum' ? 'Buka Praktikum Online' : 'Buka Virtual Class (Moodle)' }}</span>
          </a>

          <div class="space-y-2.5 pt-2 border-t border-dc-border">
            <h4 class="text-xs font-bold text-white">Ringkasan Materi</h4>
            <div class="space-y-2 text-xs">
              <div class="dc-subcard rounded-xl px-3 py-2 flex items-center justify-between">
                <span class="rounded bg-dc-primary/20 text-dc-primary px-1.5 py-0.5 font-mono text-[10px] font-bold">PPTX</span>
                <span class="text-dc-body font-medium">{{ summaryData.material_breakdown.ppt }} Slide Presentasi</span>
              </div>
              <div class="dc-subcard rounded-xl px-3 py-2 flex items-center justify-between">
                <span class="rounded bg-sky-500/20 text-sky-400 px-1.5 py-0.5 font-mono text-[10px] font-bold">PDF</span>
                <span class="text-dc-body font-medium">{{ summaryData.material_breakdown.pdf }} Modul &amp; Latihan</span>
              </div>
              <div class="dc-subcard rounded-xl px-3 py-2 flex items-center justify-between">
                <span class="rounded bg-dc-surfaceMuted text-dc-cyan px-1.5 py-0.5 font-mono text-[10px] font-bold">LINK</span>
                <span class="text-dc-body font-medium">{{ summaryData.material_breakdown.link }} Tautan Referensi</span>
              </div>
            </div>
          </div>
        </aside>
      </div>

      <!-- TAB 2: JADWAL KULIAH & PENGGANTI -->
      <div v-else-if="activeTab === 'schedules'" class="space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <!-- Lightweight Count Recap & Filter Chips (no quota targets) -->
          <div class="flex flex-wrap items-center gap-2">
            <button
              v-for="chip in scheduleRecapChips"
              :key="chip.key"
              type="button"
              :class="[
                'inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition',
                scheduleModeFilter === chip.key ? chip.activeClass : 'border-dc-border bg-dc-surface text-dc-fgMuted hover:text-white',
              ]"
              @click="scheduleModeFilter = chip.key"
            >
              <span v-if="chip.dotClass" :class="['h-2 w-2 rounded-full', chip.dotClass]" />
              <span>{{ chip.label }}</span>
              <span class="font-mono font-bold text-white">({{ chip.count }})</span>
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              v-if="myRole === 'owner'"
              type="button"
              class="dc-btn-secondary text-xs py-2"
              @click="openGenerateModal"
            >
              <CalendarClock class="h-3.5 w-3.5 text-dc-cyan" />
              Atur Jadwal Tetap
            </button>
            <button
              type="button"
              class="dc-btn-primary text-xs py-2"
              @click="shell.openScheduleCreateModal({ classId: classroom.id })"
            >
              <Plus class="h-3.5 w-3.5" />
              Tambah Pengganti
            </button>
          </div>
        </div>

        <div v-if="loadingSchedules" class="space-y-2.5">
          <div v-for="i in 4" :key="i" class="h-20 rounded-2xl bg-dc-surface2/50 animate-pulse" />
        </div>

        <CommonEmptyState
          v-else-if="visibleClassSchedules.length === 0"
          title="Belum ada jadwal pertemuan"
          description="Ketua kelas dapat mengatur jadwal tetap satu semester atau anggota dapat menambahkan kelas pengganti."
        >
          <template #action>
            <button
              v-if="myRole === 'owner'"
              type="button"
              class="dc-btn-primary text-xs mt-1"
              @click="openGenerateModal"
            >
              <CalendarClock class="h-3.5 w-3.5" />
              Atur Jadwal Tetap Semester
            </button>
          </template>
        </CommonEmptyState>

        <div v-else class="space-y-2.5">
          <div
            v-for="sched in visibleClassSchedules"
            :key="`cs-${sched.id}`"
            :class="[
              'dc-card rounded-2xl p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 cursor-pointer hover:border-dc-primary/50 transition',
              DELIVERY_MODE_META[normalizeDeliveryMode(sched.delivery_mode)].accentClass,
            ]"
            @click="openScheduleDetail(sched.id)"
          >
            <div class="min-w-0 space-y-1.5">
              <div class="flex flex-wrap items-center gap-2">
                <CommonStatusBadge :variant="sched.is_recurring ? 'primary' : 'violet'">
                  {{ sched.meeting_number ? `Pertemuan ${sched.meeting_number}` : getScheduleCategoryLabel(sched.category) }}
                </CommonStatusBadge>
                <CommonStatusBadge v-if="sched.is_recurring && sched.category !== 'kuliah'" variant="neutral">
                  {{ getScheduleCategoryLabel(sched.category) }}
                </CommonStatusBadge>
                <CommonDeliveryModeBadge :mode="sched.delivery_mode" size="xs" />
                <span
                  v-if="sched.time_slot_label"
                  class="rounded bg-dc-surface2 border border-dc-border px-1.5 py-0.5 font-mono text-[10px] font-semibold text-dc-fgMuted"
                >
                  Sesi {{ sched.time_slot_label }}
                </span>
              </div>

              <div class="text-sm font-bold text-white leading-snug">{{ sched.title }}</div>

              <div class="text-xs text-dc-fgMuted flex flex-wrap items-center gap-x-2 gap-y-1">
                <span class="font-mono text-dc-cyan">
                  {{ formatShortDate(sched.start_time) }} · {{ formatTimeRange(sched.start_time, sched.end_time) }}
                </span>
                <template v-if="sched.delivery_mode === 'online' && isHttpUrl(sched.location)">
                  <a
                    :href="sched.location || '#'"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1 text-dc-cyan font-semibold hover:underline"
                    @click.stop
                  >
                    <ExternalLink class="h-3 w-3" />
                    Buka Tautan Meeting
                  </a>
                </template>
                <span v-else-if="sched.location">· {{ sched.location }}</span>
                <span v-else-if="normalizeDeliveryMode(sched.delivery_mode) === 'tbd'" class="text-amber-300/80">
                  · Menunggu ketetapan mode pelaksanaan
                </span>
              </div>
            </div>

            <!-- Inline 1-Click Mode Toggle (Owner for recurring, Creator/Owner for extra) -->
            <div class="flex items-center gap-2 shrink-0" @click.stop>
              <div v-if="canEditScheduleItem(sched)" class="dc-tab-track">
                <button
                  v-for="opt in inlineModeButtons"
                  :key="opt.key"
                  type="button"
                  :disabled="updatingModeId === sched.id"
                  :class="[
                    'rounded-lg px-2.5 py-1 text-[11px] font-semibold transition',
                    normalizeDeliveryMode(sched.delivery_mode) === opt.key
                      ? opt.activeClass
                      : 'text-dc-fgMuted hover:text-white',
                  ]"
                  @click="quickSwitchScheduleMode(sched, opt.key)"
                >
                  {{ opt.label }}
                </button>
              </div>
              <button
                type="button"
                class="dc-btn-secondary py-1.5 px-3 text-xs"
                @click="openScheduleDetail(sched.id)"
              >
                Detail
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: TUGAS KELAS (3.2B) -->
      <div v-else-if="activeTab === 'tasks'" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="dc-tab-track">
            <button
              v-for="ft in taskFilterTabs"
              :key="ft.key"
              type="button"
              :class="['dc-tab-item', taskFilter === ft.key ? 'dc-tab-item-active' : '']"
              @click="changeTaskFilter(ft.key)"
            >
              {{ ft.label }}
            </button>
          </div>
          <button
            type="button"
            class="dc-btn-primary text-xs"
            @click="shell.openTaskModal({ classId: classroom.id })"
          >
            <Plus class="h-4 w-4" />
            Buat Tugas Kelas
          </button>
        </div>

        <CommonEmptyState
          v-if="classTasks.length === 0"
          title="Belum ada tugas di filter ini"
          description="Tambahkan tugas kelas baru untuk dibagikan dan dipantau progres pengerjaannya."
        />

        <div v-else class="space-y-3">
          <div v-for="task in classTasks" :key="task.id" class="dc-card rounded-2xl p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-2 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-sm sm:text-base font-bold text-white">{{ task.title }}</h3>
                <CommonStatusBadge :variant="task.my_status === 'done' ? 'mint' : formatDueBadge(task.due_date).urgent ? 'danger' : 'neutral'">
                  {{ task.my_status === 'done' ? 'Selesai' : formatDueReadable(task.due_date) }}
                </CommonStatusBadge>
              </div>
              <p v-if="task.description" class="text-xs text-dc-fgMuted leading-relaxed">{{ task.description }}</p>
              <div class="flex flex-wrap items-center gap-2 pt-1">
                <CommonFileChip
                  v-for="att in task.attachments"
                  :key="att.id"
                  :format="att.file_format"
                  :title="att.title"
                  :file-name="att.file_name"
                  :file-size-bytes="att.file_size_bytes"
                  :external-url="att.external_url"
                  :download-path="att.attachment_type === 'file' ? `/attachments/${att.id}/download` : null"
                />
                <span class="rounded-lg bg-dc-surface2 border border-dc-border px-2.5 py-1 text-[11px] font-semibold text-dc-body">
                  {{ task.completed_members }}/{{ task.total_members }} Selesai
                </span>
              </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
              <NuxtLink :to="`/assignments?taskId=${task.id}`" class="dc-btn-secondary py-2 px-3.5 text-xs">
                Detail
              </NuxtLink>
              <button
                type="button"
                :class="task.my_status === 'done' ? 'dc-btn-secondary py-2 px-3.5 text-xs' : 'dc-btn-primary py-2 px-3.5 text-xs'"
                @click="toggleClassTaskDone(task)"
              >
                <Check class="h-3.5 w-3.5" />
                {{ task.my_status === 'done' ? 'Batal Selesai' : 'Tandai Selesai' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: MATERI & CATATAN (3.2C / M1.3) -->
      <div v-else-if="activeTab === 'materials'" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="dc-tab-track overflow-x-auto max-w-full">
            <button
              v-for="mt in materialFilterTabs"
              :key="mt.key"
              type="button"
              :class="['dc-tab-item', materialFilter === mt.key ? 'dc-tab-item-active' : '']"
              @click="changeMaterialFilter(mt.key)"
            >
              {{ mt.label }}
            </button>
          </div>
          <button type="button" class="dc-btn-primary text-xs" @click="uploadModalOpen = true">
            <Plus class="h-4 w-4" />
            Tambah Materi
          </button>
        </div>

        <CommonEmptyState
          v-if="visibleMaterialTopics.length === 0 && (!showNotesSection || sharedNotes.length === 0)"
          title="Belum ada materi atau catatan di kategori ini"
          description="Unggah slide PPT, modul PDF, tautan referensi, atau bagikan catatan kelas."
        />

        <div v-else class="grid gap-5 lg:grid-cols-2 items-start">
          <!-- Grouped Materials by Topic -->
          <section
            v-for="group in visibleMaterialTopics"
            :key="group.topic"
            class="dc-card rounded-2xl p-5 space-y-3"
          >
            <h3 class="text-sm font-bold text-white">{{ group.topic }}</h3>
            <div class="space-y-2.5">
              <div
                v-for="mat in group.items"
                :key="mat.id"
                class="dc-subcard rounded-xl p-3.5 flex items-center justify-between gap-3"
              >
                <div class="flex items-start gap-3 min-w-0">
                  <span
                    :class="[
                      'mt-0.5 shrink-0 rounded px-2 py-0.5 font-mono text-[10px] font-bold uppercase',
                      mat.material_type === 'pdf'
                        ? 'bg-sky-500/20 text-sky-400'
                        : mat.material_type === 'ppt'
                          ? 'bg-dc-primary/20 text-dc-primary'
                          : 'bg-dc-surface text-dc-cyan border border-dc-border',
                    ]"
                  >
                    {{ mat.file_format }}
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ mat.title }}</div>
                    <p v-if="mat.description" class="text-[11px] text-dc-fgMuted mt-0.5 line-clamp-2">
                      {{ mat.description }}
                    </p>
                    <div class="text-[10px] text-dc-fgLight font-mono mt-1">
                      {{ mat.uploader?.name || 'Anggota Kelas' }}
                      <template v-if="mat.file_size_bytes"> · {{ formatFileSize(mat.file_size_bytes) }}</template>
                    </div>
                  </div>
                </div>

                <div class="flex items-center gap-1.5 shrink-0">
                  <button type="button" class="dc-btn-secondary py-1.5 px-3 text-xs" @click="openMaterial(mat)">
                    {{ mat.material_type === 'link' ? 'Buka' : 'Unduh' }}
                  </button>
                  <button
                    v-if="auth.user?.id === mat.uploaded_by || myRole === 'owner'"
                    type="button"
                    class="flex h-8 w-8 items-center justify-center rounded-xl bg-dc-danger/10 text-red-300 hover:bg-dc-danger/25 transition"
                    title="Hapus materi"
                    @click="deleteMaterial(mat)"
                  >
                    <Trash2 class="h-3.5 w-3.5" />
                  </button>
                </div>
              </div>
            </div>
          </section>

          <!-- Shared Notes -->
          <section v-if="showNotesSection && sharedNotes.length > 0" class="dc-card rounded-2xl p-5 space-y-3">
            <h3 class="text-sm font-bold text-white">Catatan Dibagikan ke Kelas</h3>
            <div class="space-y-2.5">
              <div
                v-for="note in sharedNotes"
                :key="note.id"
                class="dc-subcard rounded-xl p-3.5 flex items-center justify-between gap-3"
              >
                <div class="flex items-start gap-3 min-w-0">
                  <span class="mt-0.5 shrink-0 rounded bg-dc-surface text-dc-mint border border-dc-border px-2 py-0.5 font-mono text-[10px] font-bold">
                    CATATAN
                  </span>
                  <div class="min-w-0">
                    <div class="text-xs font-bold text-white truncate">{{ note.title }}</div>
                    <div class="text-[11px] text-dc-fgMuted mt-0.5">
                      Ditulis oleh {{ note.author?.name || 'Anggota' }}
                    </div>
                  </div>
                </div>
                <NuxtLink :to="`/notes/${note.id}`" class="dc-btn-secondary py-1.5 px-3 text-xs shrink-0">
                  Baca
                </NuxtLink>
              </div>
            </div>
          </section>
        </div>
      </div>

      <!-- TAB 4: KELOMPOK (3.2D — Privacy Isolation & No Member Cap) -->
      <div v-else-if="activeTab === 'groups'" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <h2 class="text-sm font-semibold text-dc-body">Daftar Kelompok Tugas Besar</h2>
          <button type="button" class="dc-btn-primary text-xs" @click="createWsModalOpen = true">
            <Plus class="h-4 w-4" />
            Buat Kelompok
          </button>
        </div>

        <CommonEmptyState
          v-if="classGroups.length === 0"
          title="Belum ada kelompok tugas di kelas ini"
          description="Buat workspace kelompok untuk mulai membagi tugas di papan Kanban tanpa batasan jumlah anggota."
        />

        <div v-else class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
          <article
            v-for="grp in classGroups"
            :key="grp.id"
            :class="[
              'dc-card rounded-2xl p-5 flex flex-col justify-between gap-4 transition',
              grp.is_member ? 'border-dc-primary shadow-dc-primary' : '',
            ]"
          >
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-2">
                <CommonStatusBadge v-if="grp.is_member" variant="mint">Kelompok Anda</CommonStatusBadge>
                <CommonStatusBadge v-else :variant="grp.is_private ? 'violet' : 'neutral'">
                  {{ grp.is_private ? 'Ruang Kerja Privat' : 'Tim Kelas' }}
                </CommonStatusBadge>

                <span class="font-mono text-xs font-semibold text-dc-fgMuted">
                  {{ grp.summary.progress_pct }}% selesai
                </span>
              </div>

              <div>
                <h3 class="text-sm sm:text-base font-bold text-white">{{ grp.name }}</h3>
                <p class="text-xs text-dc-fgMuted mt-1">
                  {{ grp.members_count }} anggota · Ketua: {{ grp.leader?.name || '—' }}
                </p>
              </div>

              <div class="h-1.5 w-full rounded-full bg-dc-canvas overflow-hidden">
                <div class="h-full rounded-full bg-dc-mint transition-all" :style="{ width: `${grp.summary.progress_pct}%` }" />
              </div>
            </div>

            <NuxtLink
              v-if="grp.is_member"
              :to="`/workspaces/${grp.id}`"
              class="dc-btn-primary w-full py-2.5 text-xs"
            >
              Buka Papan Kanban
            </NuxtLink>
            <button
              v-else
              type="button"
              class="dc-btn-secondary w-full py-2.5 text-xs"
              @click="openReadOnlyGroup(grp)"
            >
              Ringkasan Saja
            </button>
          </article>
        </div>
      </div>

      <!-- TAB 5: ANGGOTA (3.2E) -->
      <div v-else-if="activeTab === 'members'" class="space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
          <div class="dc-tab-track overflow-x-auto max-w-full">
            <button
              v-for="rt in memberRoleTabs"
              :key="rt.key"
              type="button"
              :class="['dc-tab-item', memberRoleFilter === rt.key ? 'dc-tab-item-active' : '']"
              @click="changeMemberFilter(rt.key)"
            >
              {{ rt.label }}
            </button>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative w-full sm:w-56">
              <Search class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-dc-fgLight" />
              <input v-model="memberSearch" type="text" placeholder="Cari nama atau NIM..." class="dc-input pl-9 py-2 text-xs" />
            </div>
            <button type="button" class="dc-btn-secondary text-xs py-2" @click="copyCode(classroom.class_code)">
              <Copy class="h-3.5 w-3.5" />
              Salin Kode Undangan
            </button>
          </div>
        </div>

        <div class="dc-card rounded-2xl p-4 sm:p-5 space-y-2.5">
          <div
            v-for="m in classMembers"
            :key="m.user_id"
            class="dc-subcard rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
          >
            <div class="flex items-center gap-3 min-w-0">
              <span
                :class="[
                  'flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                  m.role === 'owner' ? 'bg-dc-primary text-white' : 'bg-dc-surface text-dc-body border border-dc-border',
                ]"
              >
                {{ getInitials(m.name) }}
              </span>
              <div class="min-w-0">
                <div class="text-xs sm:text-sm font-bold text-white truncate">
                  {{ m.name }}
                  <span v-if="m.user_id === auth.user?.id" class="text-dc-cyan">(Anda)</span>
                </div>
                <div class="font-mono text-[11px] text-dc-fgMuted truncate">
                  {{ m.nim || '—' }} · {{ m.email }}
                </div>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
              <CommonStatusBadge v-for="g in m.groups" :key="g.workspace_id" variant="neutral">
                {{ g.name }}
              </CommonStatusBadge>

              <CommonStatusBadge :variant="m.role === 'owner' ? 'mint' : 'neutral'">
                {{ m.role === 'owner' ? 'Ketua Kelas' : 'Anggota' }}
              </CommonStatusBadge>

              <button
                v-if="myRole === 'owner' && m.user_id !== classroom.owner_id"
                type="button"
                class="dc-btn-secondary py-1 px-2.5 text-[11px]"
                @click="toggleMemberRole(m)"
              >
                {{ m.role === 'owner' ? 'Turunkan' : 'Jadikan Pengurus' }}
              </button>

              <button
                v-if="(myRole === 'owner' && m.user_id !== classroom.owner_id) || (m.user_id === auth.user?.id && m.user_id !== classroom.owner_id)"
                type="button"
                class="dc-btn-danger py-1 px-2.5 text-[11px]"
                @click="removeMember(m)"
              >
                {{ m.user_id === auth.user?.id ? 'Keluar' : 'Keluarkan' }}
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Modals -->
      <ClassroomsClassroomEditModal
        v-model="editModalOpen"
        :classroom="classroom"
        @updated="onClassUpdated"
        @deleted="navigateTo('/classrooms')"
      />

      <ClassroomsMaterialUploadModal
        v-model="uploadModalOpen"
        :class-id="classroom.id"
        @uploaded="reloadActiveData"
      />

      <ClassroomsGroupSummaryModal v-model="summaryModalOpen" :group="selectedReadOnlyGroup" />

      <WorkspacesCreateWorkspaceModal
        v-model="createWsModalOpen"
        :fixed-class-id="classroom.id"
        @created="(wsId) => navigateTo(`/workspaces/${wsId}`)"
      />

      <!-- Modal Atur Jadwal Tetap Semester -->
      <CommonBaseModal
        v-model="generateModalOpen"
        title="Atur Jadwal Tetap Semester"
        :subtitle="classroom.name"
        size="lg"
      >
        <form class="space-y-4" @submit.prevent="submitGenerateSchedules">
          <ClassroomsBaseScheduleFields
            v-model="baseScheduleForm"
            :class-type="classroom.class_type || 'kuliah'"
          />

          <label class="flex items-center gap-2.5 rounded-xl bg-dc-surface2/60 border border-dc-border px-3.5 py-2.5 text-xs text-dc-body cursor-pointer select-none">
            <input v-model="replaceFutureRecurring" type="checkbox" class="h-4 w-4 accent-dc-primary rounded" />
            <span>Ganti jadwal rutin mendatang dengan pengaturan baru (pertemuan yang sudah lewat tetap disimpan)</span>
          </label>

          <div class="flex justify-end gap-2.5 pt-1">
            <button type="button" class="dc-btn-secondary" @click="generateModalOpen = false">Batal</button>
            <button type="submit" class="dc-btn-primary" :disabled="generatingSchedules">
              <Loader2 v-if="generatingSchedules" class="h-4 w-4 animate-spin" />
              <span>Simpan &amp; Buat Jadwal</span>
            </button>
          </div>
        </form>
      </CommonBaseModal>

      <SchedulesScheduleDetailModal
        v-model="scheduleModalOpen"
        :schedule-id="activeScheduleId"
        :owner-class-ids="myRole === 'owner' ? [classroom.id] : []"
        @changed="reloadActiveData"
      />
    </template>
  </div>
</template>

<script setup lang="ts">
import { CalendarClock, Check, Copy, ExternalLink, Loader2, Pencil, Plus, Search, Trash2, Upload } from 'lucide-vue-next'
import type { BaseScheduleFormModel } from '~/components/classrooms/BaseScheduleFields.vue'
import { extractApiError } from '~/composables/useApi'
import {
  DELIVERY_MODE_META,
  getScheduleCategoryLabel,
  isHttpUrl,
  normalizeDeliveryMode,
  slotToClockRange,
  useScheduleSlots,
} from '~/composables/useScheduleSlots'
import type {
  ClassMaterial,
  Classroom,
  ClassroomGroupCard,
  ClassroomMember,
  ClassroomTaskItem,
  Note,
  Schedule,
  ScheduleDeliveryMode,
  ScheduleModeCounts,
} from '~/types/academate'

definePageMeta({
  middleware: 'auth',
})

const route = useRoute()
const auth = useAuthStore()
const shell = useAppShellStore()
const { apiFetch, downloadFile } = useApi()
const { formatShortDate, formatTimeRange, formatDueBadge, formatDueReadable, formatFileSize, getTodayKey } = useDateTime()
const { slotConfig } = useScheduleSlots()
const confirm = useConfirm()
const toast = useToast()

const classId = computed(() => Number(route.params.id))

type TabKey = 'summary' | 'schedules' | 'tasks' | 'materials' | 'groups' | 'members'
const activeTab = ref<TabKey>(
  (['summary', 'schedules', 'tasks', 'materials', 'groups', 'members'].includes(String(route.query.tab))
    ? route.query.tab
    : 'summary') as TabKey
)

const loading = ref(false)
const classroom = ref<Classroom | null>(null)
const myRole = ref<'owner' | 'member'>('member')

const summaryData = ref<{
  material_breakdown: { ppt: number; pdf: number; link: number }
  upcoming_schedules: Schedule[]
  recent_materials: ClassMaterial[]
  recent_tasks: Array<{ id: number; title: string; due_date: string }>
} | null>(null)

// Schedules tab state
const classSchedules = ref<Schedule[]>([])
const loadingSchedules = ref(false)
const scheduleModeCounts = ref<ScheduleModeCounts>({ total: 0, offline: 0, online: 0, tbd: 0, upcoming_tbd: 0 })
const scheduleModeFilter = ref<'all' | ScheduleDeliveryMode>('all')
const updatingModeId = ref<number | null>(null)
const scheduleModalOpen = ref(false)
const activeScheduleId = ref<number | null>(null)
const generateModalOpen = ref(false)
const generatingSchedules = ref(false)
const replaceFutureRecurring = ref(true)
const baseScheduleForm = ref<BaseScheduleFormModel>({
  schedule_day_of_week: 1,
  schedule_start_clock: '08:00',
  schedule_end_clock: '10:00',
  schedule_time_slot: '1/2',
  semester_start_date: getTodayKey(),
  total_meetings: 14,
  pattern: 'hybrid_offline',
  initial_mode_weeks: 5,
  remind_before_minutes: 60,
  slot_config_start: slotConfig.value.startClock,
  slot_config_minutes: slotConfig.value.slotMinutes,
})

// Tasks tab state
const classTasks = ref<ClassroomTaskItem[]>([])
const taskCounts = ref({ all: 0, active: 0, done: 0 })
const taskFilter = ref<'all' | 'active' | 'done'>('all')

// Materials tab state
const materials = ref<ClassMaterial[]>([])
const sharedNotes = ref<Note[]>([])
const materialCounts = ref({ all: 0, ppt: 0, pdf: 0, link: 0, notes: 0 })
const materialFilter = ref<'all' | 'ppt' | 'pdf' | 'link' | 'notes'>('all')

// Groups tab state
const classGroups = ref<ClassroomGroupCard[]>([])
const selectedReadOnlyGroup = ref<ClassroomGroupCard | null>(null)
const summaryModalOpen = ref(false)
const createWsModalOpen = ref(false)

// Members tab state
const classMembers = ref<ClassroomMember[]>([])
const memberRoleFilter = ref<'all' | 'owner' | 'member'>('all')
const memberSearch = ref('')

// Modals
const editModalOpen = ref(false)
const uploadModalOpen = ref(false)

const subTabs = computed(() => [
  { key: 'summary' as const, label: 'Ringkasan' },
  { key: 'schedules' as const, label: `Jadwal (${classroom.value?.schedules_count ?? scheduleModeCounts.value.total})` },
  { key: 'tasks' as const, label: `Tugas Kelas (${classroom.value?.tasks_count ?? taskCounts.value.all})` },
  { key: 'materials' as const, label: `Materi & Catatan (${classroom.value?.materials_count ?? materialCounts.value.all})` },
  { key: 'groups' as const, label: `Kelompok (${classroom.value?.workspaces_count ?? classGroups.value.length})` },
  { key: 'members' as const, label: `Anggota (${classroom.value?.members_count ?? classMembers.value.length})` },
])

const scheduleRecapChips = computed(() => [
  {
    key: 'all' as const,
    label: 'Semua',
    count: scheduleModeCounts.value.total,
    dotClass: '',
    activeClass: 'border-dc-primary bg-dc-primary/15 text-white',
  },
  {
    key: 'offline' as const,
    label: 'Offline',
    count: scheduleModeCounts.value.offline,
    dotClass: 'bg-dc-mint',
    activeClass: 'border-dc-mint bg-dc-mint/15 text-dc-mint',
  },
  {
    key: 'online' as const,
    label: 'Online',
    count: scheduleModeCounts.value.online,
    dotClass: 'bg-dc-cyan',
    activeClass: 'border-dc-cyan bg-dc-cyan/15 text-dc-cyan',
  },
  {
    key: 'tbd' as const,
    label: 'Belum Ditentukan',
    count: scheduleModeCounts.value.tbd,
    dotClass: 'bg-dc-amber',
    activeClass: 'border-dc-amber bg-dc-amber/15 text-amber-300',
  },
])

const inlineModeButtons: Array<{ key: ScheduleDeliveryMode; label: string; activeClass: string }> = [
  { key: 'offline', label: 'Offline', activeClass: 'bg-dc-mint/20 text-dc-mint' },
  { key: 'online', label: 'Online', activeClass: 'bg-dc-cyan/20 text-dc-cyan' },
  { key: 'tbd', label: 'TBD', activeClass: 'bg-dc-amber/20 text-amber-300' },
]

const visibleClassSchedules = computed(() => {
  if (scheduleModeFilter.value === 'all') return classSchedules.value
  return classSchedules.value.filter(
    (s) => normalizeDeliveryMode(s.delivery_mode) === scheduleModeFilter.value
  )
})

const taskFilterTabs = computed(() => [
  { key: 'all' as const, label: `Semua (${taskCounts.value.all})` },
  { key: 'active' as const, label: `Aktif (${taskCounts.value.active})` },
  { key: 'done' as const, label: `Selesai (${taskCounts.value.done})` },
])

const materialFilterTabs = computed(() => [
  { key: 'all' as const, label: `Semua (${materialCounts.value.all})` },
  { key: 'ppt' as const, label: `Slide PPT (${materialCounts.value.ppt})` },
  { key: 'pdf' as const, label: `Dokumen PDF (${materialCounts.value.pdf})` },
  { key: 'link' as const, label: `Tautan (${materialCounts.value.link})` },
  { key: 'notes' as const, label: `Catatan (${materialCounts.value.notes})` },
])

const memberRoleTabs = computed(() => [
  { key: 'all' as const, label: 'Semua Anggota' },
  { key: 'owner' as const, label: 'Pengurus' },
  { key: 'member' as const, label: 'Mahasiswa' },
])

const visibleMaterialTopics = computed(() => {
  if (materialFilter.value === 'notes') return []
  const map = new Map<string, ClassMaterial[]>()
  for (const m of materials.value) {
    const topic = m.topic?.trim() || 'Materi Umum'
    if (!map.has(topic)) map.set(topic, [])
    map.get(topic)!.push(m)
  }
  return Array.from(map.entries()).map(([topic, items]) => ({ topic, items }))
})

const showNotesSection = computed(() => materialFilter.value === 'all' || materialFilter.value === 'notes')

function getInitials(name: string): string {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase() || '')
    .join('')
}

async function fetchSummary() {
  loading.value = true
  try {
    const res = await apiFetch<{
      data: {
        classroom: Classroom
        my_role: 'owner' | 'member'
        schedule_mode_counts?: ScheduleModeCounts
        material_breakdown: { ppt: number; pdf: number; link: number }
        upcoming_schedules: Schedule[]
        recent_materials: ClassMaterial[]
        recent_tasks: Array<{ id: number; title: string; due_date: string }>
      }
    }>(`/classrooms/${classId.value}/summary`)
    classroom.value = res.data.classroom
    myRole.value = res.data.my_role
    if (res.data.schedule_mode_counts) {
      scheduleModeCounts.value = res.data.schedule_mode_counts
    }
    summaryData.value = {
      material_breakdown: res.data.material_breakdown,
      upcoming_schedules: res.data.upcoming_schedules,
      recent_materials: res.data.recent_materials,
      recent_tasks: res.data.recent_tasks,
    }
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat detail kelas.').message)
    await navigateTo('/classrooms')
  } finally {
    loading.value = false
  }
}

async function fetchSchedules() {
  loadingSchedules.value = true
  try {
    const res = await apiFetch<{ data: Schedule[]; counts: ScheduleModeCounts }>(
      `/classrooms/${classId.value}/schedules`
    )
    classSchedules.value = res.data
    if (res.counts) scheduleModeCounts.value = res.counts
  } finally {
    loadingSchedules.value = false
  }
}

function canEditScheduleItem(sched: Schedule): boolean {
  if (typeof sched.can_edit === 'boolean') return sched.can_edit
  if (sched.is_recurring) return myRole.value === 'owner'
  return myRole.value === 'owner' || sched.created_by === auth.user?.id
}

function openScheduleDetail(id: number) {
  activeScheduleId.value = id
  scheduleModalOpen.value = true
}

async function quickSwitchScheduleMode(sched: Schedule, nextMode: ScheduleDeliveryMode) {
  if (normalizeDeliveryMode(sched.delivery_mode) === nextMode) return
  updatingModeId.value = sched.id
  try {
    const res = await apiFetch<{ data: Schedule }>(`/schedules/${sched.id}/mode`, {
      method: 'PATCH',
      body: { delivery_mode: nextMode },
    })
    const idx = classSchedules.value.findIndex((item) => item.id === sched.id)
    if (idx >= 0) {
      classSchedules.value[idx] = { ...classSchedules.value[idx], ...res.data }
    }
    await fetchSummary()
    toast.success(`Status "${sched.title}" diubah ke ${DELIVERY_MODE_META[nextMode].label}.`)
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengubah status jadwal.').message)
  } finally {
    updatingModeId.value = null
  }
}

function openGenerateModal() {
  const c = classroom.value
  const todayKey = getTodayKey()
  const range = slotToClockRange(1, 2, slotConfig.value)
  const isPraktikum = c?.class_type === 'praktikum'
  let pattern: BaseScheduleFormModel['pattern'] = isPraktikum ? 'all_offline' : 'hybrid_offline'
  if (isPraktikum) {
    pattern = c?.initial_mode === 'online' ? 'all_online' : 'all_offline'
  } else {
    if (c?.initial_mode === 'offline' && !c.initial_mode_weeks) pattern = 'all_offline'
    else if (c?.initial_mode === 'online') pattern = 'all_online'
    else if (c?.initial_mode === 'tbd') pattern = 'all_tbd'
  }

  baseScheduleForm.value = {
    schedule_day_of_week: c?.schedule_day_of_week || 1,
    schedule_start_clock: c?.schedule_start_clock || range.startTime,
    schedule_end_clock: c?.schedule_end_clock || range.endTime,
    schedule_time_slot: c?.schedule_time_slot || (c?.schedule_start_clock ? null : '1/2'),
    semester_start_date: c?.semester_start_date || todayKey,
    total_meetings: c?.total_meetings || 14,
    pattern,
    initial_mode_weeks: 5,
    remind_before_minutes: c?.initial_mode === 'online' ? 30 : 60,
    slot_config_start: c?.slot_config_start || slotConfig.value.startClock,
    slot_config_minutes: c?.slot_config_minutes || slotConfig.value.slotMinutes,
  }
  generateModalOpen.value = true
}

async function submitGenerateSchedules() {
  if (!classroom.value) return
  generatingSchedules.value = true
  try {
    const b = baseScheduleForm.value
    let initialMode: ScheduleDeliveryMode = 'tbd'
    let initialModeWeeks: number | null = null
    if (b.pattern === 'hybrid_offline') {
      initialMode = 'offline'
      initialModeWeeks = 5
    } else if (b.pattern === 'all_offline') {
      initialMode = 'offline'
    } else if (b.pattern === 'all_online') {
      initialMode = 'online'
    }

    const res = await apiFetch<{
      data: { classroom: Classroom; generated_count: number; counts: ScheduleModeCounts }
    }>(`/classrooms/${classroom.value.id}/schedules/generate`, {
      method: 'POST',
      body: {
        schedule_day_of_week: b.schedule_day_of_week,
        schedule_start_clock: b.schedule_start_clock,
        schedule_end_clock: b.schedule_end_clock || null,
        schedule_time_slot: b.schedule_time_slot || null,
        semester_start_date: b.semester_start_date,
        total_meetings: b.total_meetings,
        initial_mode: initialMode,
        initial_mode_weeks: initialModeWeeks,
        slot_config_start: b.slot_config_start,
        slot_config_minutes: b.slot_config_minutes,
        remind_before_minutes: b.remind_before_minutes,
        replace_future_recurring: replaceFutureRecurring.value,
      },
    })
    classroom.value = { ...classroom.value, ...res.data.classroom }
    scheduleModeCounts.value = res.data.counts
    generateModalOpen.value = false
    toast.success(`${res.data.generated_count} jadwal pertemuan berhasil dibuat otomatis.`)
    await reloadActiveData()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengatur jadwal tetap kelas.').message)
  } finally {
    generatingSchedules.value = false
  }
}

async function fetchTasks() {
  const res = await apiFetch<{ data: ClassroomTaskItem[]; counts: typeof taskCounts.value }>(
    `/classrooms/${classId.value}/assignments`,
    { query: { filter: taskFilter.value } }
  )
  classTasks.value = res.data
  taskCounts.value = res.counts
}

async function fetchMaterials() {
  const apiType = materialFilter.value === 'notes' ? 'all' : materialFilter.value
  const res = await apiFetch<{
    data: {
      materials: ClassMaterial[]
      shared_notes: Note[]
      counts: typeof materialCounts.value
    }
  }>(`/classrooms/${classId.value}/materials`, { query: { type: apiType } })
  materials.value = res.data.materials
  sharedNotes.value = res.data.shared_notes
  materialCounts.value = res.data.counts
}

async function fetchGroups() {
  const res = await apiFetch<{ data: ClassroomGroupCard[] }>(`/classrooms/${classId.value}/groups`)
  classGroups.value = res.data
}

async function fetchMembers() {
  const res = await apiFetch<{ data: ClassroomMember[] }>(`/classrooms/${classId.value}/members`, {
    query: {
      role: memberRoleFilter.value,
      ...(memberSearch.value.trim() ? { search: memberSearch.value.trim() } : {}),
    },
  })
  classMembers.value = res.data
}

async function loadTabData(tab: TabKey) {
  try {
    if (tab === 'summary') await fetchSummary()
    else if (tab === 'schedules') await fetchSchedules()
    else if (tab === 'tasks') await fetchTasks()
    else if (tab === 'materials') await fetchMaterials()
    else if (tab === 'groups') await fetchGroups()
    else if (tab === 'members') await fetchMembers()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memuat data tab.').message)
  }
}

function selectTab(tab: TabKey) {
  activeTab.value = tab
  loadTabData(tab)
}

function changeTaskFilter(f: typeof taskFilter.value) {
  taskFilter.value = f
  fetchTasks()
}

function changeMaterialFilter(f: typeof materialFilter.value) {
  materialFilter.value = f
  fetchMaterials()
}

function changeMemberFilter(f: typeof memberRoleFilter.value) {
  memberRoleFilter.value = f
  fetchMembers()
}

let memberTimer: ReturnType<typeof setTimeout> | null = null
watch(memberSearch, () => {
  if (activeTab.value !== 'members') return
  if (memberTimer) clearTimeout(memberTimer)
  memberTimer = setTimeout(fetchMembers, 280)
})

async function reloadActiveData() {
  await fetchSummary()
  if (activeTab.value !== 'summary') {
    await loadTabData(activeTab.value)
  }
  shell.refreshCounts()
}

watch(() => shell.refreshTick, reloadActiveData)

async function copyCode(code: string) {
  try {
    await navigator.clipboard.writeText(code)
    toast.success(`Kode kelas ${code} disalin.`)
  } catch {
    toast.info(`Kode kelas: ${code}`)
  }
}

async function openMaterial(mat: ClassMaterial) {
  if (mat.material_type === 'link' && mat.external_url) {
    window.open(mat.external_url, '_blank', 'noopener,noreferrer')
    return
  }
  try {
    await downloadFile(`/materials/${mat.id}/download`, mat.file_name || `${mat.title}.pdf`)
  } catch (err: unknown) {
    toast.error(err instanceof Error ? err.message : 'Gagal mengunduh materi.')
  }
}

async function deleteMaterial(mat: ClassMaterial) {
  const ok = await confirm.ask({
    title: 'Hapus Materi?',
    message: `Materi "${mat.title}" akan dihapus dari ruang kelas.`,
    confirmText: 'Hapus',
    danger: true,
  })
  if (!ok) return
  try {
    await apiFetch(`/materials/${mat.id}`, { method: 'DELETE' })
    toast.success('Materi berhasil dihapus.')
    await reloadActiveData()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal menghapus materi.').message)
  }
}

async function toggleClassTaskDone(task: ClassroomTaskItem) {
  const nextStatus = task.my_status === 'done' ? 'todo' : 'done'
  try {
    await apiFetch(`/assignments/${task.id}/progress`, {
      method: 'PATCH',
      body: { status: nextStatus },
    })
    toast.success(nextStatus === 'done' ? 'Tugas ditandai selesai.' : 'Status tugas dikembalikan ke belum selesai.')
    await fetchTasks()
    shell.refreshCounts()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memperbarui progres tugas.').message)
  }
}

function openReadOnlyGroup(grp: ClassroomGroupCard) {
  selectedReadOnlyGroup.value = grp
  summaryModalOpen.value = true
}

async function toggleMemberRole(m: ClassroomMember) {
  if (!classroom.value) return
  const nextRole = m.role === 'owner' ? 'member' : 'owner'
  try {
    await apiFetch(`/classrooms/${classroom.value.id}/members/${m.user_id}`, {
      method: 'PATCH',
      body: { role: nextRole },
    })
    toast.success(`Peran ${m.name} diperbarui.`)
    await fetchMembers()
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal mengubah peran anggota.').message)
  }
}

async function removeMember(m: ClassroomMember) {
  if (!classroom.value) return
  const isSelf = m.user_id === auth.user?.id
  const ok = await confirm.ask({
    title: isSelf ? 'Keluar dari Kelas?' : 'Keluarkan Anggota?',
    message: isSelf
      ? `Anda akan keluar dari ruang kelas ${classroom.value.name}.`
      : `${m.name} akan dikeluarkan dari ruang kelas ini.`,
    confirmText: isSelf ? 'Keluar Kelas' : 'Keluarkan',
    danger: true,
  })
  if (!ok) return
  try {
    await apiFetch(`/classrooms/${classroom.value.id}/members/${m.user_id}`, { method: 'DELETE' })
    toast.success(isSelf ? 'Anda keluar dari kelas.' : `${m.name} dikeluarkan dari kelas.`)
    if (isSelf) {
      shell.refreshCounts()
      await navigateTo('/classrooms')
    } else {
      await reloadActiveData()
    }
  } catch (err: unknown) {
    toast.error(extractApiError(err, 'Gagal memproses anggota.').message)
  }
}

function onClassUpdated(updated: Classroom) {
  classroom.value = { ...classroom.value, ...updated }
}

onMounted(async () => {
  await fetchSummary()
  if (activeTab.value !== 'summary') {
    await loadTabData(activeTab.value)
  }
})
</script>
