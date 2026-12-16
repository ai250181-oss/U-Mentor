# U-Mentor Database Schema & Entity Relationship Documentation

## Overview

The `u_mentor` relational database preserves all 5 original baseline tables (`users`, `learning_materials`, `quizzes`, `quiz_results`, `study_plans`) and extends them non-destructively with 5 supporting tables (`courses`, `course_enrollments`, `questions`, `quiz_attempt_answers`, `feedback`) to support diagnostic quiz banks, per-question weak topic detection, role-based lecturer class authorisation, and the SDG 9 Accessible Learning & Feedback Centre.

## Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ learning_materials : "uploads"
    users ||--o{ quizzes : "creates"
    users ||--o{ quiz_results : "attempts"
    users ||--o{ study_plans : "schedules"
    users ||--o{ courses : "teaches (lecturer)"
    users ||--o{ course_enrollments : "enrolls (student)"
    users ||--o{ feedback : "submits (optional)"

    courses ||--o{ course_enrollments : "has students"
    courses ||--o{ learning_materials : "organises"
    courses ||--o{ quizzes : "contains"

    quizzes ||--o{ questions : "has"
    quizzes ||--o{ quiz_results : "evaluated in"

    quiz_results ||--o{ quiz_attempt_answers : "records"
    questions ||--o{ quiz_attempt_answers : "answered in"

    users {
        int user_id PK
        varchar full_name
        varchar email UK
        varchar password
        varchar role
        varchar chronotype
        datetime created_at
    }

    courses {
        int course_id PK
        varchar course_code UK
        varchar course_name
        text description
        int lecturer_id FK
        datetime created_at
    }

    course_enrollments {
        int enrollment_id PK
        int course_id FK
        int student_id FK
        datetime enrolled_at
    }

    learning_materials {
        int material_id PK
        int user_id FK
        int course_id FK
        varchar title
        varchar topic
        text description
        varchar file_name
        int file_size
        varchar file_type
        datetime uploaded_at
    }

    quizzes {
        int quiz_id PK
        int user_id FK
        int course_id FK
        varchar title
        varchar topic
        varchar description
        int total_questions
        tinyint is_system
        datetime created_at
    }

    questions {
        int question_id PK
        int quiz_id FK
        varchar topic
        text question_text
        varchar option_a
        varchar option_b
        varchar option_c
        varchar option_d
        char correct_option
        text explanation
        datetime created_at
    }

    quiz_results {
        int result_id PK
        int user_id FK
        int quiz_id FK
        int score
        int total_questions
        text weak_topics
        datetime completed_at
    }

    quiz_attempt_answers {
        int attempt_answer_id PK
        int result_id FK
        int question_id FK
        char selected_option
        tinyint is_correct
    }

    study_plans {
        int plan_id PK
        int user_id FK
        varchar title
        varchar topic
        date study_date
        time start_time
        int duration_minutes
        varchar chronotype
        varchar priority
        varchar status
        text notes
        datetime created_at
    }

    feedback {
        int feedback_id PK
        int user_id FK
        varchar full_name
        varchar email
        varchar category
        varchar page_affected
        varchar subject
        text message
        varchar status
        datetime created_at
    }
```

## Key Foreign Keys & Integrity Rules

- `learning_materials.user_id` -> `users.user_id` (`ON DELETE CASCADE`)
- `learning_materials.course_id` -> `courses.course_id` (`ON DELETE SET NULL`)
- `courses.lecturer_id` -> `users.user_id` (`ON DELETE CASCADE`)
- `course_enrollments.course_id` -> `courses.course_id` (`ON DELETE CASCADE`), `student_id` -> `users.user_id` (`ON DELETE CASCADE`), unique `(course_id, student_id)`
- `quizzes.user_id` -> `users.user_id` (`ON DELETE CASCADE`), `quizzes.course_id` -> `courses.course_id` (`ON DELETE SET NULL`)
- `questions.quiz_id` -> `quizzes.quiz_id` (`ON DELETE CASCADE`)
- `quiz_results.user_id` -> `users.user_id` (`ON DELETE CASCADE`), `quiz_results.quiz_id` -> `quizzes.quiz_id` (`ON DELETE CASCADE`)
- `quiz_attempt_answers.result_id` -> `quiz_results.result_id` (`ON DELETE CASCADE`), `question_id` -> `questions.question_id` (`ON DELETE CASCADE`)
- `study_plans.user_id` -> `users.user_id` (`ON DELETE CASCADE`)
- `feedback.user_id` -> `users.user_id` (`ON DELETE SET NULL`)
