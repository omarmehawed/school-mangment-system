# School Profile Specification

- **Single-School Enforcement:** `school_profiles.singleton_key = 1` (unique) guarantees exactly one school profile per installation — zero multi-tenancy.
- **Fields:** Bilingual names (`name_en`, `name_ar`), `official_name`, `display_name`, unique `code`, `classification` (`private`, `public`, `international`, `language`, `national`, `other`), `educational_system`, `established_year`, bilingual descriptions, `supported_stages` (`kindergarten`, `primary`, `preparatory`, `secondary`, `other`), `status` (`setup_incomplete`, `active`, `temporarily_closed`, `archived`), and full contact details (`email`, phones, `whatsapp`, address, city, governorate, country, postal code, website).
- **Routes & UI:** `GET/PUT /school-setup/profile` (`school_profile.view`, `school_profile.update`) → `resources/js/pages/school-setup/profile.tsx`.
