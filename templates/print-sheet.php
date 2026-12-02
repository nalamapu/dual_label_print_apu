<?php
/**
 * Dual Label Print - Apu: print sheet. Two 38 x 25 mm stickers per item:
 * spine label first, then barcode label.
 *
 * Variables come from dlp_action_print_labels(): $labels, $show_edition,
 * $spine_align, $spine_header_text, $barcode_header_text and the style vars.
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Pragma" content="no-cache" />
<meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate" />
<title>Dual Label Print Result</title>
<?php include __DIR__ . '/print-styles.php'; ?>
</head>
<body>
<?php foreach ($labels as $label) : ?>
<?php $has_edition = ($show_edition && $label['edition'] !== ''); ?>
<?php if ($label['barcode_build'] !== '') : ?>
<script>
(function () {
    // Fallback only (Zend barcode engine unavailable): ask the browser to create the PNG file.
    var i = new Image();
    i.src = <?php echo json_encode($label['barcode_build'], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
})();
</script>
<?php endif; ?>
<div class="sticker sticker-spine">
    <div class="sticker-header"><?php echo dlp_e($spine_header_text); ?></div>
    <div class="spine-body<?php echo $has_edition ? ' has-edition' : ''; ?>">
        <div class="spine-block align-<?php echo dlp_e($spine_align); ?>">
<?php foreach ($label['call_segments'] as $segment) : ?>
            <div class="spine-call-line"><?php echo dlp_e($segment); ?></div>
<?php endforeach; ?>
<?php if ($has_edition) : ?>
            <div class="spine-edition"><?php echo dlp_e($label['edition']); ?></div>
<?php endif; ?>
        </div>
    </div>
</div>
<div class="sticker sticker-barcode">
    <div class="sticker-header"><?php echo dlp_e($barcode_header_text); ?></div>
    <div class="barcode-title"><?php echo dlp_e($label['short_title']); ?></div>
    <div class="barcode-img-wrap">
        <img src="<?php echo dlp_e($label['barcode_src']); ?>" alt="<?php echo dlp_e($label['item_code']); ?>" />
    </div>
</div>
<?php endforeach; ?>
<script>
// Short delay so images are laid out before the print dialog opens.
window.onload = function () {
    setTimeout(function () { self.print(); }, 1200);
};
</script>
</body>
</html>
