# Resources Library & Private Storage

## Model
- `learning_resources`: `owner_id`, `subject_id` (nullable), `title`, `description`, `category`, `type` (`file | external_link`), `external_url`, `disk` (`local`), `disk_path`, `original_name`, `mime_type`, `size_bytes`, `status` (`active | archived`).
- `lesson_resources` & `homework_attachments`: pivot tables allowing resources to be reused across multiple lessons, homework items, and academic years **without duplicating files**.

## Security & Limits
- All uploaded files are stored on the **private `local` disk** under `private/learning/resources/` with UUID filenames.
- Downloads are served exclusively via authorized controller `GET /learning/resources/{resource}/download` (requires `auth`, `verified`, and `permission:learning_resources.download`).
- Upload validation enforces MIME/extension allowlist and `learning_settings.max_upload_mb` (default 25 MB). Large videos default to `external_link` (YouTube/Vimeo).
- Resources are **archived** rather than hard-deleted (`ConfirmDialog` -> `POST /learning/resources/{resource}/archive`) so historical references remain intact.
