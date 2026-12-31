# circleone-vuokrakohteet

WordPress plugin: keeps rental listings and their pictures in step with the Kivi real estate system. Sites already hold data in this form, so the contract below matters. README.md (Finnish) covers use and releases. The spec and customer specific details are in the project memory and stay out of this repo.

## Contract with stored data: never change

- Post type `vuokrakohde`, its address and REST base `vuokrakohteet`. The plugin registers it and the ACF group only where the site has none.
- ACF group key, field keys, names and the form of the values (`54 m²`, `650 &euro; / kk`): themes print them as they are.
- `realty_unique_no` identifies a listing, `indexedat` its version. Listings only come from Kivi and are read-only on the site (`Covk_Content`); the sync never deletes a post without a number.
- `vuokrakohde_kuvagalleria` gives picture ids and is never stored for a synced listing.
- Picture files start with `kivikohde_`.

## Rules

- `Covk_Sync::run()` is the whole sync and the one place tests enter.
- Listings are removed only after a complete, non-empty answer from Kivi. Anything else changes nothing.
- The first picture that cannot be saved ends the downloads of that run. One line to the error log in a run.
- Old pictures go only after the new ones are saved.
- Polylang copies every picture for each language, and the copies share the file. Delete pictures only with `Covk_Images::delete()`.
- Texts from Kivi are not trusted: fields are stored as escaped HTML, and shortcodes and blocks are taken out of the description (`Covk_Fields`).
- Kivi limits requests. Never call the real one in development: use `dev/seed.php`. Its answer has not been seen here; the field names come from an earlier implementation.
- Credentials are only in the constants `CIRCLEONE_KIVI_USERNAME` and `CIRCLEONE_KIVI_PASSWORD`. They never go to a log, a page or an option.
- No customer names in code, tests, documents or seed data.
- The updater accepts only releases signed with `bin/sign-release.sh`, namespace `circleone-vuokrakohteet-release-<tag>`.

## Working here

- No build step and no runtime dependencies. PHP 8.4, no namespaces, `final class Covk_*`, files loaded by hand. The main file keeps to old PHP syntax up to the version check.
- `php tests/run.php`: tests against an in-memory WordPress (`tests/bootstrap.php`). Any notice or deprecation fails. The SQL in `Covk_Images` is stubbed there: try changes to it with `dev/seed.php`.
- `composer lint` (PHPCS). A deliberate exception gets `phpcs:ignore <sniff> -- <reason>`.
- Test site: Local "WordPress Lisäosat" (wordpress-lisosat.local), where the plugin is a symlink to this repo. Never delete or update it from wp-admin or with `wp plugin delete`: that removes the source.
- Texts are Finnish source strings, text domain `circleone-vuokrakohteet`. Code comments are English.
- No em dashes in text. No commit attribution lines. Never commit without explicit approval.

## Agent skills

Issues live in GitHub Issues (`CircleOneFI/circleone-vuokrakohteet`): `docs/agents/issue-tracker.md`, `docs/agents/triage-labels.md`, `docs/agents/domain.md`.
