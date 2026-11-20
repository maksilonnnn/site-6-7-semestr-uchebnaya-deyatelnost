-- ============================================================================
-- «Опора» — учебная информационная система
-- Схема базы данных (MySQL 8.0+ / MariaDB 10.4+, InnoDB, utf8mb4_unicode_ci)
-- Спецификация v2.3, раздел 8.
--
-- Порядок создания учитывает циклическую связь users.class_id <-> classes.teacher_id
-- (раздел 8.6): users создаётся без FK на classes, ограничение добавляется после.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS
    audit_log, registration_attempts, login_attempts, settings,
    notifications, meetings, grades, lesson_progress, attempt_answers,
    test_attempts, test_assignments, answer_options, questions, tests,
    lessons, topics, classes, users, roles;

-- ----------------------------------------------------------------------------
-- 1. Роли
-- ----------------------------------------------------------------------------
CREATE TABLE roles (
    id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    code        VARCHAR(20)      NOT NULL,
    title       VARCHAR(50)      NOT NULL,
    created_at  DATETIME         NOT NULL,
    updated_at  DATETIME         NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_code (code)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Пользователи (без FK на classes — добавляется после создания classes)
-- ----------------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    role_id       INT UNSIGNED    NOT NULL,
    class_id      INT UNSIGNED    NULL,
    last_name     VARCHAR(100)    NOT NULL,
    first_name    VARCHAR(100)    NOT NULL,
    middle_name   VARCHAR(100)    NULL,
    email         VARCHAR(254)    NOT NULL,
    password_hash VARCHAR(255)    NOT NULL,
    is_blocked    TINYINT(1)      NOT NULL DEFAULT 0,
    blocked_at    DATETIME        NULL,
    blocked_by    INT UNSIGNED    NULL,
    created_at    DATETIME        NOT NULL,
    updated_at    DATETIME        NULL,
    deleted_at    DATETIME        NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role_id),
    KEY idx_users_class (class_id),
    KEY idx_users_blocked (is_blocked),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id),
    CONSTRAINT chk_users_blocked CHECK (is_blocked IN (0, 1))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Классы
-- ----------------------------------------------------------------------------
CREATE TABLE classes (
    id            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    name          VARCHAR(50)    NOT NULL,
    academic_year VARCHAR(9)     NOT NULL,
    teacher_id    INT UNSIGNED   NULL,
    invite_code   CHAR(8)        NOT NULL,
    created_at    DATETIME       NOT NULL,
    updated_at    DATETIME       NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_classes_name_year (name, academic_year),
    UNIQUE KEY uq_classes_invite (invite_code),
    KEY idx_classes_teacher (teacher_id),
    CONSTRAINT fk_classes_teacher FOREIGN KEY (teacher_id) REFERENCES users (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

ALTER TABLE users
    ADD CONSTRAINT fk_users_class FOREIGN KEY (class_id) REFERENCES classes (id);

ALTER TABLE users
    ADD CONSTRAINT fk_users_blocked_by FOREIGN KEY (blocked_by) REFERENCES users (id);

-- ----------------------------------------------------------------------------
-- 4. Темы курса
-- ----------------------------------------------------------------------------
CREATE TABLE topics (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    title       VARCHAR(150)    NOT NULL,
    description VARCHAR(500)    NULL,
    subject     VARCHAR(100)    NOT NULL,
    grade       TINYINT UNSIGNED NOT NULL,
    created_by  INT UNSIGNED    NULL,
    created_at  DATETIME        NOT NULL,
    updated_at  DATETIME        NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_topics_author FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Уроки
-- ----------------------------------------------------------------------------
CREATE TABLE lessons (
    id                INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    topic_id          INT UNSIGNED  NOT NULL,
    title             VARCHAR(150)  NOT NULL,
    summary           VARCHAR(300)  NULL,
    content_md        MEDIUMTEXT    NOT NULL,
    estimated_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    sort_order        SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_by        INT UNSIGNED  NOT NULL,
    is_published      TINYINT(1)    NOT NULL DEFAULT 0,
    published_at      DATETIME      NULL,
    created_at        DATETIME      NOT NULL,
    updated_at        DATETIME      NULL,
    deleted_at        DATETIME      NULL,
    PRIMARY KEY (id),
    KEY idx_lessons_topic_pub_sort (topic_id, is_published, sort_order),
    CONSTRAINT fk_lessons_topic  FOREIGN KEY (topic_id)   REFERENCES topics (id),
    CONSTRAINT fk_lessons_author FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT chk_lessons_published CHECK (is_published IN (0, 1)),
    CONSTRAINT chk_lessons_minutes CHECK (estimated_minutes BETWEEN 1 AND 180)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Тесты (версии, семейства версий)
--    current_*  — generated columns для ограничения «один актуальный тест
--    на урок/тему» (раздел 8.5); control_topic_id — для уникальности версий
--    контрольного теста (у него lesson_id IS NULL, обычный UNIQUE не сработает).
-- ----------------------------------------------------------------------------
CREATE TABLE tests (
    id                  INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    topic_id            INT UNSIGNED   NOT NULL,
    lesson_id           INT UNSIGNED   NULL,
    kind                ENUM('self_control', 'control') NOT NULL,
    version             INT UNSIGNED   NOT NULL DEFAULT 1,
    family_id           INT UNSIGNED   NULL,            -- id первой версии семейства
    is_current          TINYINT(1)     NOT NULL DEFAULT 0,
    title               VARCHAR(150)   NOT NULL,
    description         VARCHAR(500)   NULL,
    created_by          INT UNSIGNED   NOT NULL,
    is_published        TINYINT(1)     NOT NULL DEFAULT 0,
    published_at        DATETIME       NULL,
    time_limit_minutes  SMALLINT UNSIGNED NULL,          -- NULL = без ограничения
    max_attempts        SMALLINT UNSIGNED NULL,          -- NULL = без ограничения
    locked_at           DATETIME       NULL,             -- при создании первой попытки; не снимается
    created_at          DATETIME       NOT NULL,
    updated_at          DATETIME       NULL,
    deleted_at          DATETIME       NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tests_lesson_kind_version (lesson_id, kind, version),
    KEY idx_tests_family (family_id),
    KEY idx_tests_topic (topic_id),
    CONSTRAINT fk_tests_topic   FOREIGN KEY (topic_id)   REFERENCES topics (id),
    CONSTRAINT fk_tests_lesson  FOREIGN KEY (lesson_id)  REFERENCES lessons (id),
    CONSTRAINT fk_tests_family  FOREIGN KEY (family_id)  REFERENCES tests (id),
    CONSTRAINT fk_tests_author FOREIGN KEY (created_by)  REFERENCES users (id),
    CONSTRAINT chk_tests_kind_check CHECK (
        (kind = 'self_control' AND lesson_id IS NOT NULL)
        OR (kind = 'control' AND lesson_id IS NULL)
    ),
    CONSTRAINT chk_tests_published CHECK (is_published IN (0, 1)),
    CONSTRAINT chk_tests_current CHECK (is_current IN (0, 1)),
    CONSTRAINT chk_tests_time_limit CHECK (time_limit_minutes IS NULL OR time_limit_minutes BETWEEN 1 AND 180),
    CONSTRAINT chk_tests_max_attempts CHECK (max_attempts IS NULL OR max_attempts BETWEEN 1 AND 10)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Generated columns и UNIQUE-индексы на них добавляются после создания таблицы:
-- один актуальный тест на урок (self_control) и на тему (control),
-- уникальность версий контрольного теста (у него lesson_id IS NULL).
ALTER TABLE tests
    ADD COLUMN current_lesson_id INT UNSIGNED AS
        (IF(is_current = 1 AND kind = 'self_control', lesson_id, NULL)) STORED,
    ADD COLUMN current_topic_id INT UNSIGNED AS
        (IF(is_current = 1 AND kind = 'control', topic_id, NULL)) STORED,
    ADD COLUMN control_topic_id INT UNSIGNED AS
        (IF(kind = 'control', topic_id, NULL)) STORED;

ALTER TABLE tests
    ADD UNIQUE KEY uq_tests_current_lesson (current_lesson_id),
    ADD UNIQUE KEY uq_tests_current_topic (current_topic_id),
    ADD UNIQUE KEY uq_tests_control_topic_version (control_topic_id, version);

-- ----------------------------------------------------------------------------
-- 7. Вопросы и варианты ответов
-- ----------------------------------------------------------------------------
CREATE TABLE questions (
    id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    test_id       INT UNSIGNED    NOT NULL,
    question_text VARCHAR(1000)   NOT NULL,
    explanation   VARCHAR(2000)   NULL,
    sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at    DATETIME        NOT NULL,
    updated_at    DATETIME        NULL,
    PRIMARY KEY (id),
    KEY idx_questions_test (test_id, sort_order),
    CONSTRAINT fk_questions_test FOREIGN KEY (test_id) REFERENCES tests (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

CREATE TABLE answer_options (
    id          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    question_id INT UNSIGNED   NOT NULL,
    option_text VARCHAR(500)   NOT NULL,
    is_correct  TINYINT(1)     NOT NULL DEFAULT 0,
    sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    KEY idx_options_question (question_id, sort_order),
    CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES questions (id),
    CONSTRAINT chk_options_correct CHECK (is_correct IN (0, 1))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Назначения тестов классам (контрольный тест; дата и дедлайн для класса)
-- ----------------------------------------------------------------------------
CREATE TABLE test_assignments (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    test_id      INT UNSIGNED NOT NULL,
    class_id     INT UNSIGNED NOT NULL,
    scheduled_at DATETIME     NOT NULL,
    deadline_at  DATETIME     NULL,
    created_by   INT UNSIGNED NOT NULL,
    created_at   DATETIME     NOT NULL,
    updated_at   DATETIME     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_assignments_test_class (test_id, class_id),
    KEY idx_assignments_class_sched (class_id, scheduled_at),
    CONSTRAINT fk_assignments_test  FOREIGN KEY (test_id)    REFERENCES tests (id),
    CONSTRAINT fk_assignments_class FOREIGN KEY (class_id)   REFERENCES classes (id),
    CONSTRAINT fk_assignments_author FOREIGN KEY (created_by) REFERENCES users (id),
    CONSTRAINT chk_assignments_deadline CHECK (deadline_at IS NULL OR deadline_at >= scheduled_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Попытки тестов
--    active_test_id — generated column: одна активная попытка на тест
--    у ученика (UNIQUE по NULL не срабатывает, поэтому generated column).
-- ----------------------------------------------------------------------------
CREATE TABLE test_attempts (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    test_id        INT UNSIGNED    NOT NULL,
    assignment_id  INT UNSIGNED    NULL,
    student_id     INT UNSIGNED    NOT NULL,
    status         ENUM('in_progress', 'finished', 'expired') NOT NULL DEFAULT 'in_progress',
    score          SMALLINT UNSIGNED NULL,
    max_score      SMALLINT UNSIGNED NULL,
    started_at     DATETIME        NOT NULL,
    deadline_at    DATETIME        NULL,
    last_saved_at  DATETIME        NULL,
    finished_at    DATETIME        NULL,
    created_at     DATETIME        NOT NULL,
    PRIMARY KEY (id),
    KEY idx_attempts_student_test (student_id, test_id, started_at),
    KEY idx_attempts_assignment (assignment_id, status),
    KEY idx_attempts_test (test_id),
    CONSTRAINT fk_attempts_test       FOREIGN KEY (test_id)       REFERENCES tests (id),
    CONSTRAINT fk_attempts_assignment FOREIGN KEY (assignment_id) REFERENCES test_assignments (id),
    CONSTRAINT fk_attempts_student    FOREIGN KEY (student_id)    REFERENCES users (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

ALTER TABLE test_attempts
    ADD COLUMN active_test_id INT UNSIGNED AS
        (IF(status = 'in_progress', test_id, NULL)) STORED;

ALTER TABLE test_attempts
    ADD UNIQUE KEY uq_attempts_active (student_id, active_test_id);

-- ----------------------------------------------------------------------------
-- 10. Ответы в попытке (UNIPLE (attempt_id, question_id) — upsert автосохранения)
-- ----------------------------------------------------------------------------
CREATE TABLE attempt_answers (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    attempt_id      BIGINT UNSIGNED NOT NULL,
    question_id     INT UNSIGNED    NOT NULL,
    answer_option_id INT UNSIGNED   NULL,
    is_correct      TINYINT(1)      NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attempt_answers (attempt_id, question_id),
    CONSTRAINT fk_attempt_answers_attempt  FOREIGN KEY (attempt_id)  REFERENCES test_attempts (id),
    CONSTRAINT fk_attempt_answers_question FOREIGN KEY (question_id) REFERENCES questions (id),
    CONSTRAINT fk_attempt_answers_option   FOREIGN KEY (answer_option_id) REFERENCES answer_options (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Прогресс уроков (переход только вперёд — контролируется приложением)
-- ----------------------------------------------------------------------------
CREATE TABLE lesson_progress (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id   INT UNSIGNED    NOT NULL,
    lesson_id    INT UNSIGNED    NOT NULL,
    status       ENUM('in_progress', 'completed') NOT NULL DEFAULT 'in_progress',
    started_at   DATETIME        NOT NULL,
    completed_at DATETIME        NULL,
    updated_at   DATETIME        NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_progress_student_lesson (student_id, lesson_id),
    CONSTRAINT fk_progress_student FOREIGN KEY (student_id) REFERENCES users (id),
    CONSTRAINT fk_progress_lesson  FOREIGN KEY (lesson_id)  REFERENCES lessons (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. Оценки (test_id всегда указывает на ПЕРВУЮ версию семейства теста)
-- ----------------------------------------------------------------------------
CREATE TABLE grades (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED    NOT NULL,
    scope      ENUM('test', 'topic') NOT NULL,
    test_id    INT UNSIGNED    NULL,
    topic_id   INT UNSIGNED    NULL,
    teacher_id INT UNSIGNED    NOT NULL,
    value      TINYINT UNSIGNED NOT NULL,
    comment    VARCHAR(255)    NULL,
    graded_at  DATETIME        NOT NULL,
    created_at DATETIME        NOT NULL,
    updated_at DATETIME        NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_grades_student_test (student_id, test_id),
    UNIQUE KEY uq_grades_student_topic (student_id, topic_id),
    CONSTRAINT fk_grades_student FOREIGN KEY (student_id) REFERENCES users (id),
    CONSTRAINT fk_grades_test    FOREIGN KEY (test_id)    REFERENCES tests (id),
    CONSTRAINT fk_grades_topic   FOREIGN KEY (topic_id)   REFERENCES topics (id),
    CONSTRAINT fk_grades_teacher FOREIGN KEY (teacher_id) REFERENCES users (id),
    CONSTRAINT chk_grades_value CHECK (value BETWEEN 1 AND 5),
    CONSTRAINT chk_grades_scope CHECK (
        (scope = 'test'  AND test_id IS NOT NULL AND topic_id IS NULL)
        OR (scope = 'topic' AND topic_id IS NOT NULL AND test_id IS NULL)
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. Встречи
-- ----------------------------------------------------------------------------
CREATE TABLE meetings (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    class_id         INT UNSIGNED NOT NULL,
    teacher_id       INT UNSIGNED NOT NULL,
    title            VARCHAR(150) NOT NULL,
    description      VARCHAR(500) NULL,
    starts_at        DATETIME     NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    link             VARCHAR(2048) NOT NULL,
    status           ENUM('scheduled', 'cancelled') NOT NULL DEFAULT 'scheduled',
    created_at       DATETIME     NOT NULL,
    updated_at       DATETIME     NULL,
    PRIMARY KEY (id),
    KEY idx_meetings_class_starts (class_id, starts_at),
    CONSTRAINT fk_meetings_class   FOREIGN KEY (class_id)   REFERENCES classes (id),
    CONSTRAINT fk_meetings_teacher FOREIGN KEY (teacher_id) REFERENCES users (id),
    CONSTRAINT chk_meetings_duration CHECK (duration_minutes BETWEEN 15 AND 180),
    CONSTRAINT chk_meetings_status CHECK (status IN ('scheduled', 'cancelled'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. Уведомления (мини-окно, отдельной страницы нет)
-- ----------------------------------------------------------------------------
CREATE TABLE notifications (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED    NOT NULL,
    type        VARCHAR(40)     NOT NULL,
    title       VARCHAR(100)    NOT NULL,
    message     VARCHAR(500)    NOT NULL,
    link        VARCHAR(255)    NOT NULL DEFAULT '#',
    entity_type VARCHAR(40)     NULL,
    entity_id   BIGINT UNSIGNED NULL,
    is_read     TINYINT(1)      NOT NULL DEFAULT 0,
    created_at  DATETIME        NOT NULL,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id, is_read, created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT chk_notifications_read CHECK (is_read IN (0, 1))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. Настройки системы
-- ----------------------------------------------------------------------------
CREATE TABLE settings (
    setting_key   VARCHAR(64)  NOT NULL,
    setting_value VARCHAR(255) NOT NULL,
    updated_at    DATETIME     NULL,
    PRIMARY KEY (setting_key)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. Неудачные попытки входа (лимит: 5 за 15 минут по email и по IP)
-- ----------------------------------------------------------------------------
CREATE TABLE login_attempts (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email        VARCHAR(254)    NOT NULL,
    ip_address   VARCHAR(45)     NOT NULL,
    attempted_at DATETIME        NOT NULL,
    success      TINYINT(1)      NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_login_email (email, attempted_at),
    KEY idx_login_ip (ip_address, attempted_at),
    CONSTRAINT chk_login_success CHECK (success IN (0, 1))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. Попытки ввода кода класса (лимит: 10 неудач за час с одного IP)
-- ----------------------------------------------------------------------------
CREATE TABLE registration_attempts (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip_address   VARCHAR(45)     NOT NULL,
    invite_code  VARCHAR(32)     NOT NULL,
    attempted_at DATETIME        NOT NULL,
    success      TINYINT(1)      NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    KEY idx_reg_ip (ip_address, attempted_at),
    CONSTRAINT chk_reg_success CHECK (success IN (0, 1))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. Журнал действий администратора (P2)
-- ----------------------------------------------------------------------------
CREATE TABLE audit_log (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id    INT UNSIGNED    NULL,
    action      VARCHAR(64)     NOT NULL,
    entity_type VARCHAR(40)     NULL,
    entity_id   BIGINT UNSIGNED NULL,
    details     TEXT            NULL,
    created_at  DATETIME        NOT NULL,
    PRIMARY KEY (id),
    KEY idx_audit_actor (actor_id, created_at),
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
