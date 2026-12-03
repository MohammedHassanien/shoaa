CREATE TABLE IF NOT EXISTS users (
 id BIGSERIAL PRIMARY KEY, full_name VARCHAR(120) NOT NULL, email VARCHAR(180) NOT NULL UNIQUE,
 phone VARCHAR(30), password_hash TEXT NOT NULL, role VARCHAR(20) NOT NULL CHECK(role IN ('admin','teacher','student')),
 grade VARCHAR(20) CHECK(grade IN ('prep','secondary') OR grade IS NULL), is_active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS classrooms (
 id BIGSERIAL PRIMARY KEY, teacher_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
 class_name VARCHAR(120) NOT NULL, description TEXT, join_code VARCHAR(16) NOT NULL UNIQUE,
 is_active BOOLEAN NOT NULL DEFAULT TRUE, created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS classroom_students (
 id BIGSERIAL PRIMARY KEY, classroom_id BIGINT NOT NULL REFERENCES classrooms(id) ON DELETE CASCADE,
 student_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE, joined_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
 UNIQUE(classroom_id,student_id)
);
CREATE TABLE IF NOT EXISTS lessons (
 id BIGSERIAL PRIMARY KEY, classroom_id BIGINT NOT NULL REFERENCES classrooms(id) ON DELETE CASCADE,
 title VARCHAR(180) NOT NULL, description TEXT, video_filename VARCHAR(255) NOT NULL,
 created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_classrooms_teacher ON classrooms(teacher_id);
CREATE INDEX IF NOT EXISTS idx_members_student ON classroom_students(student_id);
CREATE INDEX IF NOT EXISTS idx_lessons_class ON lessons(classroom_id);
