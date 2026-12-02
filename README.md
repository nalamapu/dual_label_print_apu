# Dual Label Print - Apu — SLiMS 9 Bulian Plugin

Print a **spine label** and a **barcode label** together for every item, in one print job, from a single search.

**Current version:** 1.2.0

| | |
|---|---|
| **Author** | Nurul Alam Apu |
| **Website** | [www.slimsbd.com](https://www.slimsbd.com) |
| **Repository** | https://github.com/nalamapu/dual_label_print_apu/ |
| **WhatsApp** | +8801674066064 |
| **Email** | slimsbd@gmail.com |

---

## What it does

Each item produces **two 38 × 25 mm stickers**, spine label first, then barcode label:

1. **Spine label**: library name header, call number (each space-separated part on its own line), and optionally the **edition** below the call number.
2. **Barcode label**: library name header, shortened title, and the barcode image.

Items are queued from a search list (up to 50 per job) and printed all at once with one browser print dialog.

---

## Requirements

- SLiMS 9 (Bulian)
- A user with access to the **Bibliography** module
- Standard SLiMS barcode support (Zend barcode engine and PHP GD extension, both normally enabled)
- A writable `files/` (upload) directory, so the print sheet can be saved

---

## Installation

1. Copy the plugin folder into your SLiMS `plugins/` directory. The folder name can be anything; `dual_label_print_apu` is recommended:

```
slims9_bulian/
└── plugins/
    └── dual_label_print_apu/
        ├── dual_label_print.plugin.php   plugin registration
        ├── index.php                     main page controller
        ├── includes/                     functions, actions, datagrid
        ├── templates/                    page, settings form, print sheet, styles
        └── README.md
```

2. Log in to the SLiMS admin panel.
3. Go to **System → Plugin Manager** and activate **Dual Label Print - Apu**.
4. The menu item **Dual Label Print - Apu** appears under the **Bibliography** module.

**Upgrading:** replace the **whole** plugin folder. Do not copy only `index.php`, because the plugin now consists of several files. No database changes are needed.

---

## Usage

1. Open **Bibliography → Dual Label Print - Apu**.
2. Search by accession number, title or author.
3. Tick the items you want (or use **Check All** / **Uncheck All**) and click **Add To Print Queue**.
4. Repeat for more items, up to 50 per job.
5. Click **Print Dual Labels**. A preview window opens and the browser print dialog follows automatically.
6. Choose your sticker printer (38 × 25 mm) and print.

Use **Clear Print Queue** to empty the queue.

---

## Settings

Both settings are on the plugin page. Change them and click **Save Settings**.

| Setting | Options | Default | Stored as |
|---|---|---|---|
| **Show edition on spine label (below call number)** | on / off | on | `dual_label_show_edition` |
| **Spine label alignment** | Left / Center | Left | `dual_label_spine_align` |

- The edition is printed in **bold 8pt**. When it is shown, the call number is reduced from 12pt to **10pt** so everything fits on the sticker. Items with no edition print no extra line.
- **Left** puts the call number lines and the edition on one shared left edge, with that block centered on the sticker. **Center** centers every line.
- The values are saved in the SLiMS `setting` table.

---

## Label layout (per item)

```
Sticker 1: spine label           Sticker 2: barcode label
┌────────────────────┐          ┌────────────────────┐
│    LIBRARY NAME    │          │    LIBRARY NAME    │
│  ────────────────  │          │  Title of Book...  │
│  005.432           │          │  ┌──────────────┐  │
│  ELL               │          │  │ |||||||||||  │  │
│  2005              │          │  │  B00009      │  │
│  2nd ed.           │          │  └──────────────┘  │
└────────────────────┘          └────────────────────┘
```

---

## Notes

- Fonts, border size, header text, barcode scale and title cut-off are shared with the core **Labels Printing** and **Item Barcodes Printing** modules. Change them in SLiMS under **Bibliography → Change print label settings** and **Change print barcode settings**.
- The barcode is generated on the server and embedded in the print sheet, so it prints correctly the first time. If the Zend barcode engine or PHP GD is not available, the plugin falls back to the older method of creating PNG files in `files/images/barcodes/`. In that case, make sure the directory is writable. The first-print barcode problem can return in this mode.
- Titles are shortened by characters, so Bangla and other UTF-8 text is not cut in the middle of a character.
- A call number with four or more lines plus an edition may not fit the sticker. Font sizes can be adjusted in `templates/print-styles.php`.

---

## Security

- Every action (save settings, add to queue, clear, print) requires a session CSRF token.
- All database queries use prepared statements, and all output is escaped.
- Page URLs are built from `SCRIPT_NAME`, not `PHP_SELF`.
- Print sheets are saved in the `files/` folder with an unguessable file name, and a user's earlier sheets are deleted on each print.
- Only users with the right Bibliography privileges can use the plugin; changing settings needs write access.

Found a security problem? Please email slimsbd@gmail.com instead of opening a public issue.

---

## File structure

```
dual_label_print.plugin.php   plugin header + menu registration
index.php                     controller: bootstrap, request routing, page
includes/functions.php        helpers: settings, queue, data access, barcode, label data
includes/actions.php          actions: save settings, add to queue, clear, print
includes/datagrid.php         item search + datagrid
templates/                    main view, settings form, print sheet, print styles, check-all JS
```

---

## Changelog

- **1.2.0**: Code clean-up and security hardening, no change in how labels look. The single file was split into `includes/` and `templates/`; one generic settings helper; prepared SQL statements; CSRF token on every action; page URLs built from `SCRIPT_NAME` (reflected-XSS fix); print sheets get an unguessable file name and old sheets are deleted; queue input is capped; font settings are sanitised; editions of all queued items are fetched with one query; title cut is multibyte-safe (Bangla/UTF-8).
- **1.1.0**: Edition printed below the call number on the spine label (call number 10pt when an edition is shown), with a show/hide setting; Left/Center spine alignment option; fixed the barcode not showing on the first print; fixed the Check All / Uncheck All buttons.
- **1.0.0**: Initial release.
