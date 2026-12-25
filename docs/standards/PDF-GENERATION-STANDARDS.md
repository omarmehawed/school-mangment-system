# PDF Generation Standards (Headless Chromium)

## Engine & Configuration
All server-side PDFs are rendered by `App\Support\Pdf\ChromiumPdfService` using headless Chromium (native Ubuntu, zero Node/Puppeteer daemon required) with full HarfBuzz Arabic RTL shaping and school branding from `SchoolProfile` / `SchoolBranding`.

### Installing Chromium on Ubuntu (Production)
Choose **one** of the following:
1. **System package (recommended for production servers):**
   ```bash
   sudo apt update && sudo apt install -y chromium fonts-noto-core fonts-dejavu-core
   ```
2. **Playwright-managed Chromium:**
   ```bash
   npx playwright install chromium
   npx playwright install-deps chromium
   ```

Set the binary path explicitly in `.env` (read via `config/services.php` -> `services.pdf.chromium_binary`):
```env
PDF_CHROMIUM_BINARY=/usr/bin/chromium
```
When unset, `ChromiumPdfService::resolveChromiumBinary()` checks Playwright's cache and standard `/usr/bin/chromium*` / `/usr/bin/google-chrome` paths.

`php artisan app:health-check` runs a **critical** `PDF Renderer (Chromium)` probe on every run and fails with a clear message if Chromium is missing or cannot render a valid `%PDF-` binary.

## Chromium Flags & Security Rationale
Every invocation passes:
- `--headless=new` — uses Chromium's modern headless pipeline with identical PDF layout/Arabic shaping to desktop Chrome.
- `--disable-gpu` — avoids GPU driver/EGL failures on headless Linux servers.
- `--no-sandbox` — required on restricted Linux containers/service accounts without unprivileged user namespaces. **Mitigation:** only local server-generated `file://` Blade HTML is ever passed to Chromium (never untrusted URLs or external navigation).
- `--disable-dev-shm-usage` — writes shared memory to `/tmp` instead of `/dev/shm` to prevent crashes on small shared-memory allocations.
- `--no-pdf-header-footer` — removes browser URL/date stamps so our branded Blade headers/footers control the layout cleanly.

## Template Rules
1. **No external resources:** All CSS and assets MUST be inline or `data:` URIs (no Google Fonts CDN, no external `<img>` URLs).
2. **Strict escaping:** Render all user-supplied text via Blade `{{ ... }}` (never `{!! ... !!}` on untrusted input).
3. **Temp file cleanup:** `ChromiumPdfService` always deletes both temporary `.html` and `.pdf` files in a `finally` block.

## Synchronous vs. Queued Batch PDFs
- **Single PDFs** (single Student Class Card, Parent Summons letter, Meeting Minutes, Certificate, Incident Report, Attendance daily/history report, Admission Application) render synchronously.
- **Batch PDFs** (Student Class Cards per class, future report-card batches) run through queued jobs (`GenerateBatchClassCardsPdfJob`) tracked in `batch_pdf_jobs` with:
  - Concurrency limit via `WithoutOverlapping('batch-pdf-render')`
  - Bounded timeout (`120s`) and retries (`2`)
  - Private-disk storage (`private/pdf-batches/`) and owner/permission-checked download endpoint (`GET /students/cards/batch-jobs/{job}/download`)
  - Status & download UI screen (`GET /students/cards/batch-jobs`).
