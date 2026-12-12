export type IndonesianTimezone = 'Asia/Jakarta' | 'Asia/Makassar' | 'Asia/Jayapura'

export interface TelegramConnection {
  id: number
  user_id: number
  telegram_chat_id: string
  telegram_username: string | null
  is_active: boolean
  remind_task_h24: boolean
  remind_task_h3: boolean
  remind_schedule_mins: number
  stop_on_task_done: boolean
  connected_at: string | null
  updated_at: string | null
}

export interface User {
  id: number
  name: string
  nim: string | null
  study_program: string | null
  email: string
  timezone: IndonesianTimezone | string
  avatar_url: string | null
  email_verified_at: string | null
  password_changed_at: string | null
  has_password?: boolean
  has_google?: boolean
  profile_completed?: boolean
  created_at: string
  updated_at: string
  telegram_connection?: TelegramConnection | null
}

export interface Attachment {
  id: number
  attachable_type: 'Schedule' | 'Task' | 'WorkspaceTask' | 'Note'
  attachable_id: number
  uploaded_by: number
  title: string
  attachment_type: 'file' | 'link'
  file_format: string
  file_name: string | null
  file_path: string | null
  file_size_bytes: number | null
  external_url: string | null
  created_at: string
}

export type ClassroomType = 'kuliah' | 'praktikum'

export interface ClassroomSummaryMini {
  id: number
  name: string
  class_code: string
  class_type?: ClassroomType
  lecturer_name?: string | null
  default_location?: string | null
  virtual_class_url?: string | null
  owner_id?: number
}

export interface Classroom {
  id: number
  name: string
  class_type?: ClassroomType
  lecturer_name: string | null
  default_location: string | null
  virtual_class_url?: string | null
  semester: string
  schedule_summary: string | null
  schedule_day_of_week?: number | null
  schedule_start_clock?: string | null
  schedule_end_clock?: string | null
  schedule_time_slot?: string | null
  semester_start_date?: string | null
  total_meetings?: number | null
  initial_mode?: ScheduleDeliveryMode | null
  initial_mode_weeks?: number | null
  slot_config_start?: string | null
  slot_config_minutes?: number | null
  description: string | null
  class_code: string
  owner_id: number
  is_archived: boolean
  my_role?: 'owner' | 'member'
  joined_at?: string | null
  members_count?: number
  materials_count?: number
  tasks_count?: number
  schedules_count?: number
  workspaces_count?: number
  created_at: string
  updated_at: string
}

export interface ClassroomMember {
  user_id: number
  name: string
  nim: string
  study_program: string
  email: string
  avatar_url: string | null
  role: 'owner' | 'member'
  joined_at: string | null
  groups: Array<{
    workspace_id: number
    name: string | null
    role: 'leader' | 'member'
  }>
}

export interface ClassMaterial {
  id: number
  class_id: number
  uploaded_by: number
  title: string
  topic: string | null
  description: string | null
  material_type: 'ppt' | 'pdf' | 'link'
  file_format: string
  file_name: string | null
  file_path: string | null
  file_size_bytes: number | null
  external_url: string | null
  created_at: string
  updated_at: string
  classroom?: ClassroomSummaryMini
  uploader?: {
    id: number
    name: string
    nim?: string
    avatar_url?: string | null
  }
}

export type ScheduleDeliveryMode = 'offline' | 'online' | 'tbd'

export interface ScheduleModeCounts {
  total: number
  offline: number
  online: number
  tbd: number
  upcoming_tbd: number
}

export type ScheduleCategory = 'kuliah' | 'pengganti' | 'praktikum' | 'ujian' | 'diskusi' | 'lainnya'

export interface Schedule {
  id: number
  class_id: number
  created_by: number
  title: string
  category: ScheduleCategory
  delivery_mode?: ScheduleDeliveryMode
  location: string | null
  description: string | null
  start_time: string
  end_time: string | null
  time_slot_label?: string | null
  is_recurring?: boolean
  meeting_number?: number | null
  can_edit?: boolean
  remind_before_minutes: number
  classroom?: ClassroomSummaryMini
  creator?: {
    id: number
    name: string
    nim?: string
  } | null
  attachments?: Attachment[]
}

export interface AgendaItem {
  item_type: 'Schedule' | 'Task' | 'WorkspaceTask'
  sub_category: string
  delivery_mode?: ScheduleDeliveryMode
  item_id: number
  class_id: number | null
  class_name: string | null
  workspace_id: number | null
  workspace_name: string | null
  title: string
  location: string | null
  event_time: string
  end_time: string | null
  time_slot_label?: string | null
  is_recurring?: boolean
  meeting_number?: number | null
  can_edit?: boolean
  remind_before_minutes?: number
  user_status: 'scheduled' | 'todo' | 'in_progress' | 'done'
  attachments?: Attachment[]
}

export type TaskProgressStatus = 'todo' | 'in_progress' | 'done'
export type KanbanStatus = 'To Do' | 'In Progress' | 'Done'

export interface AssignmentItem {
  item_type: 'Task' | 'WorkspaceTask'
  id: number
  class_id: number | null
  class_name: string | null
  workspace_id: number | null
  workspace_name: string | null
  title: string
  description: string | null
  due_date: string
  my_status: TaskProgressStatus
  personal_note?: string | null
  started_at?: string | null
  completed_at?: string | null
  remind_h24?: boolean
  remind_h3?: boolean
  weight?: number
  attachments: Attachment[]
}

export interface ClassroomTaskItem {
  id: number
  class_id: number
  created_by: number
  title: string
  description: string | null
  due_date: string
  remind_h24: boolean
  remind_h3: boolean
  my_status: TaskProgressStatus
  personal_note: string | null
  completed_members: number
  total_members: number
  attachments: Attachment[]
}

export interface WorkspaceSummaryMetrics {
  todo_count: number
  todo_weight: number
  in_progress_count: number
  in_progress_weight: number
  done_count: number
  done_weight: number
  total_weight: number
  progress_pct: number
}

export interface WorkspaceContribution {
  user_id: number
  user_name: string | null
  user_nim: string | null
  avatar_url: string | null
  member_role: 'leader' | 'member'
  done_weight: number
  done_tasks_count: number
  in_progress_tasks_count: number
  todo_tasks_count: number
  total_done_weight: number
  contribution_pct: number
}

export interface WorkspaceTask {
  id: number
  workspace_id: number
  assignee_id: number | null
  created_by: number
  title: string
  description: string | null
  due_date: string
  weight: number
  status: KanbanStatus
  completed_at: string | null
  assignee?: {
    id: number
    name: string
    nim?: string
    avatar_url?: string | null
  } | null
  creator?: {
    id: number
    name: string
    nim?: string
  } | null
  attachments?: Attachment[]
}

export interface ClassroomGroupCard {
  id: number
  class_id: number
  name: string
  description: string | null
  due_date: string | null
  is_private: boolean
  is_member: boolean
  my_role: 'leader' | 'member' | null
  members_count: number
  leader: {
    id: number
    name: string
    nim?: string
    avatar_url?: string | null
  } | null
  summary: WorkspaceSummaryMetrics
}

export interface WorkspaceListItem {
  id: number
  class_id: number
  classroom?: ClassroomSummaryMini
  name: string
  description: string | null
  due_date: string | null
  is_private: boolean
  my_role: 'leader' | 'member'
  members_count: number
  summary: WorkspaceSummaryMetrics
  contributions: WorkspaceContribution[]
}

export interface NoteChecklist {
  id: number
  note_id: number
  content: string
  is_checked: boolean
  sort_order: number
}

export interface Note {
  id: number
  user_id: number
  class_id: number | null
  category_label: string | null
  title: string
  content: string
  is_shared: boolean
  created_at: string
  updated_at: string
  classroom?: ClassroomSummaryMini | null
  author?: {
    id: number
    name: string
    nim?: string
    avatar_url?: string | null
  }
  checklists?: NoteChecklist[]
  checklists_count?: number
  checked_checklists_count?: number
  attachments?: Attachment[]
}

export interface NotificationItem {
  id: number
  user_id: number
  category: 'tenggat' | 'kelas' | 'kelompok' | 'sistem'
  title: string
  message: string
  notifiable_type: string | null
  notifiable_id: number | null
  is_read: boolean
  read_at: string | null
  created_at: string
}

export interface DashboardSummary {
  sidebar_counts: {
    classes_count: number
    active_assignments_count: number
    workspaces_count: number
    unread_notifications_count: number
  }
  kpi: {
    today_schedules_count: number
    upcoming_tasks_count: number
    due_today_count: number
    workspaces_count: number
    avg_contribution_pct: number
    notes_count: number
    materials_count: number
    notes_and_materials_count: number
  }
  today_schedules: Schedule[]
  upcoming_deadlines: Array<{
    item_type: 'Task' | 'WorkspaceTask'
    id: number
    class_id: number | null
    class_name: string | null
    workspace_id: number | null
    workspace_name: string | null
    title: string
    due_date: string | null
    attachments: Attachment[]
  }>
  workspace_progress: Array<{
    id: number
    name: string
    class_name: string | null
    due_date: string | null
    progress_pct: number
    my_contribution_pct: number
  }>
  recent_materials: ClassMaterial[]
  telegram: {
    is_connected: boolean
    is_active: boolean
    telegram_username: string | null
  }
}
