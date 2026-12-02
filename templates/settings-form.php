<?php
/**
 * Dual Label Print - Apu: settings form (show edition, spine alignment).
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');

$dlp_align = dlp_get_align();
?>
<form name="dlpSettings" id="dlpSettings" method="post" target="blindSubmit"
      action="<?php echo dlp_e(dlp_self_url()); ?>" style="margin-top:8px;">
    <input type="hidden" name="dlpSaveSettings" value="1" />
    <input type="hidden" name="dlp_token" value="<?php echo dlp_e(dlp_csrf_token()); ?>" />
    <label style="font-weight:normal;margin-right:16px;">
        <input type="checkbox" name="show_edition" value="1" <?php echo dlp_get_show_edition() ? 'checked' : ''; ?> />
        <?php echo __('Show edition on spine label (below call number)'); ?>
    </label>
    <label style="font-weight:normal;margin-right:8px;">
        <?php echo __('Spine label alignment'); ?>:
        <select name="spine_align" class="form-control" style="display:inline-block;width:auto;">
            <option value="left" <?php echo $dlp_align === 'left' ? 'selected' : ''; ?>><?php echo __('Left'); ?></option>
            <option value="center" <?php echo $dlp_align === 'center' ? 'selected' : ''; ?>><?php echo __('Center'); ?></option>
        </select>
    </label>
    <input type="submit" value="<?php echo __('Save Settings'); ?>" class="btn btn-default btn-sm" />
</form>
