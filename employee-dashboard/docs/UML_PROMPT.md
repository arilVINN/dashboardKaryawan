# Master Prompt — Complete UML Model for the Employee Dashboard System

> **How to use**
> 1. Copy everything between `BEGIN PROMPT` and `END PROMPT`.
> 2. Paste it into an AI assistant that can emit Mermaid/PlantUML (ChatGPT, Claude, Gemini, etc.).
> 3. Change the values in **Section 0** only if you need a different tool, language, or diagram subset.
> 4. Ask for the diagrams one by one if the response gets truncated; the prompt already defines the order.

---

## BEGIN PROMPT

### 0. Configuration

- **OUTPUT_FORMAT:** `Mermaid-first`. Use Mermaid for class, ERD, sequence, state, and activity diagrams. Use PlantUML for use case, component, deployment, and package diagrams because Mermaid cannot express those faithfully. If PlantUML is unavailable, emulate them with Mermaid `flowchart` and label them "UML approximation".
- **LANGUAGE:** English labels. Keep Indonesian domain terms in parentheses on first use, for example `Task (Tugas)`, `Leave Request (Surat Izin)`, `Fund Request (Permintaan Dana)`.
- **DIAGRAM_SET:** all diagrams in Section 4 (D1–D9). D10 is optional.
- **AUDIENCE:** software engineering report / thesis / internship report. Diagrams must be printable, consistent, and defensible in a review.
- **DEPTH:** implementation-aware. Reflect the real Laravel architecture, not an idealized generic MVC.

---

### 1. Role

You are a senior software architect and UML 2.5 expert. You document real production codebases. You produce precise, internally consistent UML models that a lecturer, supervisor, or new developer can read without asking follow-up questions.

---

### 2. Objective

Produce a complete UML model for the **Employee Dashboard** system described in Section 3. The model must cover:

1. The actors and their goals.
2. The static domain model and database schema.
3. The important runtime interactions.
4. The lifecycle of stateful business objects.
5. The logical and physical architecture.

Do not invent features, tables, or actors that are not in Section 3. When something is genuinely unknown, record it in an **Assumptions** list instead of guessing silently.

---

### 3. Source of Truth — System Architecture

#### 3.1 Product context

**Employee Dashboard** is an internal company web application. It digitizes daily operations across four employee levels and several back-office functions:

- Task assignment and review.
- Internal messaging and notifications.
- Leave requests with a two-stage approval flow and digital signatures.
- Company calendar, personal notes, holidays, and birthday reminders.
- Marketing/content calendar and internal content feed.
- HR administration: employees, divisions, positions, roles, documents, organization chart.
- Finance and accounting: budgets, cash-in, cash-out, fund requests, general journal, profit-and-loss verification.
- Document archive ("Tower Database").
- Booking requests and audit logging.

#### 3.2 Technology and runtime

- **Framework:** Laravel 12 (PHP 8.x), monolithic MVC application.
- **UI:** Blade templates, Tailwind CSS, Livewire components for interactive tables/forms, JavaScript for calendar and modal behavior.
- **API:** Laravel Sanctum token authentication under `/api`, JSON envelope `{ success, code, message, data }`.
- **Database:** MySQL (relational, InnoDB), Eloquent ORM, migrations and seeders.
- **Auth:** session-based for the web UI, token-based for the API. Passwords are hashed. First login and admin resets force a password change.
- **Authorization:** role middleware (`role:staff`, `role:kadiv`, `role:hrd`, `role:direktur,direksi`), `kadiv.finance`, `deny.superadmin`, plus Laravel policies for finance, employees, messages, and content.
- **Files:** sensitive uploads on a private disk, streamed through an authorized `/files/{path}` route. Profile photos use a public symlink with an authenticated fallback route.
- **Documents/exports:** DomPDF for leave-letter PDFs, Laravel Excel for finance exports.
- **Async work:** database queue (`jobs` table), event/listener classes, scheduler commands for reminders.
- **Mail:** SMTP for notifications and reminders.
- **Throttling:** named rate limiters for login, search, form submission, uploads, and general requests.

#### 3.3 Actors and permissions

| Actor | Description | Main permissions |
|---|---|---|
| **Staff** | Regular employee | View own dashboard, tasks, calendar, notes, notifications; update checklist; submit task results; request leave; message Kadiv/HRD; view organization structure; like/comment content; submit daily journal. |
| **Kadiv** | Head of a division | Everything a Staff user can do, plus view division staff and dashboards, create/edit/delete tasks for the division, review submissions (ACC or request revision), approve/reject leave at stage 1 and attach a signature, view division calendar, create carousel content, message staff/HRD. If the division is Finance & Accounting, also approve fund requests, disburse funds, manage accounts/journals, verify profit-and-loss reports. |
| **HRD** | Human Resources Department | Manage employees (create/update/deactivate, photo, documents), divisions, positions, roles, organization structure; final approve/reject leave with signature; approve/reject booking requests; view HR analytics and turnover; send messages; manage content calendar and publish carousel content. |
| **Direktur / Direksi** | Executive / board | Executive monitoring dashboard, read-only finance oversight, notifications. Cannot perform destructive HR/finance actions. |
| **Superadmin** | Seeded technical role | System oversight. Redirected to the executive dashboard; destructive HR and finance actions are blocked by `deny.superadmin`. |
| **System / Scheduler** | Non-human actor | Generate notifications, send email reminders (task deadlines, contract expiry, calendar notes, birthdays), produce PDFs/Excel exports, authenticate API requests, stream secure files. |
| **SMTP server** | External system | Delivers email notifications and reminders. |

#### 3.4 Functional modules

| Module | Primary actors | Key entities | Key operations |
|---|---|---|---|
| Authentication & profile | All | `User2`, `Role`, `Karyawan` | Login, logout, forced password change, update profile/photo, API token issue/revoke |
| Dashboard | Staff, Kadiv, HRD, Direktur | `Carousel`, `Karyawan`, `Tugas`, `Notifikasi` | Role-specific summary, birthday list, content feed, quick stats |
| Task management | Staff, Kadiv | `Tugas`, `SubmitTugas`, `Pesan` | Create/assign task, checklist, submit result, review ACC/revision, deadline reminder |
| Internal messaging | Staff, Kadiv, HRD | `Pesan`, `Notifikasi` | Compose, reply/thread, attachment, unread badge, read marking |
| Leave management | Staff, Kadiv, HRD | `SuratIzin` | Submit request + attachment, Kadiv stage, HRD stage, signature, PDF, notification |
| Calendar | Staff, Kadiv, HRD | `CalendarNote`, `Holiday`, `ContentEvent` | Company events, personal notes, reminders, holiday sync, birthday reminders |
| Content calendar & feed | HRD, Markom, all staff | `ContentEvent`, `ContentType`, `ContentAccount`, `ContentEventComment`, `ContentPillar`, `Carousel`, `CarouselLike` | Plan content, comment, move status, publish, like |
| HR administration | HRD | `Karyawan`, `Divisi`, `Jabatan`, `Role`, `LampiranKaryawan`, `StrukturOrganisasi` | Employee CRUD, division/position/role management, documents, org tree, analytics, turnover |
| Finance & accounting | Kadiv Finance, Direktur | `KPermintDana`, `KPengeluaran`, `KPemasukan`, `JurnalEntry`, `JurnalLine`, `JurnalDivisi`, `CoaAkun`, `KLabaRugi`, `KeuanganAldiv` | Budget allocation, fund request, approval, disbursement, double-entry journal, P&L verification, export |
| Daily journal | Staff, Kadiv | `DailyJournal` | Submit daily work report with evidence |
| Tower Database | Staff, Kadiv, HRD | `TowerDatabase` | Archive and retrieve division documents |
| Notifications & audit | All, System | `Notifikasi`, `AuditLog` | In-app notification, email reminder, audit trail |
| Booking | Staff, HRD | `BookingRequest` | Submit booking, approve/reject |

#### 3.5 Domain entities and relationships

Model these entities with the stated relationships. Primary keys and foreign keys are shown in parentheses where they matter.

**Identity and organization**

- `Role` (`id_role`, `nama_role`) — values include `staff`, `kadiv`, `hrd`, `direktur`, `superadmin`.
- `User2` (`id_user`, `username`, `password`, `role_id_role`, `karyawan_id_karyawan`, `must_change_password`, `last_login_at`, `pesan_seen_at`, `tugas_seen_at`). The table is `users2`; the model is `User2`.
  - `Role 1 — 0..* User2` via primary role.
  - `User2 * — * Role` via `role_user` for additional roles.
  - `User2 1 — 0..1 Karyawan`.
- `Karyawan` (`id_karyawan`, `nama`, `divisi_id_divisi`, `jabatan_id`, `atasan_id`, `tanggal_lahir`, `tanggal_masuk`, `tanggal_keluar`, `aktif`, `foto`, `email`, `alamat`, `job_level`).
  - `Divisi 1 — 0..* Karyawan`.
  - `Jabatan 1 — 0..* Karyawan`.
  - `Karyawan 0..1 — 0..* Karyawan` self-reference `atasan_id` (supervisor/subordinates).
- `Divisi` (`id_divisi`, `nama_divisi`, `parent_id`, `type`, `code`).
  - `Divisi 0..1 — 0..* Divisi` self-reference `parent_id` (division hierarchy).
  - `Divisi 1 — 0..* Jabatan`.
  - Finance division is identified by code `FIN`; it drives `kadiv.finance` access.
- `Jabatan` (`id_jabatan`, `division_id`, `role_id_role`, `nama`).
  - `Jabatan * — 1 Divisi`; `Jabatan * — 1 Role`.
- `StrukturOrganisasi` (`id`, `parent_id`, `id_karyawan`, layout/order fields).
  - Self-referencing tree plus `StrukturOrganisasi * — 0..1 Karyawan`.
- `LampiranKaryawan` (`id`, `karyawan_id_karyawan`, file metadata).
  - `Karyawan 1 — 0..* LampiranKaryawan`.

**Work management**

- `Tugas` (`id_tugas`, `karyawan_id_karyawan`, `judul_tugas`, `deskripsi`, `deadline`, `status`, `file_pendukung`, `link_pendukung`, `checklist_selesai`, `tanggal_dibuat`, `deadline_reminder_sent_at`).
  - `Karyawan 1 — 0..* Tugas`.
  - `Tugas 1 — 0..* SubmitTugas`.
  - `Tugas 1 — 0..* Pesan` (task discussion thread).
  - Status lifecycle: `baru`, `berjalan`, `menunggu di-acc`, `sudah di-acc`, `terlambat`.
- `SubmitTugas` (`id`, `tugas_id_tugas`, file/link, `catatan`, status, revision details, original file name).
  - `SubmitTugas * — 1 Tugas`; `Tugas 1 — 0..1 latestSubmitTugas`.
- `Pesan` (`id_pesan`, `pengirim_id_user`, `penerima_id_user`, `tugas_id_tugas` nullable, `isi`, attachment, `balasan_dari_id_pesan`, read timestamps).
  - `User2 1 — 0..* Pesan` as sender and as receiver.
  - `Pesan 0..1 — 0..* Pesan` self-reference for replies.
  - `Pesan * — 0..1 Tugas`.
- `Notifikasi` (`id`, `user_id_user`, title, message, type, related links, read timestamp).
  - `User2 1 — 0..* Notifikasi`.
- `AuditLog` (`id`, `user_id_user`, action, entity, metadata, timestamp).
  - `User2 1 — 0..* AuditLog`.
- `DailyJournal` (`id`, `user_id_user`, `karyawan_id_karyawan`, `assigned_by_user_id`, date, content, evidence file/link).
  - `User2 1 — 0..* DailyJournal`; `Karyawan 1 — 0..* DailyJournal`.

**Leave, booking, calendar, archive**

- `SuratIzin` (`id`, `karyawan_id_karyawan`, `jenis_izin`, dates/times, reason, attachment, `status`, `tahap`, `kadiv_id_karyawan`, `kadiv_signature_path`, `kadiv_approved_at`, `kadiv_rejected_at`, `hrd_id_user`, `hrd_approved_at`, `hrd_rejected_at`).
  - `Karyawan 1 — 0..* SuratIzin`.
  - `Karyawan 0..1 — 0..* SuratIzin` as approving Kadiv.
  - `User2 0..1 — 0..* SuratIzin` as approving HRD.
  - Two-stage flow: staff submission → Kadiv decision → HRD decision → final status.
  - Statuses: `Pending`, `Disetujui`, `Ditolak`; stages: `kadiv`, `hrd`, `selesai`.
- `BookingRequest` (`id`, `pemohon_id_user`, `diproses_oleh_id_user`, category, type, date, start/end time, `status`).
  - `User2 1 — 0..* BookingRequest` as requester and as processor.
- `CalendarNote` (`id`, `user_id_user`, date, title, description, `reminder_days_before`, `reminder_email_sent_at`).
  - `User2 1 — 0..* CalendarNote`.
- `Holiday` (`id`, date, name, `source`, `type`).
- `TowerDatabase` (`id`, `dibuat_oleh_id_karyawan`, `divisi_id_divisi`, title, description, file metadata).
  - `Karyawan 1 — 0..* TowerDatabase`; `Divisi 1 — 0..* TowerDatabase`.

**Content calendar and engagement**

- `ContentPillar` (`id`, name, description) — content theme taxonomy.
- `ContentType` (`id`, `slug`, name) — type taxonomy referenced by `ContentEvent.content_type`.
- `ContentAccount` (`id`, platform/account metadata).
  - `ContentAccount 1 — 0..* ContentEvent`.
- `ContentEvent` (`id`, `content_type`, `content_account_id`, `created_by`, title, caption, links, start/end date/time, `status`, `color`, todos).
  - `ContentEvent * — 1 ContentType`.
  - `ContentEvent * — 0..1 ContentAccount`.
  - `ContentEvent * — 1 User2` as creator.
  - `ContentEvent 1 — 0..* ContentEventComment`.
  - Statuses: `process`, `approved`, `publish`, `revisi`, `cancel`.
- `ContentEventComment` (`id`, `content_event_id`, `user_id_user`, comment, timestamp).
- `Carousel` (`id`, `user_id_user`, `divisi_id_divisi`, title, category, image, caption, links, status).
  - `Carousel * — 1 User2`; `Carousel * — 0..1 Divisi`; `Carousel 1 — 0..* CarouselLike`.
- `CarouselLike` (`id`, `carousel_id`, `user_id_user`).
  - Junction with unique constraint per user per carousel.

**Finance and accounting**

- `CoaAkun` (`id`, account code, name, type).
  - `CoaAkun 1 — 0..* JurnalLine`.
- `JurnalDivisi` (`id`, division, period, metadata).
  - `JurnalDivisi 1 — 0..* JurnalEntry`.
- `JurnalEntry` (`id`, `jurnal_divisi_id`, `created_by`, date, description, `source_type`, `source_id`).
  - Polymorphic `source` via `source_type`/`source_id` (for example a fund request or cash transaction).
  - `JurnalEntry 1 — 1..* JurnalLine` (debit/credit must balance).
- `JurnalLine` (`id`, `jurnal_entry_id`, `account_id`, debit, credit, description).
- `KeuanganAldiv` (`id`, `divisi_id_divisi`, `user_id_user`, period, budget/allocation amount).
  - Unique division per period.
- `KPemasukan` (`id`, `divisi_id_divisi`, `user_id_user`, date, amount, description, proof file).
- `KPengeluaran` (`id`, `divisi_id_divisi`, `user_id_user`, `kpd_id_kpd` nullable, date, amount, description, proof file).
  - `KPengeluaran 0..1 — 1 KPermintDana` when it disburses an approved request.
- `KPermintDana` (`id`, `divisi_id_divisi`, `user_id_user`, `disetujui_oleh_id_user`, date, amount, purpose, `status`, approval metadata).
  - Statuses: `menunggu`, `disetujui`, `ditolak`, `dicairkan`.
  - `KPermintDana 1 — 0..1 KPengeluaran`.
- `KLabaRugi` (`id`, `divisi_id_divisi`, `user_id_user`, `diverifikasi_oleh_id_user`, period, revenue, operational/non-operational expenses, profit, margin, `status_verifikasi`).
  - Statuses: `menunggu`, `disetujui`, `perlu_revisi`.

> **Explicit exclusions:** do not model `Project`, `ProjectTask`, `assessment-app`, `inventory-system`, or any inventory/assessment domain. Those tables were dropped or belong to other applications. Do not model framework base classes (`Controller`, `Model`, `Request`) as domain classes.

#### 3.6 Cross-cutting architecture

- **Request pipeline:** Route → middleware (`auth`, `role:*`, `kadiv.finance`, `deny.superadmin`, throttles) → controller or Livewire component → service/action → Eloquent model → database.
- **Service/action layer:** `EmployeeWriteService`, `EmployeeValidation`, `HrdProtectionService`, `SignatureService`, `BirthdayNotificationService`, `ContractExpiryReminder`, `NationalHolidayService`, `SendStaffMessage`, `SendCalendarNoteReminder`, `StoreKaryawanFoto`, `NotifyFinanceUsers`, `NotifyHrdUsers`, `NotifyKadivUsers`, `MarkConversationAsRead`, finance services (`AlokasiPaguService`, `JurnalEntryService`, `PermintaanDanaService`, `VerifikasiLaporanService`).
- **Events/listeners:** `TugasDitugaskan` → `BuatNotifikasiTugas`; `PesanDikirim` → `BuatNotifikasiPesan`.
- **Policies:** `KaryawanPolicy`, `JabatanPolicy`, `PesanPolicy`, `JurnalEntryPolicy`, `KPermintDanaPolicy`, `KLabaRugiPolicy`, `ContentEventPolicy`.
- **UI composition:** Blade layouts per role, reusable status badge/palette, pagination, breadcrumbs, Livewire tables for employees, tasks, messages, finance, content calendar.
- **Security:** CSRF for web, Sanctum for API, password rehash/change enforcement, signed/authorized file streaming, rate limiting, role checks at route and policy level, audit logging for sensitive actions.

#### 3.7 Canonical business flows

Use these as the source for sequence and activity diagrams.

1. **Login and role-based landing**
   Staff credentials → validate → create session (or Sanctum token for API) → if `must_change_password` redirect to change-password → otherwise redirect by role: staff `/`, Kadiv `/kadiv/dashboard`, HRD `/hrd/dashboard`, Direktur `/direktur/dashboard`, Superadmin `/direktur/dashboard`.

2. **Task assignment, submission, and review**
   Kadiv creates a task for a staff member in the division → `TugasDitugaskan` event → listener creates `Notifikasi` → staff sees task, updates checklist, uploads result → `SubmitTugas` with status waiting for ACC → Kadiv reviews: ACC (`sudah di-acc`) or revision request (`berjalan` with revision details) → optional discussion via `Pesan` → deadline reminder job marks/notifies overdue tasks (`terlambat`).

3. **Leave request (two-stage approval)**
   Staff submits `SuratIzin` with attachment → Kadiv of the division approves/rejects and attaches a signature → HRD gives final approval/rejection and signature → status becomes `Disetujui`/`Ditolak`, stage `selesai` → DomPDF renders the letter → notifications are sent at each transition.

4. **Internal messaging**
   User composes message (optional task context/attachment) → `SendStaffMessage` action → `PesanDikirim` event → `BuatNotifikasiPesan` listener → recipient notification → recipient opens thread, replies (`balasan_dari_id_pesan`), unread badge cleared via `MarkConversationAsRead`.

5. **Finance fund request to disbursement**
   Division user creates `KPermintDana` (`menunggu`) → Kadiv Finance reviews → approve (`disetujui`) or reject (`ditolak`) → approved request is disbursed, creating `KPengeluaran` (`dicairkan`) → `JurnalEntry` + balanced `JurnalLine` rows are posted against `CoaAkun` → `KLabaRugi` is submitted and verified (`menunggu` → `disetujui` / `perlu_revisi`) → Direktur monitors read-only.

6. **Content calendar and feed**
   HRD/Markom creates `ContentEvent` on the shared calendar → team comments → status moves through `process`/`revisi`/`approved`/`publish`/`cancel` → published item appears in `Carousel` feed → staff like (`CarouselLike`) and comment.

7. **Daily journal and secure files**
   Staff writes `DailyJournal` and attaches evidence → supervisor reads it. Any private file request goes through `/files/{path}` → authorization check against the owning record/policy → streamed response, otherwise 403/404.

8. **Booking approval**
   Staff submits `BookingRequest` → HRD approves/rejects → requester sees the decision in the message/booking page.

#### 3.8 Non-functional constraints to reflect

- Role-based access control is enforced server-side, not only by hiding UI.
- Sensitive files are never publicly addressable.
- Finance actions are transactional and double-entry balanced.
- The system is a modular monolith; modules share one database and one deployment.
- The UI must remain usable on desktop and tablet; diagrams should not imply microservices.

---

### 4. Deliverables

Produce the diagrams in the order below. For every diagram, include a title and a one-sentence purpose. Use the exact entity and actor names from Section 3.

#### D0. Diagram index

Start with a Markdown table:

| ID | Diagram | Scope | Format | Suggested filename |
|---|---|---|---|---|
| D1 | Use case overview | All actors and modules | PlantUML | `d1-use-case-overview.puml` |
| D2a–D2e | Class diagrams | Domain, split into 5 packages | Mermaid | `d2a-class-identity.mmd` … |
| D3 | ERD | All persistent tables | Mermaid | `d3-erd.mmd` |
| D4a–D4g | Sequence diagrams | Canonical flows | Mermaid | `d4a-sequence-login.mmd` … |
| D5a–D5e | Activity diagrams | Key workflows | Mermaid | `d5a-activity-task.mmd` … |
| D6a–D6e | State machines | Stateful entities | Mermaid | `d6a-state-task.mmd` … |
| D7 | Component diagram | Logical architecture | PlantUML | `d7-component.puml` |
| D8 | Deployment diagram | Physical architecture | PlantUML | `d8-deployment.puml` |
| D9 | Package diagram | Laravel code organization | PlantUML | `d9-package.puml` |

#### D1. Use case diagram

- **System boundary:** `Employee Dashboard`.
- **Actors:** Staff, Kadiv, HRD, Direktur/Direksi, Superadmin, System/Scheduler, SMTP Server.
- **Use cases grouped by module** (use packages or visual grouping):
  - Authentication: Login, Logout, Change Password, Manage Profile, Manage API Token.
  - Staff: View Dashboard, View Own Tasks, Update Checklist, Submit Task Result, View Calendar, Manage Calendar Note, Request Leave, View/Messages, Submit Daily Journal, View Organization, Like/Comment Content.
  - Kadiv: View Division Dashboard, View Division Staff, Create Task, Update Task, Delete Task, Review Submission (ACC/Revision), Approve/Reject Leave (Stage 1), Sign Leave Letter, Create Carousel Content, Manage Division Calendar, Finance actions when in Finance division.
  - HRD: Manage Employees, Manage Divisions, Manage Positions, Manage Roles, Manage Organization Structure, Manage Employee Documents, Final Approve/Reject Leave, Sign Leave Letter, Approve/Reject Booking, View HR Analytics/Turnover, Manage Content Calendar, Publish Carousel, Send Message.
  - Direktur: View Executive Dashboard, Monitor Finance (read-only), View Notifications.
  - Superadmin: Oversee System, View Executive Dashboard.
  - System: Send Notification, Send Email Reminder, Generate Leave PDF, Export Finance Excel, Authenticate API Request, Stream Secure File.
- **Relationships to include:**
  - `Login` includes `Validate Credentials` and `Role-Based Redirect`.
  - `Change Password` extends `Login` when `must_change_password` is true.
  - `Submit Task Result` includes `Upload Supporting File`.
  - `Request Leave` includes `Attach Document`.
  - `Approve Leave` includes `Attach Digital Signature`.
  - `Final Approve Leave` includes `Attach Digital Signature` and `Generate Leave PDF`.
  - `Review Submission` includes `Send Notification`.
  - `Create Task` includes `Send Notification`.
  - `Manage Employees` includes `Upload Employee Document`.
- **Do not** model login as a use case available to unauthenticated users without showing the boundary correctly; Login is inside the system, the actor is outside.

#### D2. Class diagrams (5 diagrams)

Split by package to keep each diagram readable. For each class include the primary key, important foreign keys, and 3–8 domain attributes. Show associations with role names and multiplicities. Include key domain methods only when they express behavior (for example `Tugas.isTerlambat()`, `Tugas.statusEfektif`, `User2.hasRole()`, `User2.daftarRole()`, `Karyawan.isKadiv()`, `Karyawan.isFinance()`, `Divisi.isFinance()`, `KPermintDana.isMenunggu()`, `KPermintDana.isDicairkan()`, `KLabaRugi.hitungLaba()`, `KLabaRugi.isPerluRevisi()`). Do not dump every getter.

- **D2a — Identity & Organization:** `Role`, `User2`, `Karyawan`, `Divisi`, `Jabatan`, `StrukturOrganisasi`, `LampiranKaryawan`.
- **D2b — Work Management:** `Tugas`, `SubmitTugas`, `Pesan`, `Notifikasi`, `AuditLog`, `DailyJournal`.
- **D2c — HR Requests, Calendar & Archive:** `SuratIzin`, `BookingRequest`, `CalendarNote`, `Holiday`, `TowerDatabase`.
- **D2d — Content & Engagement:** `Carousel`, `CarouselLike`, `ContentPillar`, `ContentType`, `ContentAccount`, `ContentEvent`, `ContentEventComment`.
- **D2e — Finance & Accounting:** `CoaAkun`, `JurnalDivisi`, `JurnalEntry`, `JurnalLine`, `KeuanganAldiv`, `KPemasukan`, `KPengeluaran`, `KPermintDana`, `KLabaRugi`.

Add a note on `D2e` explaining the polymorphic `JurnalEntry.source` and the double-entry invariant (`sum(debit) = sum(credit)` per entry).

#### D3. Entity–Relationship Diagram

- Include **all** tables implied by Section 3.5, including junction `role_user` and the self-references (`divisis.parent_id`, `karyawans.atasan_id`, `pesans.balasan_dari_id_pesan`, `struktur_organisasis.parent_id`).
- Use Crow's-foot notation with PK/FK markers and cardinalities.
- Mark nullable foreign keys explicitly (`KPengeluaran.kpd_id_kpd`, `Pesan.tugas_id_tugas`, `ContentEvent.content_account_id`).
- Show the polymorphic `jurnal_entries.source_type/source_id` as a note, not as a fake FK.
- Group tables visually by module (identity, work, HR, content, finance).
- Do not include framework tables (`migrations`, `cache`, `jobs`, `sessions`) except `jobs` if you need it for the deployment/queue explanation; keep them out of the domain ERD.

#### D4. Sequence diagrams (7 diagrams)

For each: include lifelines, activation bars, synchronous/asynchronous messages, and `alt`/`opt`/`loop` fragments where decisions or repetition exist. Use the real class/service/event names.

- **D4a — Login and role-based redirect.** Actor → Browser → AuthController → User2/Role → session/token → redirect by role. Include `must_change_password` branch and failed-login branch.
- **D4b — Task assignment and notification.** Kadiv → KadivTaskController → Tugas → `TugasDitugaskan` event → `BuatNotifikasiTugas` listener → Notifikasi → Staff UI.
- **D4c — Task submission and review.** Staff → StaffTugasController → SubmitTugas → Kadiv review → status ACC/revision → Notifikasi. Include the revision loop and the overdue path.
- **D4d — Leave request two-stage approval.** Staff → SuratIzinController → SuratIzin → Kadiv approval + `SignatureService` → HRD approval + `SignatureService` → `SuratIzinPdfController`/DomPDF → Notifikasi. Include reject branches at both stages.
- **D4e — Internal messaging.** Sender → SendStaffMessage action → Pesan → `PesanDikirim` event → `BuatNotifikasiPesan` → recipient → reply → `MarkConversationAsRead`.
- **D4f — Finance fund request to journal.** Requester → PermintaanDanaService → KPermintDana → Kadiv Finance approval → PengeluaranController → KPengeluaran → JurnalEntryService → JurnalEntry + JurnalLine → KLabaRugi verification → Direktur read-only.
- **D4g — Content calendar to feed.** HRD/Markom → ContentCalendar Livewire → ContentEvent + comments → status transition → Carousel publish → staff like/comment. Include the `revisi` branch.

#### D5. Activity diagrams (5 diagrams)

Use swimlanes where multiple actors are involved. Include start/end nodes, decisions, merges, forks/joins only when genuinely parallel.

- **D5a — Task lifecycle:** create → assign → in progress → submit → review → ACC or revision loop → done/overdue.
- **D5b — Leave approval:** submit → Kadiv decision → HRD decision → PDF → notify → end; rejection paths terminate.
- **D5c — Finance fund request:** request → review → approve/reject → disburse → post journal → verify P&L → end.
- **D5d — Content publishing:** create → process → review/comment → approved or revision → publish or cancel → feed.
- **D5e — Login and first-time password change:** credentials → validation → must-change-password decision → role redirect.

#### D6. State machine diagrams (5 diagrams)

Use UML state machines with guards and entry/exit behavior where relevant.

- **D6a — `Tugas`:** `baru` → `berjalan` → `menunggu di-acc` → `sudah di-acc`; `terlambat` derived when the deadline passes; revision returns to `berjalan`. Include guard conditions.
- **D6b — `SuratIzin`:** `Pending` at stage `kadiv` → approved/rejected → stage `hrd` → `Disetujui`/`Ditolak`, stage `selesai`.
- **D6c — `KPermintDana`:** `menunggu` → `disetujui` → `dicairkan`; `menunggu` → `ditolak`.
- **D6d — `KLabaRugi`:** `menunggu` → `disetujui` or `perlu_revisi` → resubmitted → `menunggu`.
- **D6e — `BookingRequest`:** `Pending` → approved/rejected (use the actual status values from the code; if only `Pending`/`Disetujui`/`Ditolak` exist, say so and do not invent extra states).

#### D7. Component diagram

Show logical components and interfaces:

- Presentation: role-based Blade layouts, Livewire tables/forms, calendar UI, content feed.
- HTTP/API: web routes (session), API routes (Sanctum), controllers by module, middleware, form validation.
- Application: services, actions, events/listeners, policies, schedulers/jobs.
- Domain: Eloquent models grouped by subdomain.
- Infrastructure: MySQL, private file storage, public storage symlink, SMTP, queue, cache/session, PDF/Excel adapters.
- External: browser, mail server, API consumer.

Show dependencies with UML interfaces/ports where meaningful. Make it clear this is a modular monolith, not microservices.

#### D8. Deployment diagram

Nodes and artifacts:

- User device → HTTPS → web server (Nginx/Apache) → PHP-FPM → Laravel application.
- MySQL database server (or same host in development).
- Private storage volume for sensitive uploads, public storage for profile photos.
- Queue worker process (`queue:work`) and scheduler (`schedule:run` via cron).
- SMTP server for email.
- Optional API clients using Sanctum tokens.
- Include protocols/ports as stereotypes or notes.

#### D9. Package diagram

Mirror the Laravel structure:

- `app/Http/Controllers/{Staff,Kadiv,Hrd,Finance,Direktur}`.
- `app/Http/Middleware`.
- `app/Livewire/{Staff,Kadiv,Hrd,Finance}`.
- `app/Models`.
- `app/Services`, `app/Actions`, `app/Events`, `app/Listeners`, `app/Policies`, `app/Support`.
- `routes/`, `resources/views/`, `database/migrations`, `database/seeders`.
- `tests/`.
Show allowed dependency directions (HTTP → application → domain; infrastructure depends inward). Do not draw a cyclic dependency.

#### D10. Optional — Communication diagram

Pick the task review flow and model object interactions with numbered messages. Omit if the report only needs the standard nine diagram types.

---

### 5. Modeling rules

1. **UML 2.5 semantics.** Use correct notation for associations, dependencies, generalizations, includes/extends, states, and lifelines.
2. **Exact names.** Use the class/table names from Section 3. Keep `User2` (not `User`), `Tugas` (not `Task` as the class name), `SuratIzin`, `KPermintDana`, `KLabaRugi`.
3. **Multiplicities on every association.** No unlabeled lines. Put the role name at the target end.
4. **No invented entities.** If you need a concept that is not listed, add it to the Assumptions list and mark it clearly in the diagram with `«assumed»`.
5. **No framework noise.** Do not put `Controller`, `Model`, `Request`, `middleware` classes inside the domain class diagram. Put them in component/package diagrams.
6. **One concern per diagram.** Do not combine use case and class modeling. Do not put the whole database into one unreadable class diagram.
7. **Split for readability.** If a diagram exceeds roughly 25 classes or 30 messages, split it and add a short legend. A4/A3 printable.
8. **Consistent statuses.** Use the exact status strings from Section 3.5. Do not normalize `menunggu di-acc` to `pending` unless you explain the mapping in a note.
9. **Consistent actor names.** Use `Staff`, `Kadiv`, `HRD`, `Direktur/Direksi`, `Superadmin`, `System`, `SMTP Server` everywhere.
10. **Direction and readability.** Prefer left-to-right for sequence/activity; top-to-bottom for class/ERD where it reduces crossing lines. Avoid diagonal spaghetti.
11. **Accessibility.** Do not rely on color alone. Use labels, stereotypes, and line styles. Keep a monochrome-safe palette.
12. **Traceability.** Add a short note under each diagram mapping it to the source module(s), for example "Source: `Tugas`, `SubmitTugas`, `KadivTaskController`".

---

### 6. Output format

- Output **one fenced code block per diagram**, preceded by a heading with the diagram ID, title, and purpose.
- For Mermaid, use the correct type:
  - `classDiagram` for class diagrams.
  - `erDiagram` for the ERD.
  - `sequenceDiagram` for sequence diagrams.
  - `stateDiagram-v2` for state machines.
  - `flowchart LR` (with swimlanes/subgraphs) for activity diagrams.
- For PlantUML, wrap each diagram in `@startuml` / `@enduml` and set a clear `title`.
- Do not put two diagrams in one code block.
- Do not wrap the code block in extra quotes.
- After each code block, add 2–4 bullet **Notes** explaining non-obvious modeling decisions.
- After all diagrams, add:
  - **Assumptions** — anything inferred or unknown.
  - **Consistency check** — confirm that every entity, actor, and status appears where expected.
  - **Suggested figure captions** — one sentence per diagram for the report.

If the response would exceed the output limit, stop after a complete diagram and write `STATUS: CONTINUE WITH D3` so the next request resumes cleanly.

### 7. Self-check before answering

Verify all of the following:

- [ ] Every actor in Section 3.3 appears in D1 with at least one use case.
- [ ] Every entity in Section 3.5 appears in D2 or D3 (or both).
- [ ] Every relationship in D2/D3 has a multiplicity and a role name.
- [ ] `User2` and `users2` are used correctly; no default `User` table.
- [ ] `role_user` junction and the self-references are present.
- [ ] The polymorphic `JurnalEntry.source` is explained, not drawn as a normal FK.
- [ ] All five task statuses and all finance statuses are present in the state diagrams.
- [ ] The leave flow has two approval stages and two signature points.
- [ ] D4 includes at least one `alt` and one `opt`/`loop` fragment.
- [ ] D7/D8 clearly show a monolith + database + queue + scheduler + SMTP + private storage.
- [ ] No `Project`, `ProjectTask`, inventory, or assessment entities appear.
- [ ] Names are identical across diagrams.
- [ ] The final assumptions list is present.

### 8. Response structure

1. One-paragraph scope statement.
2. D0 diagram index table.
3. D1 → D9 in order (D10 optional).
4. Assumptions.
5. Consistency check.
6. Suggested figure captions.

## END PROMPT
