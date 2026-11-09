# StudyCircle test checklist

Owner: Member 7 (UI/UX and Hosting). Tick every row on the **live site**, on a laptop and on a phone-size window.
Log every failure in the bug table at the bottom and tell the module owner.

## Login and users (Team Leader)
- [ ] Register with a new student ID (errors shown for empty / wrong fields)
- [ ] Login with wrong password shows an error; correct password opens the dashboard
- [ ] Student cannot open any `/admin/` page (gets "Access denied")
- [ ] Admin: search, edit, change role and delete a user
- [ ] Profile: change name and password, then log in with the new password
- [ ] Logout, then use the Back button: protected pages ask for login again

## Subjects and upload (Member 2)
- [ ] Admin adds, edits, deletes a subject; cannot delete a subject that has materials
- [ ] Student uploads a PDF (works), a .exe or .php file (rejected), a file over 10 MB (rejected)
- [ ] New upload shows "pending"; student can edit and delete own upload

## Browse, download, approve (Member 3)
- [ ] Pending upload is NOT visible to other students
- [ ] Admin approves it: now visible in Study Materials
- [ ] Admin rejects one with a reason: the student sees the reason
- [ ] Search, subject filter, sort and paging work
- [ ] Download works and the download count goes up

## Forum (Member 4)
- [ ] Ask a question, answer it from another account
- [ ] Question owner accepts an answer
- [ ] Edit / delete own question and answers; cannot edit someone else's
- [ ] Admin hides a question: students no longer see it; admin shows it again

## Ratings and comments (Member 5)
- [ ] Give 4 stars, change to 5: average updates, only one rating per student
- [ ] Add, edit and delete own comment; cannot delete another student's comment
- [ ] Admin deletes any comment; Ratings tab shows the distribution

## Dashboards and reports (Member 6)
- [ ] Admin dashboard numbers match the database
- [ ] Reports show data in every tab; CSV downloads open in Excel; Print preview looks clean
- [ ] Student dashboard shows own numbers

## Groups and sessions (Team Leader)
- [ ] Create, join, leave and delete a group
- [ ] Schedule, edit and cancel a session

## UI and hosting (Member 7)
- [ ] No page shows a PHP warning or blank screen
- [ ] Every sidebar link opens a real page (no 404)
- [ ] Layout is usable at phone width (menu button opens the sidebar)
- [ ] Admin > Settings shows no red rows
- [ ] Live site works over the internet from another device

## Bug log
| # | Page | What happened | Owner | Fixed? |
|---|---|---|---|---|
| 1 | | | | |
