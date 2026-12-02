# Decisions

| Date | Decision | Reason |
| --- | --- | --- |
| 2026-11-23 | Project root of the app is `htdocs/`; brand files copied from the repo root into `htdocs/assets/brand/`, `logo-just-speak.png` copied as `logo.png` | PRD 3.3 / 5.5 paths. Logo is 160 px tall (PRD asks ≥ 256 px) but is only shown at 32–56 px, so it is used; admin can replace it in Settings |
| 2026-11-23 | Plus Jakarta Sans shipped as two variable woff2 files (latin + latin-ext, weights 200–800) | One file covers 400/500/600/700/800 with less weight than five static files |
| 2026-11-23 | Session cookie `Secure` flag is set only when the request is HTTPS | Production is forced to HTTPS by `.htaccess`; this keeps local http testing possible |
| 2026-11-23 | Every POST is CSRF-checked centrally in `index.php`; controller functions are `{controller}_{action}()`, helpers start with `_` so URLs can't reach them | Single place to enforce 3.4 |
| 2026-11-23 | Certificate field colors are stored as token names (`ink`, `green-700`, …) and rendered as `var(--token)` | PRD 5.1 forbids hex outside `:root` |
| 2026-11-23 | `app/lib/certificate.php`, `tags.php`, `analytics.php`, `reports.php`, `exam.php` added next to the libs listed in 3.3 | Keeps controllers small; 3.3 list is the minimum |
| 2026-11-23 | Users page offers deactivate/activate only, no hard delete | PRD page list says "nonaktifkan"; deleting is irreversible |
| 2026-11-23 | Removing a row from Table 1 (class list) does not delete the class | PRD defines removal only for Table 2 (students) |
| 2026-11-23 | Removing a student from a class also deletes that student's draft report for the class | Released reports block removal (7.1); a draft for a student no longer in the class would be orphaned |
| 2026-11-23 | Table 2 filter is visual only; Save always sends all rows | Removal is detected by rows missing from the full table, so a filtered view must not look like deletions |
| 2026-11-23 | Text preview in the question/passage editor is rendered by the server (AJAX) | One renderer for 6.2, no JS copy that can drift |
| 2026-11-23 | Temporary-password CSV is built in the browser from the table shown once | Passwords are never stored in plain text on the server |
| 2026-11-23 | `?r=dev/components` contains fixed English sample text outside `en.php` | Debug-only page, hidden when `APP_DEBUG=false` |
| 2026-11-23 | Test builder moves passage questions as one block (up/down); questions inside a passage keep id order | PRD 6.5 requires passage questions to stay adjacent; block moves guarantee it with the least UI |
| 2026-11-23 | Only the test creator or an admin can edit a test; other tutors of the target classes see it in their list and can open Results | PRD gives tutors tests "for their classes"; editing someone else's test is not mentioned |
| 2026-11-23 | Publishing a test with visibility "classes" requires at least one class | Otherwise no student can ever see it |
| 2026-11-23 | Retry attempts store no score; their result shows "x / n now correct" | PRD 6.9 only asks which questions are now right; retries are excluded from analytics |
| 2026-11-23 | Class-wide skill bars use pooled accuracy of all class students over the last 90 days | Same window as the student page (6.10) |
| 2026-11-23 | Report LMS reference and the comment-panel summary use attempts submitted between class start 00:00 and end 23:59 | PRD 7.5 "selama periode kelas" |
| 2026-11-23 | Trend in the comment panel: "Going up/down" when the second-half average differs by ≥ 3 points, else "Steady" | PRD asks naik/turun/stabil without a threshold |
| 2026-11-23 | Ticking "Certificate" on an already released report assigns a number immediately | Released reports are live for the student (7.6); number is still allocated once and never reused |
| 2026-11-23 | A student name still too long at 60% font size wraps to a second line on the certificate | PRD sets the 60% floor; wrapping keeps the name on the page |
| 2026-11-23 | "New reports" on the student home = reports released in the last 30 days | No "seen" column exists in the data model (PRD 8 is the maximum) |
| 2026-11-23 | Print layout uses smaller print-only type for reports | Verified with headless Chrome: 12 parameters + 1,500-character comment = 1 A4 page; certificate = 1 page |
| 2026-11-23 | /unslop pass in polish mode: PRD design system kept (colors, font, 2px hover lift, lime "New" badge, single brand gradient); headings 600, screen font sizes snapped to the PRD scale (12–36), icons 18 px, padding on the 4 px grid, no greeting headline, green left accent only on "Unfinished tests" | Light slop only; PRD wins over the skill where they differ |
