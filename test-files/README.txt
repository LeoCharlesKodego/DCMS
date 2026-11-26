ONP DCMS — TEST FILES
=====================

These six files are made up. They contain no patient information and no real
hospital procedure. Use them only for testing the ONP DCMS system.

Do not open and re-save them before testing; re-saving can change the font size
or the file type, and then the test no longer proves what it should. If a file is
damaged, ask the installer for a fresh copy of this folder.

Which file is for which scenario
--------------------------------

01-correct-procedure.pdf
  A normal PDF with readable text, the title "Fictional Training Procedure for
  Testers" and the printed code ONP-TRN-OPS-PROC-001.
  Used in: Scenario 6 (first soft copy), Scenario 17 (a new revision) and
  Scenario 20 (moving an old document in).

02-correct-procedure.docx
  The same procedure as a Word file. The title in the header block is 14 point,
  which is the required size.
  Used in: Scenario 10 (corrected file) and Scenario 11 (KMT verifies).

03-title-too-small.docx
  The same Word file, but the title is 11 point instead of 14 point. Everything
  else is correct.
  Used in: Scenario 8 (the automatic title-size check).

04-wrong-code.pdf
  A PDF whose printed code is ONP-QMS-KMT-GUID-999, not the code KMT assigned.
  Used in: Scenario 8 (the automatic code check).

05-empty.pdf
  A file with nothing in it (0 bytes). It must be refused.
  Used in: Scenario 7 (files the system should refuse).

06-not-a-pdf.pdf
  A plain text file that was renamed to look like a PDF. It must be refused.
  Used in: Scenario 7 (files the system should refuse).

For the "very big file" step in Scenario 7, use any file from your own computer
that is larger than 50 MB. None is included here, because a 50 MB file would be
too large to copy around for a test. If you do not have one, write "Could not
test" for that step only.
