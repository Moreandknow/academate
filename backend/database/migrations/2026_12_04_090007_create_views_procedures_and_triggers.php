<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Views
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_workspace_contribution AS
SELECT
    wm.workspace_id,
    wm.user_id,
    u.name AS user_name,
    u.nim AS user_nim,
    wm.role AS member_role,
    COALESCE(SUM(CASE WHEN wt.status = 'Done' THEN wt.weight ELSE 0 END), 0) AS done_weight,
    COUNT(CASE WHEN wt.status = 'Done' THEN 1 END) AS done_tasks_count,
    COUNT(CASE WHEN wt.status = 'In Progress' THEN 1 END) AS in_progress_tasks_count,
    COUNT(CASE WHEN wt.status = 'To Do' THEN 1 END) AS todo_tasks_count,
    COALESCE(tot.total_done_weight, 0) AS total_done_weight,
    CASE
        WHEN COALESCE(tot.total_done_weight, 0) = 0 THEN 0.00
        ELSE ROUND(
            COALESCE(SUM(CASE WHEN wt.status = 'Done' THEN wt.weight ELSE 0 END), 0)
            / tot.total_done_weight * 100, 1
        )
    END AS contribution_pct
FROM workspace_members wm
JOIN users u ON u.id = wm.user_id
LEFT JOIN workspace_tasks wt
    ON wt.workspace_id = wm.workspace_id
    AND wt.assignee_id = wm.user_id
LEFT JOIN (
    SELECT workspace_id, SUM(weight) AS total_done_weight
    FROM workspace_tasks
    WHERE status = 'Done'
    GROUP BY workspace_id
) tot ON tot.workspace_id = wm.workspace_id
GROUP BY
    wm.workspace_id, wm.user_id, u.name, u.nim, wm.role, tot.total_done_weight
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_workspace_status_summary AS
SELECT
    w.id AS workspace_id,
    w.class_id,
    w.name AS workspace_name,
    w.due_date,
    w.is_private,
    COUNT(CASE WHEN wt.status = 'To Do' THEN 1 END) AS todo_count,
    COALESCE(SUM(CASE WHEN wt.status = 'To Do' THEN wt.weight ELSE 0 END), 0) AS todo_weight,
    COUNT(CASE WHEN wt.status = 'In Progress' THEN 1 END) AS in_progress_count,
    COALESCE(SUM(CASE WHEN wt.status = 'In Progress' THEN wt.weight ELSE 0 END), 0) AS in_progress_weight,
    COUNT(CASE WHEN wt.status = 'Done' THEN 1 END) AS done_count,
    COALESCE(SUM(CASE WHEN wt.status = 'Done' THEN wt.weight ELSE 0 END), 0) AS done_weight,
    COALESCE(SUM(wt.weight), 0) AS total_weight,
    CASE
        WHEN COALESCE(SUM(wt.weight), 0) = 0 THEN 0
        ELSE ROUND(
            COALESCE(SUM(CASE WHEN wt.status = 'Done' THEN wt.weight ELSE 0 END), 0)
            / SUM(wt.weight) * 100, 0
        )
    END AS progress_pct
FROM workspaces w
LEFT JOIN workspace_tasks wt ON wt.workspace_id = w.id
GROUP BY w.id, w.class_id, w.name, w.due_date, w.is_private
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_class_task_progress AS
SELECT
    t.id AS task_id,
    t.class_id,
    t.title,
    t.due_date,
    COUNT(DISTINCT cm.user_id) AS total_members,
    COUNT(DISTINCT CASE WHEN tc.status = 'done' THEN tc.user_id END) AS completed_members
FROM tasks t
JOIN class_members cm ON cm.class_id = t.class_id
LEFT JOIN task_completions tc ON tc.task_id = t.id AND tc.user_id = cm.user_id
GROUP BY t.id, t.class_id, t.title, t.due_date
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_user_agenda AS
SELECT
    cm.user_id,
    'Schedule' AS item_type,
    s.category AS sub_category,
    s.id AS item_id,
    s.class_id,
    c.name AS class_name,
    NULL AS workspace_id,
    NULL AS workspace_name,
    s.title,
    s.location,
    s.start_time AS event_time,
    s.end_time,
    'scheduled' AS user_status
FROM class_members cm
JOIN schedules s ON s.class_id = cm.class_id
JOIN classes c ON c.id = s.class_id
UNION ALL
SELECT
    cm.user_id,
    'Task' AS item_type,
    'tugas_kelas' AS sub_category,
    t.id AS item_id,
    t.class_id,
    c.name AS class_name,
    NULL AS workspace_id,
    NULL AS workspace_name,
    t.title,
    NULL AS location,
    t.due_date AS event_time,
    NULL AS end_time,
    COALESCE(tc.status, 'todo') AS user_status
FROM class_members cm
JOIN tasks t ON t.class_id = cm.class_id
JOIN classes c ON c.id = t.class_id
LEFT JOIN task_completions tc ON tc.task_id = t.id AND tc.user_id = cm.user_id
UNION ALL
SELECT
    wt.assignee_id AS user_id,
    'WorkspaceTask' AS item_type,
    'tugas_kelompok' AS sub_category,
    wt.id AS item_id,
    w.class_id,
    c.name AS class_name,
    w.id AS workspace_id,
    w.name AS workspace_name,
    wt.title,
    NULL AS location,
    wt.due_date AS event_time,
    NULL AS end_time,
    CASE
        WHEN wt.status = 'Done' THEN 'done'
        WHEN wt.status = 'In Progress' THEN 'in_progress'
        ELSE 'todo'
    END AS user_status
FROM workspace_tasks wt
JOIN workspaces w ON w.id = wt.workspace_id
JOIN classes c ON c.id = w.class_id
WHERE wt.assignee_id IS NOT NULL
SQL);

        // Stored Procedures
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_join_class');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_join_class(
    IN p_user_id BIGINT UNSIGNED,
    IN p_class_code VARCHAR(15)
)
BEGIN
    DECLARE v_class_id BIGINT UNSIGNED DEFAULT NULL;
    SELECT id INTO v_class_id FROM classes WHERE class_code = p_class_code LIMIT 1;

    IF v_class_id IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kode undangan kelas tidak ditemukan';
    END IF;

    INSERT IGNORE INTO class_members (class_id, user_id, role, is_archived, joined_at)
    VALUES (v_class_id, p_user_id, 'member', FALSE, UTC_TIMESTAMP());

    SELECT id, name, lecturer_name, class_code, semester
    FROM classes WHERE id = v_class_id;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_workspace_contribution');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_workspace_contribution(
    IN p_workspace_id BIGINT UNSIGNED
)
BEGIN
    SELECT * FROM v_workspace_contribution
    WHERE workspace_id = p_workspace_id
    ORDER BY contribution_pct DESC, in_progress_tasks_count DESC, user_name ASC;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_due_reminders');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_get_due_reminders(
    IN p_limit INT
)
BEGIN
    SELECT
        r.id,
        r.user_id,
        tc.telegram_chat_id,
        tc.telegram_username,
        r.remindable_type,
        r.remindable_id,
        r.reminder_label,
        COALESCE(t.title, s.title, wt.title) AS title,
        COALESCE(t.due_date, s.start_time, wt.due_date) AS event_time
    FROM reminders r
    JOIN telegram_connections tc ON tc.user_id = r.user_id AND tc.is_active = TRUE
    LEFT JOIN tasks t ON r.remindable_type = 'Task' AND t.id = r.remindable_id
    LEFT JOIN schedules s ON r.remindable_type = 'Schedule' AND s.id = r.remindable_id
    LEFT JOIN workspace_tasks wt ON r.remindable_type = 'WorkspaceTask' AND wt.id = r.remindable_id
    WHERE r.is_sent = FALSE
      AND r.attempts < 3
      AND r.remind_at <= UTC_TIMESTAMP()
      AND COALESCE(t.id, s.id, wt.id) IS NOT NULL
    ORDER BY r.remind_at ASC
    LIMIT p_limit;
END
SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_cleanup_orphan_polymorphics');
        DB::unprepared(<<<'SQL'
CREATE PROCEDURE sp_cleanup_orphan_polymorphics()
BEGIN
    DELETE r FROM reminders r LEFT JOIN tasks t ON t.id = r.remindable_id
        WHERE r.remindable_type = 'Task' AND t.id IS NULL;
    DELETE r FROM reminders r LEFT JOIN schedules s ON s.id = r.remindable_id
        WHERE r.remindable_type = 'Schedule' AND s.id IS NULL;
    DELETE r FROM reminders r LEFT JOIN workspace_tasks wt ON wt.id = r.remindable_id
        WHERE r.remindable_type = 'WorkspaceTask' AND wt.id IS NULL;
END
SQL);

        // Triggers
        $triggers = [
            'trg_classes_ai' => <<<'SQL'
CREATE TRIGGER trg_classes_ai AFTER INSERT ON classes FOR EACH ROW
BEGIN
    INSERT IGNORE INTO class_members (class_id, user_id, role, is_archived, joined_at)
    VALUES (NEW.id, NEW.owner_id, 'owner', FALSE, UTC_TIMESTAMP());
END
SQL,
            'trg_workspaces_ai' => <<<'SQL'
CREATE TRIGGER trg_workspaces_ai AFTER INSERT ON workspaces FOR EACH ROW
BEGIN
    INSERT IGNORE INTO workspace_members (workspace_id, user_id, role, joined_at)
    VALUES (NEW.id, NEW.created_by, 'leader', UTC_TIMESTAMP());
END
SQL,
            'trg_wtasks_bi' => <<<'SQL'
CREATE TRIGGER trg_wtasks_bi BEFORE INSERT ON workspace_tasks FOR EACH ROW
BEGIN
    IF NEW.assignee_id IS NOT NULL AND NOT EXISTS (
        SELECT 1 FROM workspace_members
        WHERE workspace_id = NEW.workspace_id AND user_id = NEW.assignee_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penanggung jawab (assignee) bukan anggota workspace ini';
    END IF;

    IF NEW.status = 'Done' THEN
        SET NEW.completed_at = UTC_TIMESTAMP();
    END IF;
END
SQL,
            'trg_wtasks_bu' => <<<'SQL'
CREATE TRIGGER trg_wtasks_bu BEFORE UPDATE ON workspace_tasks FOR EACH ROW
BEGIN
    IF NEW.assignee_id IS NOT NULL AND NOT (NEW.assignee_id <=> OLD.assignee_id) AND NOT EXISTS (
        SELECT 1 FROM workspace_members
        WHERE workspace_id = NEW.workspace_id AND user_id = NEW.assignee_id
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penanggung jawab (assignee) bukan anggota workspace ini';
    END IF;

    IF NEW.status = 'Done' AND OLD.status <> 'Done' THEN
        SET NEW.completed_at = UTC_TIMESTAMP();
    ELSEIF NEW.status <> 'Done' THEN
        SET NEW.completed_at = NULL;
    END IF;
END
SQL,
            'trg_wtasks_au' => <<<'SQL'
CREATE TRIGGER trg_wtasks_au AFTER UPDATE ON workspace_tasks FOR EACH ROW
BEGIN
    IF NEW.status = 'Done' AND OLD.status <> 'Done' THEN
        DELETE FROM reminders
        WHERE remindable_type = 'WorkspaceTask'
          AND remindable_id = NEW.id
          AND is_sent = FALSE;
    END IF;
END
SQL,
            'trg_tcomp_bi' => <<<'SQL'
CREATE TRIGGER trg_tcomp_bi BEFORE INSERT ON task_completions FOR EACH ROW
BEGIN
    IF NEW.status = 'in_progress' AND NEW.started_at IS NULL THEN
        SET NEW.started_at = UTC_TIMESTAMP();
    ELSEIF NEW.status = 'done' THEN
        SET NEW.started_at = COALESCE(NEW.started_at, UTC_TIMESTAMP());
        SET NEW.completed_at = UTC_TIMESTAMP();
    END IF;
END
SQL,
            'trg_tcomp_bu' => <<<'SQL'
CREATE TRIGGER trg_tcomp_bu BEFORE UPDATE ON task_completions FOR EACH ROW
BEGIN
    IF NEW.status = 'in_progress' AND OLD.status = 'todo' THEN
        SET NEW.started_at = COALESCE(OLD.started_at, UTC_TIMESTAMP());
        SET NEW.completed_at = NULL;
    ELSEIF NEW.status = 'done' AND OLD.status <> 'done' THEN
        SET NEW.completed_at = UTC_TIMESTAMP();
    ELSEIF NEW.status <> 'done' THEN
        SET NEW.completed_at = NULL;
    END IF;
END
SQL,
            'trg_tcomp_ai' => <<<'SQL'
CREATE TRIGGER trg_tcomp_ai AFTER INSERT ON task_completions FOR EACH ROW
BEGIN
    IF NEW.status = 'done' THEN
        DELETE FROM reminders
        WHERE user_id = NEW.user_id
          AND remindable_type = 'Task'
          AND remindable_id = NEW.task_id
          AND is_sent = FALSE;
    END IF;
END
SQL,
            'trg_tcomp_au' => <<<'SQL'
CREATE TRIGGER trg_tcomp_au AFTER UPDATE ON task_completions FOR EACH ROW
BEGIN
    IF NEW.status = 'done' AND OLD.status <> 'done' THEN
        DELETE FROM reminders
        WHERE user_id = NEW.user_id
          AND remindable_type = 'Task'
          AND remindable_id = NEW.task_id
          AND is_sent = FALSE;
    END IF;
END
SQL,
            'trg_tasks_ad' => <<<'SQL'
CREATE TRIGGER trg_tasks_ad AFTER DELETE ON tasks FOR EACH ROW
BEGIN
    DELETE FROM reminders WHERE remindable_type = 'Task' AND remindable_id = OLD.id;
    DELETE FROM attachments WHERE attachable_type = 'Task' AND attachable_id = OLD.id;
END
SQL,
            'trg_sched_ad' => <<<'SQL'
CREATE TRIGGER trg_sched_ad AFTER DELETE ON schedules FOR EACH ROW
BEGIN
    DELETE FROM reminders WHERE remindable_type = 'Schedule' AND remindable_id = OLD.id;
    DELETE FROM attachments WHERE attachable_type = 'Schedule' AND attachable_id = OLD.id;
END
SQL,
            'trg_wtasks_ad' => <<<'SQL'
CREATE TRIGGER trg_wtasks_ad AFTER DELETE ON workspace_tasks FOR EACH ROW
BEGIN
    DELETE FROM reminders WHERE remindable_type = 'WorkspaceTask' AND remindable_id = OLD.id;
    DELETE FROM attachments WHERE attachable_type = 'WorkspaceTask' AND attachable_id = OLD.id;
END
SQL,
            'trg_notes_ad' => <<<'SQL'
CREATE TRIGGER trg_notes_ad AFTER DELETE ON notes FOR EACH ROW
BEGIN
    DELETE FROM attachments WHERE attachable_type = 'Note' AND attachable_id = OLD.id;
END
SQL,
        ];

        foreach ($triggers as $name => $sql) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
            DB::unprepared($sql);
        }
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $triggers = [
            'trg_classes_ai',
            'trg_workspaces_ai',
            'trg_wtasks_bi',
            'trg_wtasks_bu',
            'trg_wtasks_au',
            'trg_tcomp_bi',
            'trg_tcomp_bu',
            'trg_tcomp_ai',
            'trg_tcomp_au',
            'trg_tasks_ad',
            'trg_sched_ad',
            'trg_wtasks_ad',
            'trg_notes_ad',
        ];

        foreach ($triggers as $name) {
            DB::unprepared("DROP TRIGGER IF EXISTS {$name}");
        }

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_cleanup_orphan_polymorphics');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_get_due_reminders');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_workspace_contribution');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_join_class');

        DB::unprepared('DROP VIEW IF EXISTS v_user_agenda');
        DB::unprepared('DROP VIEW IF EXISTS v_class_task_progress');
        DB::unprepared('DROP VIEW IF EXISTS v_workspace_status_summary');
        DB::unprepared('DROP VIEW IF EXISTS v_workspace_contribution');
    }
};
