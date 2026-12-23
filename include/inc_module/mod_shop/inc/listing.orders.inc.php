<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

?>
<div class="table-responsive">
<table class="table table-sm table-valign-middle mb-0">
    <tr bgcolor="#f3f3f3">
        <th><?php echo $BLM['th_ordnr'] ?></th>
        <th><?php echo $BLM['th_date'] ?></th>
        <th><?php echo $BLM['th_customer'] ?></th>
        <th><?php echo $BLM['th_net'] ?>&nbsp;</th>
        <th><?php echo $BLM['th_gross'] ?>&nbsp;</th>
        <th><?php echo $BLM['th_payment'] ?></th>
        <th></th>
    </tr>

<?php

// loop listing available orders
$BLM['shopprod_payby_INVOICE'] = $BLM['shopprod_payby_onbill'];
$sql  = "SELECT *, DATE_FORMAT(order_date,'%d.%m.%Y') AS order_fdate FROM ".DB_PREPEND."shop_orders WHERE ";
$sql .= "order_status NOT IN ('ARCHIVED', 'CLOSED') ORDER BY order_date DESC";
$data = _dbQuery($sql);
$_controller_link =  shop_url('controller=order');
if($data) {
    foreach($data as $key => $row) {
        echo '<tr'.( ($key % 2) ? ' class="adsAltRow"' : '' ).'>'.LF;

        echo '<td class="dir text-nowrap" width="13%">';

        if(SHOP_FELANG_SUPPORT) {
            $row['order_data']		= @unserialize($row['order_data'], ['allowed_classes' => false]);
            $row['shopprod_lang']	= empty($row['order_data']['lang']) || !is_string($row['order_data']['lang']) ? '' : strtolower($row['order_data']['lang']);
            $valid_lang = $row['shopprod_lang'] !== '' && preg_match('/^[a-z]{2,3}(?:-[a-z0-9]+)?$/', $row['shopprod_lang']);
            echo ($valid_lang ? '<span class="me-2 fi fi-' . html($row['shopprod_lang']) . ' mt-1" data-bs-toggle="tooltip" title="' . html($row['shopprod_lang']) . '"></span>' : '<span class="me-2 fa-solid fa-globe mt-1" aria-hidden="true"></span>');
        }

        echo html_specialchars($row['order_number'])."&nbsp;</td>\n";
        echo '<td class="dir" width="13%">'.html_specialchars($row['order_fdate'])."</td>\n";
        echo '<td class="dir text-nowrap">';
        echo html_specialchars($row['order_firstname'].' '.$row['order_name'])."</td>\n";

        echo '<td class="dir listNumber" width="10%">'.html_specialchars( number_format( round($row['order_net'], 2) , 2, $BLM['dec_point'], $BLM['thousands_sep'] ) )."&nbsp;</td>\n";
        echo '<td class="dir listNumber" width="10%">'.html_specialchars( number_format( round($row['order_gross'], 2) , 2, $BLM['dec_point'], $BLM['thousands_sep'] ) )."&nbsp;</td>\n";
        $payby_key = 'shopprod_payby_'.$row['order_payment'];
        $payment_name = isset($BLM[$payby_key]) ? $BLM[$payby_key] : (empty($row['order_payment']) ? '-' : $row['order_payment']);
        echo '<td class="dir" width="10%">'.html_specialchars($payment_name)."&nbsp;&nbsp;</td>\n";

        echo '<td class="text-end text-nowrap" width="15%">';
        echo '<div class="btn-group btn-group-sm" role="group" aria-label="shop-order-actions-'.$row['order_id'].'">';
        echo '<a class="btn btn-sm btn-blue" href="'.$_controller_link.'&amp;show='.$row["order_id"].'" data-bs-toggle="tooltip" title="'.$BLM['order_edit'].'">';
        echo '<i class="fa-solid fa-pencil-alt fa-fw"></i>';
        echo '</a>'.LF;

        echo '<a class="btn btn-sm btn-blue" href="mailto:'.$row['order_email'].'?subject='.rawurlencode($BLM['shopprod_order_subject'].' #'.$row['order_number']).'" data-bs-toggle="tooltip" title="'.$BLM['shopprod_email_customer'].'">';
        echo '<i class="fa-solid fa-envelope fa-fw"></i>';
        echo '</a>';
        echo '</div>'.LF;

        echo '<a class="btn btn-sm btn-danger ms-1" href="'.$_controller_link.'&amp;delete='.$row["order_id"].'" data-bs-toggle="tooltip" title="'.$BL['be_cnt_delete'].': '.html($row['order_number']).'" data-confirm-type="danger" data-confirm-action="'.confirm_text($BL['be_cnt_delete']).'" data-confirm="'.confirm_text($BLM['delete_order'].$row['order_number']).'">';
        echo '<i class="fa-regular fa-trash-alt fa-fw"></i></a>';

        echo '</td>'.LF;
        echo '</tr>'.LF;
    }
}

?>
</table>
</div>
