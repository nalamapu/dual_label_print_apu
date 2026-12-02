<?php
/**
 * Dual Label Print - Apu
 *
 * Prints two stickers per item in a single print job:
 *   1. Spine label  : library name header + call number + edition (optional) (38×25 mm)
 *   2. Barcode label: library name header + title + barcode image (38×25 mm)
 *
 * Search by accession number (item_code). Items are queued in the session and
 * printed all at once with one browser print dialog.
 *
 * Layout:
 *   index.php               controller (bootstrap, request routing, page)
 *   includes/functions.php  helpers: settings, queue, data access, barcode
 *   includes/actions.php    request actions: save settings, add, clear, print
 *   includes/datagrid.php   item search + datagrid
 *   templates/              page, settings form, print sheet, print styles, JS
 *
 * @author    Nurul Alam Apu
 * @website   https://www.slimsbd.com
 * @whatsapp  +8801674066064
 * @email     slimsbd@gmail.com
 */

// ── Bootstrap ────────────────────────────────────────────────────────────────
// INDEX_AUTH is defined by plugin_container.php; only assert that it exists.
defined('INDEX_AUTH') or die('Direct access not allowed!');

// IP based access limitation
require LIB . 'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-bibliography');

// Session must start before any privilege checks
require SB . 'admin/default/session.inc.php';
require SIMBIO . 'simbio_GUI/table/simbio_table.inc.php';
require SIMBIO . 'simbio_GUI/form_maker/simbio_form_table_AJAX.inc.php';
require SIMBIO . 'simbio_GUI/paging/simbio_paging.inc.php';
require SIMBIO . 'simbio_DB/datagrid/simbio_dbgrid.inc.php';

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/actions.php';

// ── Privilege check ──────────────────────────────────────────────────────────
$can_read = utility::havePrivilege('bibliography', 'r');
if (!$can_read) {
    die('<div class="errorBox">' . __('You are not authorized to view this section') . '</div>');
}

// ── Request routing (each action ends the request) ───────────────────────────
if (isset($_POST['dlpSaveSettings'])) {
    dlp_action_save_settings();
}
if (!empty($_POST['itemCode']) && isset($_POST['itemAction'])) {
    dlp_action_add_to_queue();
}
$dlp_action = $_GET['action'] ?? '';
if ($dlp_action === 'clear') {
    dlp_action_clear_queue();
}
if ($dlp_action === 'print') {
    dlp_action_print_labels();
}

// ── Default view: header + search + datagrid ─────────────────────────────────
require __DIR__ . '/templates/main-view.php';
require __DIR__ . '/includes/datagrid.php';

echo $result;
require __DIR__ . '/templates/check-all-script.php';
