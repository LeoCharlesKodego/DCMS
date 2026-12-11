# LibreOffice Installer Manifest

- **Version**: 26.8.3
- **Download URL**: https://download.documentfoundation.org/libreoffice/stable/26.8.3/win/x86_64/LibreOffice_26.8.3_Win_x86-64.msi
- **Filename**: LibreOffice_26.8.3_Win_x86-64.msi
- **File size**: 376311808 bytes (≈359 MB)
- **SHA-256**: 0e6918c273eabbdbbd800ee0dacbbf130a14c13c2e4cec861b06dd59e015bf94
- **Branch**: "still" (most stable)
- **Platform**: Windows x64
- **Distribution license**: Mozilla Public License 2.0 (MPL-2.0). The LibreOffice License Notice at https://www.libreoffice.org/license/ provides the full legal terms. The installer must ship the license text and provide a link to the source code repository.

## Installer Behavior

The installer should detect an existing `soffice.exe` and skip installation if found. Check for the presence of `C:\Program Files\LibreOffice\program\soffice.exe` before proceeding with installation. If found, the install step should be skipped entirely.

## Smallest Feature Set for DOCX/XLSX Conversion

The minimum ADDLOCAL features required to convert DOCX and XLSX files are:

```
ADDLOCAL=Core,Writer,Calc
```

- **Core**: Essential LibreOffice components
- **Writer**: Required for DOCX conversion (writer_pdf_Export filter)
- **Calc**: Required for XLSX conversion (calc_pdf_Export filter)
- **NOT included**: Impress, Draw, Base, help, or extra languages

## Silent per-machine Install Command

```
msiexec /i "LibreOffice_26.8.3_Win_x86-64.msi" /qn ADDLOCAL=Core,Writer,Calc
```

## Verified Conversions

- **DOCX → PDF**: Successfully converted using `soffice.exe --headless --convert-to pdf`
  - Input: `test.docx` (simple text document)
  - Output: `test.pdf` (5,297 bytes, generated 2026-12-09)
- **XLSX → PDF**: Successfully converted using `soffice.exe --headless --convert-to pdf`
  - Input: `test.xlsx` (3-row, 3-column spreadsheet)
  - Output: `test.pdf` (21,059 bytes, generated 2026-12-09)

Both conversions produced valid PDFs with the expected content from the source files.