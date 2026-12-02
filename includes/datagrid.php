<?php
/**
 * Dual Label Print - Apu: item search + datagrid (sets $result with the grid HTML).
 */

defined('INDEX_AUTH') or die('Direct access not allowed!');

use SLiMS\SearchEngine\Engine;
use SLiMS\SearchEngine\SearchBiblioEngine;
use SLiMS\SearchEngine\SphinxSearchEngine;

require SIMBIO . 'simbio_UTILS/simbio_tokenizecql.inc.php';
require LIB    . 'biblio_list_model.inc.php';

$search_engine = Engine::active();
$is_sphinx     = ($search_engine == SphinxSearchEngine::class && file_exists(LIB . 'sphinx/sphinxapi.php'));

$datagrid = new simbio_datagrid();

if ($search_engine === SearchBiblioEngine::class || $is_sphinx) {
    if ($is_sphinx) {
        require LIB . 'sphinx/sphinxapi.php';
        require LIB . 'biblio_list_sphinx.inc.php';
    } else {
        require LIB . 'biblio_list_index.inc.php';
    }
    $table_spec = 'item LEFT JOIN search_biblio AS `index` ON item.biblio_id = `index`.biblio_id';
    $datagrid->setSQLColumn(
        'item.item_code',                                           // hidden value column
        'item.item_code AS \'' . __('Accession No.') . '\'',
        'index.title AS \'' . __('Title') . '\'',
        'IF(item.call_number <> \'\', item.call_number, index.call_number) AS \'' . __('Call Number') . '\''
    );
} else {
    require LIB . 'biblio_list.inc.php';
    $table_spec = 'item LEFT JOIN biblio ON item.biblio_id = biblio.biblio_id';
    $datagrid->setSQLColumn(
        'item.item_code',
        'item.item_code AS \'' . __('Accession No.') . '\'',
        'biblio.title AS \'' . __('Title') . '\'',
        'IF(item.call_number <> \'\', item.call_number, biblio.call_number) AS \'' . __('Call Number') . '\''
    );
}

$datagrid->setSQLorder('item.last_update DESC');

// Search criteria
if (!empty($_GET['keywords'])) {
    $keywords = utility::filterData('keywords', 'get', true, true, true);
    if (!preg_match('@[a-z]+\s*=\s*@i', $keywords)) {
        $search_str = '';
        foreach (['title', 'author', 'subject', 'itemcode'] as $f) {
            $search_str .= $f . '=' . $keywords . ' OR ';
        }
    } else {
        $search_str = $keywords;
    }
    $biblio_list = new biblio_list($dbs, 20);
    $criteria    = $biblio_list->setSQLcriteria($search_str);
}
if (isset($criteria)) {
    $datagrid->setSQLcriteria('(' . $criteria['sql_criteria'] . ')');
}

// Datagrid appearance
$datagrid->table_attr        = 'id="dlpDataList" class="s-table table"';
$datagrid->table_header_attr = 'class="dataListHeader" style="font-weight:bold;"';
$datagrid->edit_property     = false;
$datagrid->column_width      = ['10%', '50%', '35%'];

// Checkbox → POST to this same page; field name = itemCode
$datagrid->chbox_property      = ['itemCode', __('Add')];
$datagrid->chbox_action_button = __('Add To Print Queue');
$datagrid->chbox_confirm_msg   = __('Add selected items to the dual-label print queue?');
$datagrid->chbox_form_URL      = dlp_self_url(['dlp_token' => dlp_csrf_token()]);

$result = $datagrid->createDataGrid($dbs, $table_spec, 20, $can_read);

if (!empty($_GET['keywords'])) {
    $msg = str_replace('{result->num_rows}', $datagrid->num_rows,
                       __('Found <strong>{result->num_rows}</strong> from your keywords'));
    echo '<div class="infoBox">' . $msg . ' : "'
       . htmlspecialchars($_GET['keywords']) . '"'
       . '<div>' . __('Query took') . ' <b>' . $datagrid->query_time . '</b> ' . __('second(s)') . '</div></div>';
}


