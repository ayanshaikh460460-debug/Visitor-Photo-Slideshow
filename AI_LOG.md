# AI DEVELOPMENT LOG

## Scope and record accuracy

The project history available for this review shows six broad prompt stages. The entries below are concise reconstructions of those stages, not claimed verbatim copies of the original prompts. The original complete text of every prompt was not included in the ZIP supplied for final review.

## Six prompt stages

1. **Create the website structure and interface** — Build the Visitor Photo Slideshow/Visitor Photo Slideshow website using PHP, MySQL, HTML, and CSS; provide the home page, navigation, upload entry point, and slideshow entry point.
2. **Create the MySQL database** — Create `visitor_slideshow` with visitor, photo, and administrator tables, including visitor identification and photo approval fields.
3. **Build the visitor upload flow** — Collect a visitor name, generate a unique code for new visitors, recognize returning visitors by code, accept multiple image uploads, validate file types/sizes, save files under `uploads/`, and store metadata in MySQL.
4. **Build the admin dashboard** — Add protected admin login/logout, dashboard counts, visitor history, photo review, approve/reject, and delete functions.
5. **Improve the UI and privacy behavior** — Refine the CSS interface and require explicit public-display consent; only approved and consented photos should be visible in the public slideshow.
6. **Verify and prepare the project for submission** — Review PHP/SQL files, correct defects, add setup and architecture documentation, and prepare the repository for GitHub.

## Mistakes and corrections identified during final review

| Issue found in supplied project | Correction made |
|---|---|
| Admin photo queries joined visitors using a nonexistent `visitors.visitor_id` column and omitted the join comparison. | Updated joins to `visitors.id = photos.visitor_id`. |
| Admin visitor listing selected/grouped by `v.visitor_id`, while the schema defines `visitors.id`. | Updated the query to use `v.id` and group by the selected visitor columns. |
| Database port was hard-coded to `3307`, which is not the standard XAMPP default and could fail on installations using `3306`. | Added `DB_PORT` environment configuration and a default of `3306`; README explains how to use `3307` when configured locally. |
| A new visitor row was inserted before the photo transaction began. An upload failure could leave a visitor with no completed submission. | Moved visitor creation inside the transaction so database changes roll back with a failed submission. |
| Upload error strings were output without escaping. | Stored raw error text and escaped it at HTML output using the shared `e()` helper. |
| Upload code depended directly on the optional mbstring extension. | Added UTF-8-aware helper wrappers with PHP core fallbacks. |
| README described a fixed port and did not fully explain server-level upload limits or environment variable behavior. | Rewrote setup/configuration guidance and documented PHP upload limits. |

## Important limitations

- No original AI chat export or verbatim six-prompt transcript was provided; therefore the six stages above are clearly labelled reconstructions.
- No live MySQL server or `pdo_mysql` extension was available in the review runtime. Database-backed scenarios could not be executed here; see TESTING.md.
- No real user credentials or production secrets are included in this log.
