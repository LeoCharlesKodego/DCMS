# ONP DCMS — Test Guide for Hospital Staff

This guide asks you to use the new document system the way you would use it at
work, and to write down what you see. You do not need to know anything about
computers beyond using a web browser.

The system is called **ONP DCMS** (Ospital ng Palawan Document Control Management
System). It is meant to control hospital documents the way our own guidelines say
they should be controlled: one official code per document, the right version in
use, approval in the right order, and a record of who did what.

**You are testing the system, not the hospital's rules.** If the system asks you
to do something the guidelines do not say, write it down as a problem.

## What you need

- A computer with **Chrome** or **Microsoft Edge**, up to date.
- The web address from the person who installed the system (for example,
  `http://localhost:5173`).
- **The account list the installer gave you.** It shows the role, the email and
  the password for each account you may use. Keep it private. This guide never
  prints passwords.
- The **test-files** folder from the installer. It has six made-up files and a
  `README.txt` that says which file to use where. All six are fictional and
  contain no patient information. They are either PDF (a fixed-layout document
  file) or DOCX (a Microsoft Word file).
- About two to three hours. You can stop and continue later; the system keeps
  what you saved.
- A printed copy of this guide, or a second screen, to write your answers.

**Two known limits. Do not report them as problems.**

1. **Printing paper copies is not done inside the system.** The system records
   the release; the paper copy is printed and stamped outside it.
2. **The yellow "Setup required" label stays on screen. Ignore it.**

## Who is who

The names below are the role names you will see on screen.

| Role on screen | Who this is, in one sentence |
|---|---|
| **Medical Center Chief (MCC)** | The hospital head who gives final approval to manuals, policies, procedures and guidelines. |
| **Quality Management Representative (QMR)** | The person who oversees the quality system; the QMR checks quality but is not one of the approval buttons in this test. |
| **Knowledge Management Team (KMT)** | The document control team: the only team that gives official codes, verifies, releases and distributes documents. |
| **Process Owner** | The head of the unit that owns a document; this person writes it and asks for it to be registered. |
| **Division Head** | The head of a division who reviews that division's documents before final approval. |
| **Department Head** | A department reviewer named in some document formats. |
| **Service Chief** | A service reviewer named in some document formats. |
| **Quality Management Committee** | The committee named in the guidelines for high-risk document codes; this test does not cover that committee's work. |
| **Management Committee** | The committee that identifies which documents the quality system needs. |
| **Forms Committee** | The committee that approves internal forms before they are coded. |
| **RMIC** | The Records Management Improvement Committee, named in the guidelines for archiving and disposal. |
| **Authorized Person** | The person in a unit who keeps the unit's authorized copies safe. |
| **Supervisor / Unit Section Head** | The person who passes documents down to staff and corrects non-compliance. |
| **System administrator** | The person who sets up the hospital name, units, document types and user accounts. |
| **Staff** | Any hospital employee who receives and uses released documents. |

Your installer will give you accounts only for the roles you are testing. If a
scenario asks for a role you were not given, write **Could not test** and say why.

## How to use this guide

The scenarios follow one document from the first request to the day it is
replaced. **Do them in order** unless a scenario says it can be done on its own.

Each scenario has the same parts:

- **Who signs in** — the account to use.
- **Why we check this** — the rule from our guidelines that the step tests.
- **Steps** — one action per number. Words in **bold** are the exact words on the
  screen.
- **What you should see** — what a correct system shows.
- Three boxes: **Works**, **Does not work**, **Could not test**.
- Two short questions: what you saw instead, and whether the wording was clear.

Fill in every scenario, even if it fails. A failure is useful. Do not try to make
the system pass.

A few useful words before you start:

- **Panel** means a white box on the screen.
- **Stamp** means the small coloured label that shows where a document is, such
  as **Draft**, **Released** or **Returned for revision**.
- **Check** means the system's automatic look at an uploaded file. It is not an
  approval.

---

# Part 1 — Signing in and what you may see

## Scenario 1 — Signing in and signing out

**Who signs in:** Your own account.

**Why we check this:** The guidelines give each person access according to their
job, so the system must know who is signing in before it shows any document.

**Steps**
1. Open the web address the installer gave you.
2. Type your email in **Email**.
3. Type your password in **Password**.
4. Press **Sign in**.
5. Find **Sign out** at the bottom of the left menu and press it.
6. Type your password again and press **Sign in** once more.

**What you should see:** After step 4, the **Overview** page opens with your name
and your role. After step 5, the sign-in card returns and the documents are no
longer visible.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 2 — What if I type the wrong password?

**Who signs in:** Your own account.

**Why we check this:** A wrong password must never let a person into controlled
documents, and the message must not say whether the email or the password was
wrong.

**Steps**
1. On the sign-in card, type your email.
2. Type a wrong password.
3. Press **Sign in**.

**What you should see:** A red message says **The email or password is
incorrect.** You stay on the sign-in card and no documents appear.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 3 — Seeing only what my job allows

**Who signs in:** Your own account. If you were given more than one role, repeat
for each role.

**Why we check this:** The guidelines assign different work to each role; a
person must not see menus for work that is not theirs.

**Steps**
1. Sign in.
2. Look at every item in the left menu.
3. Write the menu names you see on the line below.
4. Compare them with the table under this scenario.
5. Open **Overview** and read the summary.
6. If you have a second role, sign out and repeat.

**What you should see:** The left menu matches your role in the table below. A
role with no document work sees **Overview** only, and its summary may say that
no counts are available; that is not a failure.

| Role | Menu items you should see |
|---|---|
| Medical Center Chief (MCC) | Overview, My tasks, Approval workflow, Document registry |
| Quality Management Representative (QMR) | Overview, My tasks, Approval workflow, Document registry |
| Knowledge Management Team (KMT) | Overview, My tasks, Approval workflow, Document registry, Distribution, Document migration, External references, Records & retention, Reports & audit |
| Process Owner | Overview, My tasks, Approval workflow, Document registry |
| Division Head | Overview, My tasks, Approval workflow, Document registry |
| Department Head | Overview, Document registry |
| Service Chief | Overview, Document registry |
| RMIC | Overview only, with the message **No summary counts are available for this role yet.** |
| Quality Management Committee, Management Committee, Forms Committee, Authorized Person, Supervisor / Unit Section Head | Overview only |
| System administrator | Overview, plus the setup menus named in Scenario 23 |

Menus I see: __________________________________________________________

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 2 — A new document, from request to first upload

**Do Scenarios 4 to 10 in order.** Each one needs the one before it.

## Scenario 4 — A Process Owner asks to register a new procedure

**Who signs in:** Process Owner.

**Why we check this:** The guidelines say a Process Owner identifies the need and
requests a document before it can be coded; the system must record the title,
type and owning unit first.

**Steps**
1. Open **Document registry**.
2. Under **Register a document**, leave **Document title** empty.
3. Choose any **Document type** and **Owning unit**.
4. Press **Add to register**.
5. Now type this title: `Fictional Training Procedure for Testers`.
6. Choose the document type **Sample Procedure** and the unit **Sample
   Operations Unit**.
7. Press **Add to register**.

**What you should see:** At step 4 the save stops and the screen points at the
empty title. At step 7 a new row appears with the title, **Awaiting code** and
**Rev 1.0**.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 5 — KMT gives the official document code

**Who signs in:** KMT.

**Why we check this:** The guidelines say KMT is the only team that assigns an
official code, after checking the official lists and the next free number.

**Steps**
1. Open **Document registry**.
2. Press **Load official code lists**.
3. Find the row **Fictional Training Procedure for Testers** and press
   **Details**.
4. Open **Assign official code**.
5. Choose service **TRN — Training Service**.
6. Choose section **OPS — Operations Section** and code document type
   **PROC — Sample Procedure**.
7. Press **Assign code**.

**What you should see:** The row now shows a code in the form
**ONP-TRN-OPS-PROC-001**. The number is chosen by the system; if the last number
is not 001, that is normal. Write the code you got: ______________________

If the service, section or type in steps 5 and 6 is not offered, use the training
values your installer added and write down the code you see instead. The test files
carry the example code, so a different code means the files will show a
**Warning**, which is expected and is explained in Scenario 8.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 6 — The Process Owner uploads the soft copy

**Who signs in:** Process Owner.

**Why we check this:** The guidelines say the soft copy is submitted first; the
paper copy is printed only after approval and release.

**Steps**
1. Open **Document registry**.
2. Find your document and press **Details**.
3. Open **Upload first draft**.
4. Choose `01-correct-procedure.pdf` from the test-files folder in the **Files**
   box.
5. Press **Save draft version**.
6. Scroll down to **Submission check results** and read the rows.

**What you should see:** The file is saved as a draft and the system's automatic
check runs. The rows show a name, a stamp such as **Pass**, **Warning**,
**Block** or **Manual**, and a short plain sentence. No technical text or raw
data appears.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 7 — Files the system should refuse

**Who signs in:** Process Owner.

**Why we check this:** The guidelines allow only the approved formats, reject empty
files, and set a maximum size; a renamed file must not slip through.

**Steps**
1. Open your document's **Details**.
2. Open **Replace current files and rerun checks**.
3. Choose `06-not-a-pdf.pdf`.
4. Press **Replace current file set** and read the message.
5. Choose `05-empty.pdf` and press **Replace current file set** again.
6. Read the message.
7. If you have any file larger than 50 MB, try it and read the message. If you do
   not have one, write **Could not test** for this step only.

**What you should see:** The renamed text file is refused with a message naming
the expected and detected type, and the empty file is refused with a plain
message. A file over 50 MB is refused before it is read, asking for a smaller
file. None of the three is silently accepted.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 8 — What if the file is wrong?

**Who signs in:** Process Owner.

**Why we check this:** The guidelines set a 14-point title and a fixed document
code; the system must catch a file that does not follow them instead of accepting
it silently.

**Steps**
1. Open your document's **Details**.
2. Open **Replace current files and rerun checks**.
3. Choose `03-title-too-small.docx`.
4. Press **Replace current file set**.
5. Read **Submission check results**.
6. Repeat steps 2 to 4 with `04-wrong-code.pdf`.
7. Read **Submission check results** again and leave this wrong file in place for
the next scenario.

**What you should see:** The small-title DOCX gets a **Warning** on **Title
size**, and the wrong-code PDF gets a **Warning** on **Code match** showing both
codes. The warnings stay recorded until the files are corrected.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 9 — The Division Head returns the document for correction

**Who signs in:** Process Owner, then Division Head.

**Why we check this:** The guidelines say the division that owns a document
reviews it before final approval, and a document that is not right must go back to
its owner with instructions instead of being approved.

**Steps**
1. As Process Owner, open **Document registry**.
2. Find your document and press **Details**.
3. Find the button **submit** and press it. The stamp changes to **Submitted**.
4. Sign out and sign in as Division Head.
5. Open **Approval workflow** and press **Details** on the document.
6. Read the five-step strip: **Division: Review** is marked **Current step**.
7. Type a reason in the reason box, for example `Title size is too small.`
8. Press **Return to Owner**.

**What you should see:** The document's stamp changes to **Returned for
revision**. The reason you typed is shown with the version under the heading
**Return to Owner**. The document leaves the Division Head's list.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 10 — The Process Owner corrects it and sends it again

**Who signs in:** Process Owner.

**Why we check this:** The guidelines say the Process Owner applies the approved
code and correct format, then resubmits; the old, wrong file must not be used.

**Steps**
1. Open **My tasks**.
2. Find the returned document and press **Details**.
3. Read the reason the Division Head gave.
4. Open **Replace current files and rerun checks**.
5. Choose `02-correct-procedure.docx`.
6. Press **Replace current file set**.
7. Find the button **submit** and press it.

**What you should see:** The corrected DOCX is saved and checked. The stamp
changes to **Submitted**, and the document moves to the Division Head's
**Approval workflow** list for the next pass. The return reason stays in the
document's history.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 3 — Approval in the correct order

**Do Scenario 11 next, then Scenarios 12 to 15 in order.**

## Scenario 11 — The Division Head forwards the corrected document to KMT

**Who signs in:** Division Head.

**Why we check this:** The guidelines say the owning division reviews its content
before document control performs its format review.

**Steps**
1. Open **Approval workflow**.
2. Find the corrected document and press **Details**.
3. Read the five-step strip: **Division: Review** is marked **Current step**, and
   the line above it should read **Review pass 2**.
4. Type an optional comment, for example `Content checked.`
5. Press **Forward to KMT**.

**What you should see:** The stamp changes to **In review**, and the document moves
to KMT's **Approval workflow** list. The history shows who reviewed it and when.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 12 — KMT performs the format review

**Who signs in:** KMT.

**Why we check this:** The guidelines say no document reaches approval until KMT
has verified the request, the code and the file format; the same check applies
again after a correction.

**Steps**
1. Open **Approval workflow**.
2. Find the document and press **Details**.
3. Read **Submission check results** for the corrected DOCX.
4. Read the five-step strip: **KMT: Format Review** is marked **Current step**.
5. Type a short note in the reason box, for example `Corrected file checked.`
6. Press **Accepted**.

**What you should see:** The DOCX passes the check, or shows only a warning or
manual item that your note resolves. Pressing **Accepted** moves the document to
the MCC and changes the stamp to **Ready for approval**.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 13 — The Medical Center Chief approves

**Who signs in:** Medical Center Chief (MCC).

**Why we check this:** The guidelines make the MCC the final approving authority,
and the QMR is not part of this approval.

**Steps**
1. Open **Approval workflow**.
2. Find the document and press **Details**.
3. Read the five-step strip: **MCC: Approval** is marked **Current step**, and no
   QMR step appears anywhere in it.
4. Check that the three buttons **Approved**, **Returned**, and **Rejected** are
   offered.
5. Press **Approved**.

**What you should see:** The stamp changes to **Approved**. **Returned** and
**Rejected** each go back to the owner and require a written reason; neither was
pressed in this test.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 14 — The Process Owner proposes the date it takes effect

**Who signs in:** Process Owner.

**Why we check this:** The guidelines separate approval from the date a document
starts to be used; a document must not be released before that date.

**Steps**
1. Open **My tasks**.
2. Find the document and press **Details**.
3. Find **Proposed effective date** and choose today's date.
4. Press **propose effective date**.

**What you should see:** The proposed date is saved and shown with the version.
The document is still **Approved**, not **Released**.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 15 — KMT confirms the date and releases the document

**Who signs in:** KMT. The same KMT account that performed the format review
may also register and release the document.

**Why we check this:** The guidelines say KMT stamps and registers the master
copy and releases it; only after release may a paper copy be printed and used.
The person who verified a document should not also release it.

**Steps**
1. Open **My tasks** or **Document registry**.
2. Find the document and press **Details**.
3. Find **Confirm proposed effective date** and check the date.
4. Press **confirm effective date**.
5. Press **release**.

**What you should see:** The stamp changes to **Released** and the effective date
appears in the registry; the paper copy may now be printed outside the system.
The same KMT account may verify and release. It could not, however, have
decided two of steps 2 to 4 in one pass; that rule does not apply to release.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 4 — Giving the document to staff

## Scenario 16 — KMT distributes the released document, and staff confirm receipt

**Who signs in:** KMT, then Staff.

**Why we check this:** The guidelines say KMT issues controlled copies and keeps a
distribution record; the person who receives a copy must be able to confirm it.

**Steps**
1. As KMT, open **Document registry**.
2. Find the released document and press **Details**.
3. Press **Prepare distribution**.
4. Choose the staff account in **Targets**.
5. Keep **Require recipient acknowledgment** ticked.
6. Press **Issue exact-version distribution**.
7. Sign out and sign in as Staff. Open **Distribution**.
8. Press **Acknowledge receipt** on the document.

**What you should see:** KMT sees the distribution in **Distribution history**
with the recipient and status. Staff sees the document under **Distributed to
me** and, after step 8, the receipt says **Acknowledged**.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 5 — Changing a document later

## Scenario 17 — A new revision, and what happens to the old one

**Who signs in:** Process Owner, then KMT.

**Why we check this:** The guidelines say a revision gets a new version number,
the old version is kept, and the old version must stop being used once the new one
is released.

**Steps**
1. As Process Owner, open the released document's **Details**.
2. Open **Upload revision**.
3. Choose revision type **Minor (+0.1)**.
4. Type a change summary, for example `Updated contact details.`
5. Choose `01-correct-procedure.pdf` and press **Save draft version**.
6. Read the version cards.
7. As KMT, open the same document and read the version cards again.

**What you should see:** The new version is **Revision 1.1** with the stamp
**Draft**, and the old **Revision 1.0** is still **Released**. The old version
becomes **Superseded** only after the new revision is approved and released, so
do not expect it yet.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 6 — Records, outside documents, old documents and reports

Scenarios 18 to 21 can be done on their own. They do not need the earlier
scenarios, except where a document is mentioned.

## Scenario 18 — Records and retention

**Who signs in:** KMT.

**Why we check this:** The guidelines keep records for a set number of years and
stop disposal while a record is on hold.

**Steps**
1. Open **Records & retention**.
2. Under **Retention schedule draft**, fill **Record type**, **Trigger event**
   and **Retention duration** (for example 3 years).
3. Press **Save inactive schedule**.
4. Under **Register operational record**, fill **Title**, **Reference number**
   and choose the schedule you just saved.
5. Press **Save record metadata** (this saves the record's basic details).
6. Find the record in **Operational records**, type a reason in the **Hold
   reason** box, and press **Place hold**.
7. Type a reason in the **Disposition request reason** box and press **Request
   disposition review**.

**What you should see:** The schedule and the record are saved and listed. The
record shows the hold and its reason. The disposition request is refused with a
plain message saying that a record hold blocks disposal; it is not silently
accepted.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 19 — An outside standard or regulation

**Who signs in:** KMT.

**Why we check this:** The guidelines say documents from outside the hospital are
recorded and linked to the documents that use them, without changing the
hospital's own document.

**Steps**
1. Open **External references**.
2. Under **Register an external reference**, fill **Title**, **Issuing body** and
   **Reference number**.
3. Press **Save reference**.
4. Find the reference in the list.
5. Choose a document in **Link document** and press **Link document**.

**What you should see:** The reference is saved and listed with its review date.
The link is recorded, and the linked document's title and stamp do not change.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 20 — Moving old documents into the system

**Who signs in:** KMT.

**Why we check this:** The guidelines say existing documents are brought in
carefully: their source is checked before they are accepted, and an imported
document is not automatically approved.

**Steps**
1. Open **Document migration**.
2. Under **Start a migration batch**, type a **Batch name** and **Source
   description**.
3. Press **Create batch**.
4. Choose `01-correct-procedure.pdf` in **Source files** and press **Add source
   files**.
5. In **Migration verification queue**, set **Verification status** to
   **verified** and press **Record verification**.
6. Open **Register as an unreleased draft**, fill **Document title**, **Source
   revision label**, and choose a **Document type**, **Owning unit** and
   **Document owner**.
7. Press **Register unreleased draft**.

**What you should see:** The batch appears in a verification queue. Recording
verification is separate from approving a document. The registered document is
created as an unreleased draft, not as a released document.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 21 — Reports

**Who signs in:** KMT.

**Why we check this:** The guidelines expect the document control register and
the annual audit to be readable, so the system must show real counts and a
filtered list of actions.

**Steps**
1. Open **Reports & audit**.
2. Read **Document control summary**.
3. Under **Audit history**, choose an **Event type** and a **From date** and
   **To date**.
4. Press **Apply filters**.
5. Press **Clear**.

**What you should see:** The summary shows labelled counts, not invented numbers.
**Apply filters** shortens the list, and **Clear** brings the full list back.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 7 — The history of actions

## Scenario 22 — Who did what, and when

**Who signs in:** Any role that can see the document.

**Why we check this:** The guidelines require evidence of who requested, coded,
approved, released and received a document, and that old entries cannot be
changed.

**Steps**
1. Open **Document registry**.
2. Press **Details** on the document you worked on.
3. Scroll to **Audit history**.
4. Read the newest entries.
5. Sign in as another role and read the same history.

**What you should see:** Each entry shows the action, the document title and
code, the old and new stamp where relevant, the reason if one was given, the date
and time, and who did it. The same entries appear for every role allowed to see
the document. There is no button to edit or delete an entry.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 8 — Setting up the hospital

## Scenario 23 — The administrator sets up the hospital and its users

**Who signs in:** System administrator.

**Why we check this:** The guidelines need the hospital name, units, document
types and named people before any document can be controlled.

**Steps**
1. Open **Institution setup**.
2. Fill **Institution name**, **Short name**, **Facility type** and **Timezone**
   (for example `Asia/Manila`), then press **Save institution**.
3. Under **Add organizational unit**, type a unit name and press **Add unit**.
4. Open **Document types & categories** and add one type with **Add type**.
5. Add one category with **Add category**.
6. Open **Users & access**.
7. Under **Create user account**, fill **Full name**, **Email**, **Temporary
   password** and **Confirm temporary password**, then press **Create account**.
8. Find the new account in **User accounts and work assignments**, choose a role
   and press **Assign role**.

**What you should see:** **Changes saved.** appears after a save. The new unit
appears under **Organizational structure**, and the new type is offered when a
document is registered. The new account can sign in and is asked to choose a new
password the first time.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 9 — Ease of use

These four scenarios can be done at any time after you sign in. If you do not
have the equipment (for example, a screen reader), write **Could not test**.

## Scenario 24 — Using it with the keyboard only

**Who signs in:** Your own account.

**Why we check this:** Hospital staff may not be able to use a mouse, and the
system must still be usable.

**Steps**
1. Put the mouse aside.
2. Press **Tab** repeatedly from the top of the page.
3. Press **Enter** on a menu item.
4. Press **Tab** until the **Sign out** button is highlighted.
5. Press **Space** on a button.
6. Press **Escape** after opening the phone menu (see Scenario 25).

**What you should see:** A clear outline shows where you are. Every button and
field can be reached, the menu opens with the keyboard, and **Escape** closes it.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 25 — Using it on a phone

**Who signs in:** Your own account.

**Why we check this:** Staff may need to check a document on a phone at the point
of use.

**Steps**
1. Open the system on a phone, or make the browser window about as wide as a
   phone (about 390 pixels).
2. Open the menu.
3. Open **Document registry**.
4. Scroll the table sideways if it does not fit.
5. Open one document's **Details**.

**What you should see:** The left menu becomes a drawer that opens and closes.
Text stays readable, and the page itself does not slide sideways; only the wide
table may scroll inside its own box. **Details** opens without cutting off text.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 26 — Using it with the screen zoomed in

**Who signs in:** Your own account.

**Why we check this:** Staff with poor eyesight must be able to enlarge the text
without losing buttons or messages.

**Steps**
1. Press **Ctrl** and **+** two or three times, or use the browser zoom menu, to
   reach 200 per cent.
2. Read the sign-in screen.
3. Sign in and open **Document registry**.
4. Open one document's **Details**.
5. Scroll to **Submission check results**, if present.

**What you should see:** Text grows and stays inside its box. Nothing overlaps,
and no button or message is cut off at the edge.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 27 — Using it with a screen reader

**Who signs in:** Your own account.

**Why we check this:** Staff who cannot see the screen must hear the field names,
messages and buttons in a sensible order.

**Steps**
1. Start NVDA (a free screen reader) or the screen reader provided by your
   installer.
2. Sign in using only what you hear.
3. Open **Document registry**.
4. Open one document's **Details**.
5. Move through **Submission check results**, if present.

**What you should see:** The screen reader reads each field name, error message
and button in a sensible order. It does not read empty labels or repeat the same
text endlessly.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# Part 10 — What if I try something I should not do?

## Scenario 28 — Trying to approve my own document

**Who signs in:** Process Owner who submitted the document.

**Why we check this:** The guidelines require an independent reviewer; the person
who wrote or submitted a document must not approve it themselves.

**Steps**
1. Open **My tasks** or **Document registry**.
2. Find the document you submitted.
3. Press **Details**.
4. Look for decision buttons in **Your decision**.
5. Also look at the bottom of the version card for extra action buttons.

**What you should see:** There is no decision button for you. Buttons such as
**Forward to KMT**, **Accepted** and **Approved** appear only for the Division
Head, KMT and the MCC at their own steps. You may only correct the file and
**submit** it again.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

## Scenario 29 — Trying to open a document my job does not allow

**Who signs in:** Staff.

**Why we check this:** The guidelines limit who may see and use controlled
documents; a person without the right job must not be able to search the
registry.

**Steps**
1. Sign in as Staff.
2. Look at the left menu.
3. Look for **Document registry**.
4. Open **Distribution** and look at what you received.

**What you should see:** **Document registry** is not in the menu, so Staff cannot
search for documents. If a document was distributed to this account in Scenario
16, **Distribution** appears and **Distributed to me** lists only that document;
otherwise the menu item may not appear at all.

[ ] Works   [ ] Does not work   [ ] Could not test

What did you see instead? ______________________________________________

Is the wording clear? [ ] Yes [ ] No

---

# How to report a problem

Write one report per problem. Do not write passwords in a report.

> **Problem report**
> 1. My role and the email I signed in with:
> 2. The screen (the menu name, and the document title or code if shown):
> 3. What I did, step by step:
> 4. What I expected to see:
> 5. What actually happened (copy the exact words on the screen):
> 6. A screenshot of the whole browser window, including the message:

Give the report to the person named by the project owner. If the same problem
appears on two screens, send two reports.

# Results summary

Fill this in after the last scenario.

| Measure | Count |
|---|---|
| Total scenarios | 29 |
| Works | |
| Does not work | |
| Could not test | |

Problems found, with the scenario number and a one-line description:

| Scenario | Works / Does not work / Could not test | Short description | Report sent? |
|---|---|---|---|
| | | | [ ] Yes |
| | | | [ ] Yes |
| | | | [ ] Yes |
| | | | [ ] Yes |

# Sign-off

| Field | Entry |
|---|---|
| Tester name | |
| Role or roles tested | |
| Date | |
| Browser and version | |
| Screen size or phone used | |
| Overall recommendation | [ ] Accept   [ ] Accept with fixes   [ ] Not ready |

Signature: ______________________________________

---

# Words you will see

| Word on screen | What it means |
|---|---|
| **Acknowledge receipt** | The button a person presses to confirm they received a distributed document. |
| **Add to register** | The button that saves a new document request. |
| **Assign official code** | The KMT action that gives a document its one official code. |
| **Audit history** | The list of actions taken on a document: who did what, and when. |
| **Details** | The button that opens a document's versions and actions. It then reads **Hide details**. |
| **Distribution** | The menu where a person sees documents sent to them. |
| **Document Control Code** | The official code, for example ONP-TRN-OPS-PROC-001. |
| **Document registry** | The list of all documents a person is allowed to see. |
| **DOCX** | A Microsoft Word document file. |
| **Draft** | A document that is not yet submitted or approved. |
| **Effective date** | The date a released document starts to be used. |
| **Exempt this recipient** | The KMT action that excuses one person from confirming receipt, with a reason. |
| **KMT** | Knowledge Management Team, the document control team. |
| **MCC** | Medical Center Chief, the final approver. |
| **My tasks** | The list of documents waiting for something from you. |
| **Save record metadata** | Save a record's basic details, such as its title and reference number. |
| **PDF** | A fixed-layout document file that looks the same on every computer. |
| **Process Owner** | The head of the unit that owns and writes a document. |
| **Released** | A document that is approved, dated and allowed to be used. |
| **Accepted** | The KMT: Format Review decision that passes the document to MCC: Approval. |
| **Approval workflow** | The menu that lists documents waiting for your decision in the fixed five-step chain. |
| **Approved** | The MCC: Approval decision that accepts the document; release is still a separate step. |
| **Corrections needed** | The KMT: Format Review decision that sends the document back to its owner, with a reason. |
| **Forward to KMT** | The Division: Review decision that passes the document to KMT: Format Review. |
| **Rejected** | The MCC: Approval decision that rejects the document and sends it back to its owner, with a reason. |
| **Return to Owner** | The Division: Review decision that sends the document back to its owner, with a reason. |
| **Returned** | The MCC: Approval decision that sends the document back to its owner, with a reason. |
| **Revision** | A version number, such as 1.0 or 1.1. |
| **Submission check results** | The system's automatic check of an uploaded file. It is not an approval. |
| **Superseded** | An old version that has been replaced by a newer released version. |
| **Title size** | The font size of the document title; the rule is 14 point. |
| **Warning** | A check result that needs KMT to look and decide, not an automatic refusal. |
