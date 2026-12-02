# Dual Label Print - Apu — Release 1.2.0

**Release date:** 2 December 2026
**Plugin for:** SLiMS (Bibliography menu) · **Author:** Nurul Alam Apu

Dual Label Print prints two 38 × 25 mm stickers per item in one job: a spine label (library name, call number) and a barcode label (library name, title, barcode). Release 1.2.0 adds the edition line to the spine label, new settings, important fixes, and a security and code clean-up.

---

## New features

- **Edition on the spine label.** The edition is printed below the call number in bold 8pt. When an edition is shown, the call number is reduced from 12pt to 10pt so everything fits on the sticker. Items without an edition print no extra line.
- **Show / hide edition setting.** A checkbox on the plugin page turns the edition line on or off. Default: shown.
- **Spine label alignment setting.** A dropdown lets you choose **Left** or **Center** for the call number and edition. Default: Left. In Left mode the call number lines and the edition share one left edge, and the block is centered on the sticker.

Both settings are saved with **Save Settings** and stored in the SLiMS `setting` table (`dual_label_show_edition`, `dual_label_spine_align`).

## Fixes

- **Barcode missing on the first print.** Barcodes are now generated on the server and embedded in the print page, so labels print correctly the first time. You no longer need to add to the queue and print twice.
- **Check All / Uncheck All** buttons on the item list now work.
- **Long titles in Bangla and other UTF-8 text** are cut by characters, not bytes, so they are no longer cut in the middle of a character on the barcode label.
- **Library name with `&` or similar characters** in the sticker header is escaped once, so it displays correctly.

## Security

- Fixed a reflected cross-site scripting (XSS) issue: page addresses were built from `PHP_SELF`, which can carry attacker-controlled text. They now use `SCRIPT_NAME`.
- Added a CSRF token to every action: Save Settings, Add To Print Queue, Clear Print Queue and Print Dual Labels.
- Print sheets are saved with an unguessable file name, and a user's earlier sheets are deleted on each print.
- All database queries use prepared statements.
- The number of codes accepted in one add-to-queue request is capped.
- Font names from the print settings are sanitised before they go into the stylesheet.

## Under the hood

- The single `index.php` was split into `includes/` (functions, actions, datagrid) and `templates/` (page, settings form, print sheet, styles, check-all script).
- One generic settings helper replaces duplicated code.
- The editions of all queued items are fetched with one query instead of one per item.

## Upgrade notes

1. **Replace the whole plugin folder** with `dual_label_print_apu-Version-1.2.0`. Do not copy only `index.php`: the plugin now consists of several files.
2. No database changes are needed. The two settings are created the first time you save them, and the defaults apply until then.
3. Old print sheets named `dual_label_print_<username>.html` in the files folder are removed automatically at the next print.
4. If the Zend barcode engine or PHP GD extension is not available on your server, the plugin falls back to the old method, and the first-print barcode problem can return.

## Known limitations

- Up to 50 items can be queued per print job.
- A call number with four or more lines plus an edition may not fit the sticker. Adjust the font sizes in `templates/print-styles.php` if needed.
- The print sheet is still saved as a file in the public files folder, as SLiMS core does for its own print sheets.

## Testing

Tested against a simulated SLiMS environment with PHP 8.3 and MariaDB 10.11: settings, CSRF checks, queue, print output, barcode embedding and the fallback path. The item search grid and Check All / Uncheck All were not part of that test, so confirm them in your live SLiMS after upgrading.

## Version history

- **1.2.0** — This release.
- **1.1.0** — Edition line, settings, Check All fix and first-print barcode fix.
- **1.0.0** — Initial release.
