<?php
/**
 * Dual Label Print - Apu: Check All / Uncheck All buttons.
 *
 * SLiMS core (gui.js) only handles a table with id "dataList" / class ".datagrid";
 * this plugin's grid is "dlpDataList", so it binds its own handlers.
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');
?>
<script>
(function ($) {
    function setChecks(state) {
        $('#dlpDataList input[type="checkbox"]').each(function () {
            $(this).prop('checked', state);
            $(this).closest('tr').toggleClass('selected-row', state);
        });
    }
    $(document)
        .off('click.dlpCheckAll', '.check-all')
        .on('click.dlpCheckAll', '.check-all', function (e) {
            if ($('#dlpDataList').length) { e.preventDefault(); setChecks(true); }
        })
        .off('click.dlpUncheckAll', '.uncheck-all')
        .on('click.dlpUncheckAll', '.uncheck-all', function (e) {
            if ($('#dlpDataList').length) { e.preventDefault(); setChecks(false); }
        });
})(jQuery);
</script>
