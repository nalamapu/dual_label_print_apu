<?php
/**
 * Dual Label Print - Apu: main page header (buttons, settings, search, queue info).
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');

$dlp_token    = dlp_csrf_token();
$dlp_clear    = dlp_e(dlp_self_url(['action' => 'clear', 'dlp_token' => $dlp_token]));
$dlp_print    = dlp_e(dlp_self_url(['action' => 'print', 'dlp_token' => $dlp_token]));
$dlp_search   = dlp_e(dlp_self_url());
$dlp_keywords = dlp_e($_GET['keywords'] ?? '');
?>
<div class="menuBox">
    <div class="menuBoxInner printIcon">
        <div class="per_title">
            <h2><?php echo __('Dual Label Print'); ?></h2>
        </div>
        <div class="sub_section">
            <div class="btn-group">
                <a target="blindSubmit" href="<?php echo $dlp_clear; ?>" class="btn btn-default notAJAX">
                    <?php echo __('Clear Print Queue'); ?>
                </a>
                <a target="blindSubmit" href="<?php echo $dlp_print; ?>" class="btn btn-primary notAJAX">
                    <?php echo __('Print Dual Labels'); ?>
                </a>
            </div>

            <?php include __DIR__ . '/settings-form.php'; ?>

            <form name="dlpSearch" id="dlpSearch" method="get" action="<?php echo $dlp_search; ?>"
                  class="form-inline" style="margin-top:8px;">
                <?php echo __('Search by Accession No. / Title / Author'); ?>&nbsp;
                <input type="text" name="keywords" value="<?php echo $dlp_keywords; ?>" class="form-control col-md-3" />
                <input type="submit" value="<?php echo __('Search'); ?>" class="btn btn-default" />
            </form>
        </div>

        <div class="infoBox">
            <?php
            echo __('Maximum') . ' <strong class="text-danger">' . DLP_MAX_PRINT . '</strong> '
               . __('items can be queued at once. Currently:') . ' ';
            echo '<strong id="dlpQueueCount" class="text-danger">' . dlp_queue_count() . '</strong>';
            echo ' ' . __('item(s) in queue.');
            ?>
        </div>
    </div>
</div>
