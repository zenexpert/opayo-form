<?php
/**
 * Opayo by Elavon
 *
 * @package paymentMethod
 * @copyright Copyright 2003-2016 Zen Cart Development Team
 * @copyright Portions Copyright Nixak
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: Author: ZenExpert 2026-11-28 (refactored from zcwilt  Fri Jan 1 14:43:31 2016 +0000 New in v1.5.5) $
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
// EOF: File protection

// Only output the Opayo Transaction information if it was recorded for this order!
if (isset($opayo_form_transaction_info->fields)) {

// Strip slashes in case they were added to handle apostrophes:
    foreach ($opayo_form_transaction_info->fields as $key => $value) {
        $opayo_form_transaction_info->fields[$key] = stripslashes((string)$value);
    }

// Display all Opayo Form status fields (in admin Orders page):
    $output = '<td><table>' . "\n";
    $output .= '<tr style="background-color : #cccccc; border-style : dotted;">' . "\n";
    $output .= '<td valign="top"><table>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_TRANSACTION_ID . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['vpstxid'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_VENDOR_TRANSACTION_CODE . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['vendor_tx_code'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_TEXT_STATUS . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= ($opayo_form_transaction_info->fields['transaction_status'] ?? '') . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_STATUS_DETAIL . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['status_detail'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_TX_AUTH_NO . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['tx_auth_no'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_AVSCV2 . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['avs_cv2'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_ADDRESS_RESULT . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['address_result'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_POSTCODE_RESULT . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['postcode_result'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_CV2_RESULT . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['cv2_result'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_3D_SECURE_STATUS . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['three_d_secure_status'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_CAVV_RESULT . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['cavv_result'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_CARD_TYPE . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['card_type'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_LAST_4_CARD_DIGITS . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['last_4_digits'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_PAYPAL_ADDRESS_STATUS . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['address_status'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '<tr><td class="main">' . "\n";
    $output .= MODULE_PAYMENT_OPAYO_FORM_PAYPAL_PAYER_STATUS . "\n";
    $output .= '</td><td class="main">' . "\n";
    $output .= $opayo_form_transaction_info->fields['payer_status'] . "\n";
    $output .= '</td></tr>' . "\n";

    $output .= '</table></td>' . "\n";

    $output .= '</tr>' . "\n";
    $output .= '</table></td>' . "\n";
}

