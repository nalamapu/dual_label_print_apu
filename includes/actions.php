<?php
/**
 * Dual Label Print - Apu: request actions (each one ends the request).
 *
 * @package DualLabelPrint
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');

const DLP_TITLE = 'Dual Label Print';

/** Save the plugin settings (show edition, spine alignment). */
function dlp_action_save_settings(): void
{
    if (!utility::havePrivilege('bibliography', 'w')) {
        utility::jsToastr(DLP_TITLE, __('You are not authorized to view this section'), 'error');
        exit();
    }
    dlp_require_token();

    dlp_set_show_edition(!empty($_POST['show_edition']));
    dlp_set_align(($_POST['spine_align'] ?? 'left') === 'center' ? 'center' : 'left');

    utility::jsToastr(DLP_TITLE, __('Settings saved'), 'success');
    exit();
}

/** Add the ticked datagrid rows to the print queue. */
function dlp_action_add_to_queue(): void
{
    dlp_require_token();

    // A job holds at most DLP_MAX_PRINT items; never loop over an unbounded POST array.
    $codes         = array_slice((array)$_POST['itemCode'], 0, DLP_MAX_PRINT * 4);
    $limit_reached = false;

    foreach ($codes as $raw_code) {
        if (dlp_queue_count() >= DLP_MAX_PRINT) {
            $limit_reached = true;
            break;
        }
        $code = trim((string)$raw_code);
        if ($code === '' || isset($_SESSION[DLP_SESSION_KEY][$code])) {
            continue; // empty or already queued
        }
        if ($item = dlp_find_item($code)) {
            $_SESSION[DLP_SESSION_KEY][$code] = $item;
        }
    }

    dlp_update_counter();

    if ($limit_reached) {
        $msg = str_replace(
            '{max}',
            (string)DLP_MAX_PRINT,
            __('Queue full — only {max} items allowed at once. Some items were NOT added.')
        );
        utility::jsToastr(DLP_TITLE, $msg, 'warning');
    } else {
        utility::jsToastr(DLP_TITLE, __('Item(s) added to print queue'), 'success');
    }
    exit();
}

/** Empty the print queue. */
function dlp_action_clear_queue(): void
{
    dlp_require_token();
    unset($_SESSION[DLP_SESSION_KEY]);
    echo '<script>top.$("#dlpQueueCount").html("0");</script>';
    utility::jsToastr(DLP_TITLE, __('Print queue cleared'), 'success');
    exit();
}

/** Build the print sheet (spine + barcode sticker per item) and open it in a colorbox. */
function dlp_action_print_labels(): void
{
    global $dbs, $sysconf;

    dlp_require_token();

    if (empty($_SESSION[DLP_SESSION_KEY])) {
        utility::jsToastr(DLP_TITLE, __('No items in the print queue!'), 'error');
        exit();
    }

    // Print settings (fonts, border, header text, barcode scale ...) → $sysconf['print'][...]
    require SB . 'admin' . DS . 'admin_template' . DS . 'printed_settings.inc.php';
    $custom = SB . 'admin' . DS . $sysconf['admin_template']['dir'] . DS . $sysconf['template']['theme'] . DS . 'printed_settings.inc.php';
    if (file_exists($custom)) {
        include $custom;
    }
    loadPrintSettings($dbs, 'label');
    loadPrintSettings($dbs, 'barcode');

    $label_cfg   = $sysconf['print']['label'] ?? [];
    $barcode_cfg = $sysconf['print']['barcode'] ?? [];

    // Plugin settings
    $show_edition = dlp_get_show_edition();
    $spine_align  = dlp_get_align();

    // Template variables (CSS + sheet)
    $library_name        = $sysconf['library_name'] ?? 'Library';
    // Font lists go into a <style> block: keep only safe characters (defence in depth).
    $safe_font           = function ($f) { return preg_replace('/[^A-Za-z0-9 ,\'"_-]/', '', (string)$f); };
    $spine_fonts         = $safe_font($label_cfg['fonts']        ?? 'Arial, sans-serif');
    $spine_border        = (int)($label_cfg['border_size']       ?? 1);
    $barcode_fonts       = $safe_font($barcode_cfg['barcode_fonts'] ?? 'Arial, sans-serif');
    $barcode_border      = (int)($barcode_cfg['barcode_border_size'] ?? 1);
    $barcode_scale       = (int)($barcode_cfg['barcode_scale']   ?? 90);
    $spine_header_text   = !empty($label_cfg['header_text'])            ? $label_cfg['header_text']            : $library_name;
    $barcode_header_text = !empty($barcode_cfg['barcode_header_text'])  ? $barcode_cfg['barcode_header_text']  : $library_name;

    $labels = dlp_build_labels($_SESSION[DLP_SESSION_KEY], [
        'show_edition' => $show_edition,
        'cut'          => (int)($barcode_cfg['barcode_cut_title'] ?? 40),
        'encoding'     => $sysconf['barcode_encoding'] ?? 'CODE39',
        'scale'        => 2,
    ]);

    ob_start();
    include __DIR__ . '/../templates/print-sheet.php';
    $html = ob_get_clean();

    unset($_SESSION[DLP_SESSION_KEY]);

    // Write to uploads. The file is served statically, so use an unguessable name
    // (the user part is reduced to [a-z0-9_]) and remove this user's earlier sheets.
    $user = preg_replace('/[^a-z0-9_]/', '', strtolower(str_replace(' ', '_', (string)($_SESSION['uname'] ?? 'user'))));
    $old_files = array_merge(
        (array)glob(UPLOAD . 'dual_label_print_' . $user . '_*.html'),
        (array)glob(UPLOAD . 'dual_label_print_' . $user . '.html') // sheets from versions <= 1.1.1
    );
    foreach ($old_files as $old_file) {
        @unlink($old_file);
    }
    $file_name = 'dual_label_print_' . $user . '_' . bin2hex(random_bytes(8)) . '.html';

    if (@file_put_contents(UPLOAD . $file_name, $html)) {
        echo '<script>parent.$("#dlpQueueCount").html("0");</script>';
        echo '<script>top.$.colorbox({href:"' . SWB . FLS . '/' . $file_name . '?v=' . date('YmdHis')
           . '", iframe:true, width:800, height:500, title:"' . __('Dual Label Print') . '"})</script>';
    } else {
        utility::jsToastr(
            DLP_TITLE,
            str_replace('{dir}', SB . FLS, __('ERROR: could not write file to {dir} — check directory permissions')),
            'error'
        );
    }
    exit();
}
