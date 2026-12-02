<?php
/**
 * Dual Label Print - Apu: helper functions.
 *
 * @package DualLabelPrint
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');

const DLP_MAX_PRINT       = 50;                       // max items per print job
const DLP_SESSION_KEY     = 'dual_labels';            // $_SESSION[key][item_code] = [title, call_number, item_code]
const DLP_CSRF_KEY        = 'dlp_csrf';
const DLP_SETTING_EDITION = 'dual_label_show_edition';
const DLP_SETTING_ALIGN   = 'dual_label_spine_align';

// ── Generic helpers ──────────────────────────────────────────────────────────

/** HTML-escape a value for output. */
function dlp_e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Preserve plugin container query params (especially 'id'). */
function dlp_http_query(array $merge = []): string
{
    $base = $_GET;
    // strip internal action/keywords so the caller controls them explicitly
    unset($base['action'], $base['keywords'], $base['dlp_token']);
    return http_build_query(array_merge($base, $merge));
}

/**
 * URL of this plugin page. Uses SCRIPT_NAME, never PHP_SELF: PHP_SELF can carry
 * attacker-controlled PATH_INFO and would be a reflected-XSS vector.
 */
function dlp_self_url(array $merge = []): string
{
    return $_SERVER['SCRIPT_NAME'] . '?' . dlp_http_query($merge);
}

/** Number of items currently in the print queue. */
function dlp_queue_count(): int
{
    return isset($_SESSION[DLP_SESSION_KEY]) ? count($_SESSION[DLP_SESSION_KEY]) : 0;
}

/** Emit JS that refreshes the queue counter in the parent page. */
function dlp_update_counter(): void
{
    echo '<script>top.$("#dlpQueueCount").html("' . dlp_queue_count() . '");</script>';
}

// ── CSRF token (settings form) ───────────────────────────────────────────────

function dlp_csrf_token(): string
{
    if (empty($_SESSION[DLP_CSRF_KEY])) {
        $_SESSION[DLP_CSRF_KEY] = bin2hex(random_bytes(16));
    }
    return $_SESSION[DLP_CSRF_KEY];
}

function dlp_csrf_valid($token): bool
{
    return is_string($token)
        && !empty($_SESSION[DLP_CSRF_KEY])
        && hash_equals($_SESSION[DLP_CSRF_KEY], $token);
}

/** End the request with an error unless the request carries a valid CSRF token (POST or GET). */
function dlp_require_token(): void
{
    if (!dlp_csrf_valid($_POST['dlp_token'] ?? $_GET['dlp_token'] ?? null)) {
        utility::jsToastr('Dual Label Print', __('Invalid request, please reload the page and try again.'), 'error');
        exit();
    }
}

// ── Settings (stored in the SLiMS `setting` table) ───────────────────────────

/** Read a plugin setting; returns $default when the row does not exist. */
function dlp_get_setting(string $name, $default = null)
{
    global $dbs;

    $stmt = $dbs->prepare('SELECT setting_value FROM setting WHERE setting_name = ? LIMIT 1');
    if (!$stmt) {
        return $default;
    }
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->bind_result($raw);
    $found = $stmt->fetch();
    $stmt->close();

    if (!$found) {
        return $default;
    }
    $value = @unserialize($raw);
    if ($value === false && $raw !== 'b:0;') {
        $value = $raw; // not serialized
    }
    return $value;
}

/** Create or update a plugin setting. */
function dlp_set_setting(string $name, $value): void
{
    global $dbs;

    $serialized = serialize($value);

    $stmt = $dbs->prepare('SELECT setting_id FROM setting WHERE setting_name = ? LIMIT 1');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();

    $sql  = $exists
        ? 'UPDATE setting SET setting_value = ? WHERE setting_name = ?'
        : 'INSERT INTO setting (setting_value, setting_name) VALUES (?, ?)';
    $stmt = $dbs->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ss', $serialized, $name);
        $stmt->execute();
        $stmt->close();
    }
}

/** Show the edition below the call number on the spine label? (default: yes) */
function dlp_get_show_edition(): bool
{
    $value = dlp_get_setting(DLP_SETTING_EDITION, 1);
    return !in_array($value, [0, '0', false, 'hide', ''], true);
}

function dlp_set_show_edition(bool $show): void
{
    dlp_set_setting(DLP_SETTING_EDITION, $show ? 1 : 0);
}

/** Spine label text alignment: 'left' (default) or 'center'. */
function dlp_get_align(): string
{
    return dlp_get_setting(DLP_SETTING_ALIGN, 'left') === 'center' ? 'center' : 'left';
}

function dlp_set_align(string $align): void
{
    dlp_set_setting(DLP_SETTING_ALIGN, $align === 'center' ? 'center' : 'left');
}

// ── Data access ──────────────────────────────────────────────────────────────

/** Fetch title / call number / item code for one item, or null if not found. */
function dlp_find_item(string $code): ?array
{
    global $dbs;

    $stmt = $dbs->prepare(
        "SELECT b.title,
                IF(i.call_number <> '', i.call_number, b.call_number) AS call_number,
                i.item_code
         FROM item AS i
         LEFT JOIN biblio AS b ON i.biblio_id = b.biblio_id
         WHERE i.item_code = ?
         LIMIT 1"
    );
    if (!$stmt) {
        return null;
    }
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $stmt->bind_result($title, $call_number, $item_code);
    $row = $stmt->fetch()
        ? ['title' => $title, 'call_number' => $call_number, 'item_code' => $item_code]
        : null;
    $stmt->close();

    return $row;
}

/** Fetch the edition of many items with one query: [item_code => edition]. */
function dlp_fetch_editions(array $codes): array
{
    global $dbs;

    $codes = array_values(array_unique(array_filter(array_map('strval', $codes), 'strlen')));
    if (!$codes) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($codes), '?'));
    $stmt = $dbs->prepare(
        "SELECT i.item_code, b.edition
         FROM item AS i
         LEFT JOIN biblio AS b ON i.biblio_id = b.biblio_id
         WHERE i.item_code IN ($placeholders)"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param(str_repeat('s', count($codes)), ...$codes);
    $stmt->execute();
    $stmt->bind_result($item_code, $edition);

    $map = [];
    while ($stmt->fetch()) {
        $map[$item_code] = trim((string)$edition);
    }
    $stmt->close();

    return $map;
}

// ── Barcode ──────────────────────────────────────────────────────────────────

/**
 * Render a barcode PNG on the server and return it as a data: URI.
 *
 * Embedding the image avoids the "barcode missing on first print" race that
 * happened when the browser had to create the PNG file while the <img> loaded.
 * Returns '' when the Zend barcode engine / GD is unavailable (caller falls back).
 */
function dlp_barcode_data_uri(string $code, string $encoding, int $scale = 2): string
{
    global $sysconf;

    if (empty($sysconf['zend_barcode_engine']) || !function_exists('imagepng')) {
        return '';
    }
    $old_include_path = get_include_path();
    try {
        set_include_path(LIB . PATH_SEPARATOR . $old_include_path);
        require_once LIB . 'Zend/Barcode.php';

        $renderer = Zend_Barcode::factory($encoding, 'image', [
            'text'     => $code,
            'factor'   => $scale,
            'font'     => realpath(LIB . 'phpbarcode/DejaVuSans.ttf'),
            'fontSize' => 8,
        ], []);
        $image = $renderer->draw();

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return $png ? 'data:image/png;base64,' . base64_encode($png) : '';
    } catch (\Throwable $e) {
        return '';
    } finally {
        set_include_path($old_include_path);
    }
}

// ── Label data ───────────────────────────────────────────────────────────────

/** Shorten a title to $max characters (multibyte-safe), adding an ellipsis. */
function dlp_cut_title(string $title, int $max): string
{
    if ($max <= 0) {
        return $title;
    }
    if (function_exists('mb_strlen')) {
        return mb_strlen($title, 'UTF-8') > $max ? mb_substr($title, 0, $max, 'UTF-8') . '…' : $title;
    }
    return strlen($title) > $max ? substr($title, 0, $max) . '…' : $title;
}

/**
 * Build the data needed to draw both stickers of every queued item.
 *
 * @param array $queue  items from $_SESSION[DLP_SESSION_KEY]
 * @param array $cfg    show_edition (bool), cut (int), encoding (string), scale (int)
 * @return array[]      raw (unescaped) values; escape on output
 */
function dlp_build_labels(array $queue, array $cfg): array
{
    $editions = $cfg['show_edition']
        ? dlp_fetch_editions(array_column($queue, 'item_code'))
        : [];

    $labels = [];
    foreach ($queue as $item) {
        $code        = (string)($item['item_code'] ?? '');
        $call_number = trim(preg_replace('/\s+/', ' ', (string)($item['call_number'] ?? '')));

        $barcode_src = dlp_barcode_data_uri(trim($code), $cfg['encoding'], $cfg['scale']);
        $fallback    = '';
        if ($barcode_src === '') {
            // Zend engine unavailable: the browser must create the PNG file itself.
            $barcode_src = SWB . IMG . '/barcodes/' . urlencode(urlencode($code)) . '.png?' . date('YmdHis');
            $fallback    = SWB . 'lib/phpbarcode/barcode.php?code=' . rawurlencode($code)
                         . '&encoding=' . rawurlencode($cfg['encoding'])
                         . '&scale=' . (int)$cfg['scale'] . '&mode=png&act=save';
        }

        $labels[] = [
            'item_code'     => $code,
            'short_title'   => dlp_cut_title((string)($item['title'] ?? ''), $cfg['cut']),
            'call_segments' => explode(' ', $call_number),    // one line per segment
            'edition'       => $editions[$code] ?? '',
            'barcode_src'   => $barcode_src,
            'barcode_build' => $fallback,
        ];
    }
    return $labels;
}
