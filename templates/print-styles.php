<?php
/**
 * Dual Label Print - Apu: print-sheet stylesheet (needs the style variables
 * prepared in dlp_action_print_labels()).
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');
?>
<style>
/*
 * Each physical sticker = 38 mm × 25 mm.
 * We use @page to set the browser's print page size so every <div.sticker>
 * occupies exactly one page/sheet when the user prints on continuous-roll or
 * cut-sheet sticker paper.
 */
@page {
    size: 38mm 25mm;
    margin: 0;
}
html, body {
    margin: 0;
    padding: 0;
    background: #fff;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

/* ── Common sticker shell ────────────────────────────────────────── */
.sticker {
    width: 38mm;
    height: 25mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-start;
    box-sizing: border-box;
    overflow: hidden;
    page-break-after: always;
    break-after: page;
    page-break-inside: avoid;
    break-inside: avoid;
}

/* ── Shared header bar ───────────────────────────────────────────── */
.sticker-header {
    width: 100%;
    background-color: #CCCCCC;
    font-weight: bold;
    font-size: 6pt;
    line-height: 1.2;
    padding: 5px 1mm 0.4mm 1mm;  /* 5px top padding for library name */
    box-sizing: border-box;
    text-align: center;
    flex-shrink: 0;
    margin-bottom: 2px;        /* 2 px gap between header bar and content below */
}

/* ── SPINE LABEL ─────────────────────────────────────────────────── */
.sticker-spine {
    font-family: <?php echo $spine_fonts; ?>;
    border: <?php echo $spine_border; ?>px solid #000;
    padding: 0;
    justify-content: flex-start;
}
.spine-body {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;       /* centres the call-number/edition block horizontally */
    justify-content: flex-start; /* hug content up toward the header */
    width: 100%;
    padding: 5px 1mm 0 1mm;    /* 5px top padding for call number */
    box-sizing: border-box;
}
.spine-body.has-edition .spine-call-line {
    font-size: 10pt;            /* call number is 2pt smaller when an edition line is shown */
}
.spine-edition {
    font-size: 8pt;             /* Edition font size (minimum 8pt for readability) */
    font-weight: bold;
    line-height: 1.15;
    text-align: left;          /* same left edge as the call number */
    margin-top: 1px;
    word-break: break-word;
}
.spine-call-line {
    font-size: 12pt;            /* Change the value to adjust font size of call number */
    font-weight: bold;
    line-height: 1.15;
    word-break: break-word;
    text-align: left;          /* text reads left-to-right within the block */
}
.spine-block {
    width: fit-content;        /* one block: call number lines + edition share the same left edge */
    max-width: 100%;
    min-width: 60%;
}
.spine-block.align-center {    /* setting: Center */
    width: 100%;
}
.spine-block.align-center .spine-call-line,
.spine-block.align-center .spine-edition {
    text-align: center;
}

/* ── BARCODE LABEL ───────────────────────────────────────────────── */
.sticker-barcode {
    font-family: <?php echo $barcode_fonts; ?>;
    border: <?php echo $barcode_border; ?>px solid #000;
    padding: 0;
}
.barcode-title {
    font-size: 6pt;
    line-height: 1.1;
    max-height: 2.4em;
    overflow: hidden;
    width: 100%;
    padding: 5px 2mm 0 2mm;    /* 5px top padding for barcode title */
    box-sizing: border-box;
    text-align: center;
    flex-shrink: 0;
}
.barcode-img-wrap {
    flex-shrink: 0;            /* don't stretch — sit right below title */
    display: flex;
    align-items: flex-start;
    justify-content: center;
    width: 100%;
    overflow: hidden;
    margin-top: 1px;           /* tiny gap between title text and barcode */
}
.barcode-img-wrap img {
    width: <?php echo $barcode_scale; ?>%;
    max-height: 12mm;
    display: block;
}
</style>
