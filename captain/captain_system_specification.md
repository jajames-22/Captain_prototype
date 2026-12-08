# Captain — System Specification & Architecture Document

## 1. System Overview

**Captain** is a collaborative web platform for academic thesis and research groups—combining GitHub-style version control, lightweight real-time collaborative writing, asset management, and context-aware AI assistance in a single workspace.

Captain is intentionally designed as a **research content, workflow, and collaboration hub**, not a full desktop word processor. Teams draft, organize, cite, version, and review their research content inside Captain, then compile and export the finalized manuscript into a `.docx` file for final layout and print adjustments in Microsoft Word or Google Docs.

* **System Name:** Captain
* **Logo Asset Path:** `public/Captain Logo.png`
* **Primary Users:** Student Researchers (Group Leaders & Members), Research Advisers, and System Administrators.

---

## 2. User Roles, Multi-Context Access & Account Center

### 2.1 Multi-Role & Multi-Group Architecture
Users are **not** locked into a single role or a single research group upon registration:
* **Onboarding Choices:** After account creation, users can **Create a Research Group** (becoming its Group Leader/Admin), **Join a Research Group** (via Invite Code or QR Code), or **Enter as an Adviser** (to monitor and evaluate assigned groups).
* **Simultaneous Roles:** A single user can belong to multiple research groups (as a Leader in one, a Member in another) while also serving as an Adviser for other groups.
* **Instant Context Switching:** A persistent workspace switcher allows users to jump between different research groups and toggle between **Researcher View** and **Adviser View** at any time.
* **Conflict-of-Interest Constraint:** A user **cannot** be assigned as an Adviser to a research group in which they are already a Group Leader or Member.

### 2.2 Role Permissions Matrix

| Capability | Group Leader (Admin) | Group Member | Adviser | System Admin |
| :--- | :---: | :---: | :---: | :---: |
| Create / Delete Research Group | Yes | No | No | Moderation Only |
| Transfer Leadership | Yes | No | No | No |
| Invite / Remove Members & Generate QR/Code | Yes | No | No | No |
| Edit Paper Sheet & Add Inventory Assets | Yes | Yes | Comment / Suggest | No |
| Save Version Snapshot & Roll Back | Yes | Request Only | View History | No |
| Assign Tasks Directly | Yes | Requires Leader Approval | Recommend / Comment | No |
| Manage Proposal Verdict & Paper Format | Yes | View / Collaborate | Review / Confirm | No |
| Confirm Final Defense Evaluation | No | No | Yes | No |
| Issue External Publication Verification Tag | No | No | No | Yes |

### 2.3 Account Center (Researcher Profile)
Every user has a centralized **Account Center** storing their academic identity and credentials:
* **Identity:** First Name, Middle Name, Last Name, Profile Photo, Bio.
* **Academic Background:** Current Status (e.g., Undergraduate, Graduate, Faculty, Independent Researcher), School(s) Enrolled / Graduated, Major / Field of Study.
* **Credentials:** Academic titles, certifications, ORCID/Google Scholar/ResearchGate links (optional), and published works linked to Captain's public feed.
* **Security & Preferences:** Password/auth management, notification preferences, and active sessions.

---

## 3. End-to-End Research Lifecycle

Captain enforces a structured workflow from initial ideation to public archiving:

### Phase 1: Group Creation & Title Proposal
1. **Group Initialization:** A Group Leader creates a new group, sets basic metadata (subject, course/department, preferred theme), and invites members via **Invite Code** or **QR Code**.
2. **AI Title Proposal Assistant:** Based on the group's subject and preferred theme, the AI generates multiple title proposals. Each proposal includes:
   * **Proposed Title**
   * **Abstract**
   * **Presentation Outline**
   * **Gist / Core Problem & Value**
3. **Customization:** Groups can maintain multiple title candidates, manually add their own, or freely customize AI-generated titles, abstracts, outlines, and gists.
4. **Proposal Schedule:** The group sets the **Title Proposal Defense Date**.

### Phase 2: Post-Proposal Outcome Gate
On or after the scheduled Title Proposal Date, the system prompts the Group Leader to record the panel's decision:
1. **Approved:** Select the approved title → advance to **Phase 3 (Research Initial Setup)**.
2. **Approved with Revisions:** Select the title → modify the title and research objectives to reflect panel feedback → advance to **Phase 3**.
3. **None Approved:** Return to **Phase 1 (Title Proposal)** to generate or draft new proposals and set a new defense date.
4. **Cancel Research Group:** Archive or permanently delete the research group.

### Phase 3: Research Initial Setup
Before opening the main workspace, the Leader configures the manuscript's structural standards:
* **Research Paper Format:** Choose from templates such as **IMRaD**, **Multi-Chapter Thesis** (e.g., Chapters 1–5), **Thematic Structure**, or **Custom Structure**.
* **Citation & Reference Style:** Choose the formatting standard (**APA**, **MLA**, **Chicago**, **IEEE**, etc.).
* Once confirmed, the group is directed to the **Research Workspace** (Dashboard, Group Details, and Research Paper Sheet).

### Phase 4: Active Research, Compilation & Defense
1. **Collaborative Drafting:** The team writes in the Paper Sheet, uploads RRLs and figures to the Inventory, runs surveys/testing, tracks tasks, and communicates in group chat channels.
2. **Word (`.docx`) Compilation:** Once content is finalized, Captain compiles all chapters, formatted tables, captioned figures, and styled references into a downloadable **Microsoft Word (`.docx`)** file. Users perform final pagination, margin, and print-layout polish externally in MS Word or Google Docs.
3. **Defense & Adviser Confirmation:** After the group successfully defends the thesis, the assigned **Adviser** confirms and submits the final evaluation inside Captain.
4. **Public Feed & Verification:** Upon adviser confirmation, the finalized research (metadata, abstract, and approved public content) is published to Captain's **Public Research Feed**. If a **System Admin** verifies that the paper is indexed externally (e.g., Google Scholar, ResearchGate, institutional repository, or DOI), the entry receives an official **System Admin Verified Tag**.

---

## 4. Core Workspace Modules

### 4.1 Research Paper "Sheet" (Lightweight Collaborative Editor)
* **Design Philosophy:** Clean, distraction-free, note-style editor focused on content rather than heavy page-layout mechanics.
* **Formatting Controls:** Bold, Italic, Underline, Text Size, Alignment (Left, Center, Right, Justify), Bulleted/Numbered Lists, and Section Headings.
* **Academic Editing Tools:**
  * **Table Editor:** Create, edit, and style basic data tables with table titles/captions.
  * **Inline Referencing:** Insert citations tied directly to RRL entries in the group's Inventory, automatically formatted according to the group's selected citation style (APA, MLA, Chicago, etc.) and auto-compiled into the References section.
  * **Figure Captioning:** Embed images/figures from the Inventory with auto-numbered captions (e.g., *Figure 1.1: System Architecture*).
* **Real-Time Multi-User Sync:** Live collaborative editing with active user cursors/presence indicators (similar to Google Docs).
* **Authorship Attribution:** Every sentence/paragraph records metadata on **who authored and last edited it**, giving leaders and advisers transparent contribution tracking.

### 4.2 Left Sidebar: Dynamic Chapter & Structure Navigator
* Displays a collapsible dropdown/tree of chapters and subsections generated from the selected Research Paper Format.
* **Editable & Arrangeable:** Leaders/members can add new sections, rename headings, delete sections, and drag-and-drop chapters/subsections to reorder the manuscript structure.
* Clicking any node navigates directly to that section in the Sheet.

### 4.3 GitHub-Style Version Control
* **Save Version (Leader/Admin):** Snapshots the entire paper state (all chapters, tables, captions, and references) with a version label, timestamp, author, and commit note.
* **Version History & Rollback:** Leaders can inspect past snapshots, compare changes, and roll back the Sheet to any saved version.
* **Save Version Request (Members):** Members cannot force a checkpoint directly; instead, they click **"Request Save Version"** with an optional note, triggering a notification to the Group Leader to review and save the state.

### 4.4 United Research Inventory (Per-Group Asset & RRL Vault)
A centralized repository scoped to each research group to ensure consistency and eliminate scattered files:
* **Supported Categories:** Figures & Diagrams, Images, Media Files, and **PDF files for Review of Related Literature (RRL)**.
* **Metadata Tagging:** Each RRL PDF stores bibliographic metadata (Author, Year, Title, Publisher/Journal, DOI/URL) for instant citation insertion.
* **Direct Sheet Integration:** Figures and RRLs uploaded here can be referenced directly inside the Paper Sheet and indexed by the AI Assistant.

### 4.5 Collapsible Right-Side AI Assistant Banner ("Ask AI")
A toggleable panel docked on the right side of the workspace:
* **Sheet Editing Assistance:** Grammar polishing, academic tone refinement, paraphrasing, summarizing, and expanding outlines.
* **Cross-File Consistency Checking:** Scans the Paper Sheet against uploaded RRL PDFs and other chapters to flag factual inconsistencies, unsupported claims, missing citations, or misalignment with stated research objectives.
* **Contextual Q&A:** Answers questions grounded in the group's actual manuscript and RRL inventory.

### 4.6 Survey & Testing Module (Basic Functionality)
Lightweight built-in tools for basic data collection and organization:
* **Survey Form Builder:** Create simple shareable questionnaires (multiple choice, Likert scale, short/long text).
* **Quantitative Data Handling:** Basic response tallying, summary statistics (counts, percentages, mean), and simple table/chart views exportable into the Sheet.
* **Qualitative Data Handling:** Response viewer with basic tagging/thematic grouping for open-ended answers and interview/testing notes.
* **Testing Results Log:** Structured tables to record system/usability/experimental test runs and outcomes.

### 4.7 Task Management & Approval Tracker
* **Task Creation & Assignment:**
  * Group Leaders can assign tasks directly to any member.
  * Group Members can assign tasks to other members **or** to the Group Leader, which enter a **`Pending Approval`** state until confirmed by the Group Leader.
* **Tracking Fields:** Task Title, Description, Assignee(s), Linked Chapter/Section (optional), Status (`Pending Approval`, `To Do`, `In Progress`, `Completed`), and optional Due Date & Time.

### 4.8 Integrated Group Chat Channels
* Built-in real-time messaging scoped to each research group so teams do not need to switch to external social media apps.
* Supports multiple channels (e.g., `#general`, `#drafting`, `#revisions`, `#adviser`) with file/section mentions and notification badges.

### 4.9 Adviser Monitoring Dashboard
* Displays all research groups currently assigned to the Adviser in a unified overview.
* Shows each group's current lifecycle phase, upcoming proposal/defense dates, recent version snapshots, member contribution breakdown (via authorship tracking), and pending evaluation requests.

### 4.10 Research Group Settings
* **General:** Group name, research title, paper format, citation style, and defense dates.
* **Membership & Access:** Manage members, regenerate Invite Code / QR Code, assign or remove Adviser.
* **Governance:** **Transfer Leadership** to another member, **Archive**, or **Delete** the research paper/group (with confirmation safeguards).

---

## 5. UI/UX & Design System Guidelines

* **Brand Identity:** Logo located at `public/Captain Logo.png`.
* **Dominant Color Palette:**
  * **Primary (Dominant):** Purple (e.g., `#6D28D9` / `#7C3AED` for primary actions, active states, and brand accents).
  * **Primary Surface / Tint:** Soft lavender/purple tints (`#F5F3FF` / `#EDE9FE`) for highlights, active nav items, and AI panel accents.
  * **Neutrals:** Crisp light background (`#F9FAFB` / `#FFFFFF`), slate borders (`#E5E7EB`), dark charcoal body text (`#111827` / `#374151`).
  * **Semantic Status Colors:** Emerald (Approved/Completed), Amber (Pending Approval/Revisions), Rose (Rejected/Danger).
* **Border Radius:** Balanced, moderate rounding—**not overly round/pill-shaped and not sharp** (target `6px`–`8px` / `rounded-md` to `rounded-lg` for containers, cards, inputs, and buttons).
* **Spacing & Density:** **Compact padding** across cards, sidebars, toolbars, and panels (`p-2.5` to `p-4` instead of excessive whitespace) to maximize usable space for the 3-pane workspace.
* **Workspace Layout Anatomy (Paper Sheet View):**
  * **Top Bar:** Captain Logo, Group/Role Switcher, Paper Title, Version Controls (`Save Version` / `Request Save`), Export `.docx` button, and Account Center menu.
  * **Left Sidebar:** Collapsible Chapter/Structure Navigator + quick links to Dashboard, Inventory, Surveys, Tasks, Chat, and Settings.
  * **Center Canvas:** The note-style Research Paper Sheet with a compact top formatting toolbar.
  * **Right Sidebar (Collapsible):** "Ask AI" Assistant banner (collapsed by default or toggleable to preserve writing width).

---

## 6. Core Domain Entities (High-Level Schema Reference)

| Entity | Key Attributes / Relationships |
| :--- | :--- |
| `users` | `id`, `first_name`, `middle_name`, `last_name`, `email`, `status`, `schools[]`, `major_field`, `bio`, `credentials`, `avatar_url`, `is_system_admin` |
| `research_groups` | `id`, `title`, `subject`, `theme`, `phase` (`proposal`, `active`, `defended`, `published`, `cancelled`), `proposal_date`, `paper_format`, `citation_style`, `invite_code`, `created_by` |
| `group_memberships` | `id`, `group_id`, `user_id`, `role` (`leader`, `member`, `adviser`), `joined_at` *(Constraint: unique `(group_id, user_id)` to prevent being both researcher and adviser in the same group)* |
| `title_proposals` | `id`, `group_id`, `title`, `abstract`, `presentation_outline`, `gist`, `status` (`draft`, `approved`, `approved_with_revisions`, `rejected`), `is_ai_generated` |
| `paper_chapters` | `id`, `group_id`, `parent_id`, `title`, `order_index`, `content_json` *(stores formatted blocks + per-sentence/paragraph `author_id` & `updated_at`)* |
| `paper_versions` | `id`, `group_id`, `version_label`, `commit_message`, `snapshot_json`, `saved_by`, `created_at` |
| `version_requests` | `id`, `group_id`, `requested_by`, `note`, `status` (`pending`, `approved`, `dismissed`), `created_at` |
| `inventory_items` | `id`, `group_id`, `type` (`figure`, `image`, `media`, `rrl_pdf`), `file_url`, `title`, `caption`, `citation_metadata_json`, `uploaded_by` |
| `surveys` & `survey_responses` | `id`, `group_id`, `title`, `type` (`quantitative`, `qualitative`, `mixed`), `schema_json`, `responses_json`, `testing_notes` |
| `tasks` | `id`, `group_id`, `title`, `description`, `assigned_to`, `assigned_by`, `approval_status` (`approved`, `pending_leader`), `status` (`todo`, `in_progress`, `done`), `due_at` |
| `chat_channels` & `chat_messages` | `channel_id`, `group_id`, `name`, `sender_id`, `content`, `attachments`, `created_at` |
| `public_publications` | `id`, `group_id`, `adviser_confirmed_by`, `adviser_confirmed_at`, `is_verified`, `verified_by_admin`, `external_links[]` (`google_scholar`, `researchgate`, `doi`) |

---

## 7. Non-Functional Requirements & Edge Cases

* **Real-Time Collaboration:** Use WebSockets with CRDT (e.g., Yjs) or Operational Transformation (OT) for conflict-free simultaneous editing and live presence in the Paper Sheet and Chat Channels.
* **Authorship Integrity:** Sentence/paragraph attribution must persist across saves, chapter reorders, and version snapshots.
* **Leadership Continuity:** A Group Leader cannot leave a group without first transferring leadership to another member (unless they are the sole member deleting the group).
* **Export Fidelity:** The `.docx` compiler must cleanly map Sheet headings, paragraph alignments, inline formatting, tables, embedded figures with numbered captions, and auto-generated reference lists into standard OOXML elements.
* **AI Context Boundaries:** The AI Assistant must only access documents, chapters, and RRL PDFs belonging to the currently active research group to preserve data isolation between groups.