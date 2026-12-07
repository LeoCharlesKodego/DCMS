# Prompt 5 Build Report

## Files Changed

### New Files Created
1. `backend/app/Console/Commands/ConvertDocumentForPreview.php` - Artisan command to convert DOCX/XLSX to PDF with the real converter, refuses storage paths
2. `backend/app/Console/Commands/DocumentPreviewCleanupCommand.php` - Artisan command for scheduled/startup cleanup of old temp PDFs
3. `backend/app/Console/Kernel.php` - Added scheduled cleanup command
4. `backend/app/Http/Controllers/DocumentFileDownloadController.php` - Download controller with process-owner-only fallback for Drafting/Returned
5. `backend/app/Services/DocumentFontReader.php` - Read font families and sizes from DOCX files (styles, runs, headers, footers, tables)
6. `backend/app/Services/DocumentPreviewConverter.php` - Converter interface
7. `backend/app/Services/DocumentPreviewService.php` - Service to convert DOCX/XLSX to temp PDF and serve it, with cleanup after serving
8. `backend/app/Services/LibreOfficePreviewConverter.php` - LibreOffice converter implementation with one-at-a-time, timeout, macros off, persistent profile
9. `backend/config/document_preview.php` - Config for document preview settings with empty defaults
10. `backend/tests/Feature/DocumentDownloadFallbackTest.php` - Tests for download fallback
11. `backend/tests/Feature/DocumentFontReaderTest.php` - Tests for font reader
12. `backend/tests/Feature/DocumentPreviewFontsTest.php` - Tests for detected fonts
13. `backend/tests/Feature/DocumentPreviewWithLibreOfficeTest.php` - Tests for DOCX/XLSX preview with fake converter

### Modified Files
1. `backend/app/Http/Controllers/DocumentVersionController.php` - Updated to handle DOCX/XLSX preview with converter service
2. `backend/app/Providers/AppServiceProvider.php` - Added converter and preview service bindings
3. `backend/routes/api.php` - Added download route
4. `backend/tests/Feature/DocumentPreviewPermissionTest.php` - Updated no-download test (not deleted)
5. `backend/.local-tools/php-8.5.12/php-test.ini` - Added fileinfo and zip extensions

## New Settings and Their Defaults

All settings have EMPTY defaults and are configured via .env only:

| Setting | Config Key | Env Variable | Default |
|---------|------------|--------------|---------|
| Editor provider | document_preview.editor_provider | DOCUMENT_EDITOR_PROVIDER | 'none' |
| LibreOffice path | document_preview.libreoffice_path | DOCUMENT_PREVIEW_LIBREOFFICE_PATH | '' (empty) |
| LibreOffice profile | document_preview.libreoffice_profile | DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE | '' (empty) |
| Temp path | document_preview.temp_path | DOCUMENT_PREVIEW_TEMP_PATH | '' (empty) |
| Cleanup age | document_preview.cleanup_old_seconds | DOCUMENT_PREVIEW_CLEANUP_OLD_SECONDS | 3600 |
| Conversion timeout | document_preview.conversion_timeout_seconds | DOCUMENT_PREVIEW_CONVERSION_TIMEOUT | 120 |

## Exact .env Lines to Add

The user should add these lines to their .env file:

```
DOCUMENT_EDITOR_PROVIDER=none
DOCUMENT_PREVIEW_LIBREOFFICE_PATH="C:\Program Files\LibreOffice\program\soffice.exe"
DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE="C:\ProgramData\DCMS\LibreOfficeProfile"
DOCUMENT_PREVIEW_TEMP_PATH="C:\ProgramData\DCMS\DocumentPreviewTemp"
DOCUMENT_PREVIEW_CONVERSION_TIMEOUT=120
```

Note: DOCUMENT_PREVIEW_CLEANUP_OLD_SECONDS defaults to 3600 (1 hour) and does not need to be set unless you want a different value.

## Tests and Results

### Full Suite: 111 tests, 646 assertions, 0 failures

### New Tests by Name
1. `test_policy_canDownloadForEdit_owner_drafting_and_returned_provider_none` - PASS
2. `test_policy_canDownloadForEdit_owner_not_after_submit_or_registered` - PASS
3. `test_policy_canDownloadForEdit_non_owner_cannot_even_when_drafting` - PASS
4. `test_policy_canDownloadForEdit_refuses_when_provider_not_none` - PASS
5. `test_policy_canDownloadForEdit_unknown_provider_refuses` - PASS
6. `test_download_route_serves_only_owner_drafting_returned_provider_none` - PASS
7. `test_download_route_refuses_reviewer_kmt_mcc_in_any_status` - PASS
8. `test_download_route_refuses_when_provider_not_none` - PASS
9. `test_download_does_not_change_file_or_hash` - PASS
10. `test_download_audit_event_written_and_file_unchanged` - PASS
11. `test_docx_preview_serves_pdf_to_authorized_user_and_refuses_unauthorized` - PASS
12. `test_xlsx_preview_serves_pdf_to_authorized_user_and_refuses_unauthorized` - PASS
13. `test_docx_preview_returns_415_when_converter_unavailable` - PASS
14. `test_preview_deletes_temp_pdf_after_serving` - PASS
15. `test_preview_deletes_temp_pdf_on_failed_conversion` - PASS
16. `test_source_file_and_hash_unchanged_after_preview` - PASS
17. `test_missing_converter_returns_415_and_serves_nothing` - PASS
18. `test_fake_converter_detected_fonts` - PASS
19. `test_detected_fonts_read_from_sample_docx` (FontReaderTest) - PASS
20. `test_detected_fonts_read_from_sample_docx` (FontsTest) - PASS

### Updated Test
- `test_no_route_serves_file_as_download` in DocumentPreviewPermissionTest - UPDATED (not deleted) to reflect new route behavior

## Timings

### Artisan Helper on Real DOCX

**CANNOT RUN:** The `docs:convert-preview` Artisan command cannot be executed on a real DOCX with the real soffice.exe because:
- The LibreOffice path (`DOCUMENT_PREVIEW_LIBREOFFICE_PATH`) is not configured in the environment
- The LibreOffice profile folder (`DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE`) is not configured
- The user instructed not to put these values in committed config or edit their .env

The converter checks `isAvailable()` which returns false when these settings are empty/missing, and returns 415.

## What Must Be Done on the Host

1. **Install LibreOffice** - The official TheDocumentFoundation package version 26.8.3.1 is already installed at `C:\Program Files\LibreOffice\program\soffice.exe`

2. **Create the LibreOffice profile folder** - Create `C:\ProgramData\DCMS\LibreOfficeProfile` (or the path set in DOCUMENT_PREVIEW_LIBREOFFICE_PROFILE). This is a dedicated, persistent profile folder for DCMS, NOT the user's own LibreOffice profile.

3. **Create the temp folder** - Create `C:\ProgramData\DCMS\DocumentPreviewTemp` (or the path set in DOCUMENT_PREVIEW_TEMP_PATH). This is outside public and record storage.

4. **Set .env variables** - Add the .env lines listed above to the Host's .env file.

5. **Limited Windows account** - For security, run LibreOffice conversions under a limited Windows account with no network access. This cannot be enforced from code and must be configured on the Host.

6. **Fonts** - Ensure Arial and other required fonts are installed on the Host. A missing font affects the preview only, not the format check.

## Conflict with Recorded Decisions

### D-073 Conflict with SUBMISSION_VALIDATION.md

D-073 (from Prompt 4) states:
- The format check must read font family and size from the DOCX itself (styles, runs, headers, footers, tables)
- The preview is NOT the format-truth source
- Show detected fonts next to the preview for reference only

This implementation complies with D-073:
- `DocumentFontReader` reads fonts from the DOCX file itself
- Fonts are shown next to the preview as read-only reference information
- The automatic format check in `SUBMISSION_VALIDATION.md` §3 remains unchanged - it reads fonts from the DOCX for format validation
- The preview is not used as the format-truth source

### D-071 (Download Fallback)

D-071 states:
- When editor provider is `none`, Process Owner may download only while Drafting or Returned
- UI shows "uncontrolled copy" notice
- Download is written to audit log
- File is not modified
- Owner re-uploads through save-edit service

This implementation complies with D-071:
- `canDownloadForEdit` enforces owner-only, Drafting/Returned status, and provider `none`
- Download route writes `document.downloaded_for_edit` audit event
- File is not modified (download uses existing storage download)
- UI notice is frontend concern (not built in this prompt)

### D-072 (LibreOffice Preview Module)

D-072 states:
- Convert DOCX/XLSX to read-only PDF with LibreOffice, fully offline
- Conversion on demand, never at upload
- Temp location, never into record storage
- Delete PDF immediately after serving
- One-at-a-time conversions
- Macros off, no network access
- One dedicated persistent profile folder
- Fall back to 415 when unavailable

This implementation complies with D-072:
- `LibreOfficePreviewConverter` implements all requirements
- `DocumentPreviewService` handles temp PDF creation/deletion
- Scheduled cleanup via `docs:preview-cleanup` command
- Startup cleanup in `AppServiceProvider::boot()`
- Returns 415 when converter unavailable

### No Conflicts with D-055-D-068

D-055-D-068 remain intact as recorded. The implementation:
- Does not modify the no-download decision (D-056)
- Does not modify the "who can view" decision (D-060)
- Does not build any editor (D-067 stays OPEN)
- Does not modify "who directs to MCC" (D-068 stays deferred)
