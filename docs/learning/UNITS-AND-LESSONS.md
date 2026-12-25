# Units & Lessons

## Single-Language Teacher Content Rule
Per Phase 12 §2.E, teacher-authored fields (`learning_units.title/description/objectives`, `lessons.title/summary/body/objectives`) are **single-language** (one field). Bilingual pairs remain strictly for institutional system entities (subjects, grades, classes).

## Authoring & Sanitization
- Dedicated Lesson Editor page (`resources/js/pages/learning/lesson-editor.tsx`) uses TipTap (`RichTextEditor`) with headings, bold/italic, lists, links, images, and tables, plus a "Preview as student" toggle.
- Server-side `HtmlSanitizerService` strips `<script>`, `<style>`, `<object>`, `<embed>`, event handlers (`on*`), `javascript:` URIs, and any `<iframe>` whose host is not in `learning_settings.allowed_embed_providers` (default: `youtube.com`, `youtu.be`, `vimeo.com`).

## Per-Class Publishing & Visibility
- `lesson_publications` (`UNIQUE(learning_space_id, lesson_id)`) controls `draft | scheduled | published | hidden`.
- "Publish to My Classes" modal (`learning/space-show.tsx`) publishes or schedules a lesson across sibling spaces with per-class `publish_at` timestamps.
- `PublishScheduledLearningContentJob` (every 5 minutes, idempotent) promotes due `scheduled` publications to `published`.
- Unpublished lessons return `403 Forbidden` to students even on direct URL access (`GET /student/learning/lessons/{lesson}`).
