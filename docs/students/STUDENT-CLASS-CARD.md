# Student Class Card (بطاقة الفصل)

- **Single Card View & Print:** `GET /students/cards/enrollment/{enrollment}` (`student_cards.view`)
- **Batch Class Print (A4 2-up Grid):** `GET /students/cards/class/{schoolClass}` (`student_cards.print`)
- **Signed Opaque QR Verification:** `GET /students/cards/verify/{enrollment}` (requires Laravel `signed` middleware + `auth` + `student_cards.view` + `StudentPolicy::view`).
- **Security:** QR payload contains ONLY the signed verification URL — zero raw personal data (no national ID, phone, or address).
- **Branding:** Reads school name, logo, and primary color dynamically from Phase 05 `school_profiles` + `school_brandings`.
- **Year Fidelity:** Generated per `StudentEnrollment` record, so historical years render that year's exact branch, stage, grade, class, and class teacher.
