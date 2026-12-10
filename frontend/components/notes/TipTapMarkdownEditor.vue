<template>
  <div class="dc-card rounded-2xl overflow-hidden flex flex-col">
    <!-- Formatting Toolbar (6.2) -->
    <div
      v-if="!readonly && editor"
      class="flex flex-wrap items-center justify-between gap-2 border-b border-dc-border bg-dc-surface2/70 px-3.5 py-2.5"
    >
      <div class="flex flex-wrap items-center gap-1">
        <button
          type="button"
          :class="btnClass(editor.isActive('heading', { level: 1 }))"
          title="Heading 1"
          @click="editor.chain().focus().toggleHeading({ level: 1 }).run()"
        >
          H1
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('heading', { level: 2 }))"
          title="Heading 2"
          @click="editor.chain().focus().toggleHeading({ level: 2 }).run()"
        >
          H2
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('bold')) + ' font-bold'"
          title="Tebal"
          @click="editor.chain().focus().toggleBold().run()"
        >
          B
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('italic')) + ' italic'"
          title="Miring"
          @click="editor.chain().focus().toggleItalic().run()"
        >
          I
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('underline')) + ' underline'"
          title="Garis Bawah"
          @click="editor.chain().focus().toggleUnderline().run()"
        >
          U
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('bulletList'))"
          title="Daftar Poin"
          @click="editor.chain().focus().toggleBulletList().run()"
        >
          • Daftar
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('taskList'))"
          title="Checklist"
          @click="editor.chain().focus().toggleTaskList().run()"
        >
          ☑ Checklist
        </button>
        <button
          type="button"
          :class="btnClass(editor.isActive('codeBlock')) + ' font-mono'"
          title="Blok Kode"
          @click="editor.chain().focus().toggleCodeBlock().run()"
        >
          &lt;/&gt; Kode
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="dc-btn-secondary py-1.5 px-2.5 text-[11px]"
          @click="$emit('attach-file')"
        >
          <Upload class="h-3 w-3" />
          Sisipkan PPT/PDF
        </button>
        <button
          type="button"
          class="dc-btn-secondary py-1.5 px-2.5 text-[11px]"
          @click="$emit('attach-link')"
        >
          <Link2 class="h-3 w-3" />
          Sisipkan Tautan
        </button>
      </div>
    </div>

    <!-- TipTap Content Area -->
    <div class="bg-dc-surface/70 flex-1">
      <EditorContent v-if="editor" :editor="editor" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { EditorContent, useEditor } from '@tiptap/vue-3'
import StarterKit from '@tiptap/starter-kit'
import TaskList from '@tiptap/extension-task-list'
import TaskItem from '@tiptap/extension-task-item'
import { Markdown } from '@tiptap/markdown'
import { Link2, Upload } from 'lucide-vue-next'

const props = withDefaults(
  defineProps<{
    modelValue: string
    readonly?: boolean
  }>(),
  { readonly: false }
)

const emit = defineEmits<{
  'update:modelValue': [val: string]
  'attach-file': []
  'attach-link': []
}>()

const editor = useEditor({
  content: props.modelValue || '',
  contentType: 'markdown',
  editable: !props.readonly,
  extensions: [
    StarterKit,
    TaskList,
    TaskItem.configure({ nested: true }),
    Markdown,
  ],
  editorProps: {
    attributes: {
      class:
        'prose prose-invert prose-sm max-w-none px-5 py-4 min-h-[380px] text-dc-body prose-headings:text-white prose-strong:text-white prose-code:text-dc-cyan prose-pre:bg-dc-canvas prose-pre:border prose-pre:border-dc-border focus:outline-none',
    },
  },
  onUpdate: ({ editor: ed }) => {
    emit('update:modelValue', ed.getMarkdown())
  },
})

watch(
  () => props.modelValue,
  (val) => {
    if (!editor.value) return
    const current = editor.value.getMarkdown()
    if ((val || '') !== current) {
      editor.value.commands.setContent(val || '', {
        contentType: 'markdown',
        emitUpdate: false,
      })
    }
  }
)

watch(
  () => props.readonly,
  (val) => {
    editor.value?.setEditable(!val)
  }
)

onBeforeUnmount(() => {
  editor.value?.destroy()
})

function btnClass(active: boolean): string {
  return active
    ? 'rounded-lg px-2.5 py-1 text-xs font-semibold bg-dc-primary text-white shadow-sm transition'
    : 'rounded-lg px-2.5 py-1 text-xs font-medium text-dc-fgMuted hover:bg-dc-surface hover:text-white transition'
}
</script>
