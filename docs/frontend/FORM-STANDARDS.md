# Form & Input Standards

- **Primary Form Driver:** Inertia `useForm` / `<Form>` paired with Laravel Form Request validation (backend validation is always authoritative).
- **Standard Wrapper:** `FormField` (`resources/js/components/forms/form-field.tsx`) pairs accessible `<Label>` (with required indicator), input control, helper hint, and Laravel `InputError`.
- **File Uploads:** `FileUpload` (`resources/js/components/forms/file-upload.tsx`) provides drag-and-drop selection, client-side size guard, file list with KB size display, removal, and server error display.
- **Layouts:** Single-column (`max-w-xl`), two-column (`grid gap-4 md:grid-cols-2`), inline filter toolbars, and dialog forms.
- **States:** Default, focused (`focus-visible:ring`), disabled, loading (`Spinner` + disabled submit), and invalid (`aria-invalid` + `InputError`).
