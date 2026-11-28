<?php
/**
 * Opayo by Elavon
 *
 * @package paymentMethod
 * @copyright Copyright 2003-2016 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @copyright Portions Copyright Nixak
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: Author: ZenExpert 2026-11-28 for Zen Cart 2.2.0+ (refactored from zcwilt  Wed Jan 6 17:26:51 2016 +0000 New in v1.5.5) $
 */
require_once __DIR__ . '/opayo/OpayoBasket.php';
require_once __DIR__ . '/opayo/OpayoCustomer.php';
require_once __DIR__ . '/opayo/OpayoUtil.php';
require_once __DIR__ . '/opayo/opayo_payment.php';

/**
 * Class opayo_form
 */
class opayo_form extends opayo_payment
{

    /**
     * @var array
     */
    protected $opayoResponse;
    public $form_action_url;
    public $sort_order;

    /**
     *
     */
    public function __construct()
    {
        $this->code = 'opayo_form';
        parent::__construct();
        $this->form_action_url = 'https://live.opayo.eu.elavon.com/gateway/service/vspform-register.vsp';

        $cipherMethods = function_exists('openssl_get_cipher_methods') ? openssl_get_cipher_methods() : array();
        $cipherMethods = array_map('strtolower', $cipherMethods);
        if (!function_exists('openssl_encrypt') || !in_array('aes-128-cbc', $cipherMethods, true)) {
            $opensslTitle = defined('MODULE_PAYMENT_OPAYO_FORM_OPENSSL_TITLE') ? MODULE_PAYMENT_OPAYO_FORM_OPENSSL_TITLE : ' (OpenSSL problem)';
            $opensslDescription = defined('MODULE_PAYMENT_OPAYO_FORM_OPENSSL_DESCRIPTION') ? MODULE_PAYMENT_OPAYO_FORM_OPENSSL_DESCRIPTION : ' The PHP OpenSSL extension is not available. Opayo by Elavon will be disabled at checkout.';
            $this->title .= '<span class="alert">' . $opensslTitle . '</span>';
            $this->description = '<span class="alert">' . $opensslDescription . '</span><br><br>' . $this->description;
            $this->enabled = false;
        }

        if (null === $this->sort_order) return false;

        if ($this->getModuleDefineValue('_TEST_STATUS') == 'test') {
            $this->form_action_url = 'https://sandbox.opayo.eu.elavon.com/gateway/service/vspform-register.vsp';
        }
    }

    /**
     * @return string
     */
    public function process_button()
    {
        $sid = zen_session_name() . '=' . zen_session_id();
        $formEntries = $this->buildStandardTransactionDetails();
        $formEntries['SuccessURL'] = str_replace('&amp;', '&', zen_href_link(FILENAME_CHECKOUT_PROCESS, $sid, 'SSL', false));
        $formEntries['FailureURL'] = str_replace('&amp;', '&', zen_href_link(FILENAME_CHECKOUT_PROCESS, $sid, 'SSL', false));
        $processButtonString = OpayoUtil::processCryptEntries($formEntries);

        $crypt = OpayoUtil::encryptAndEncode($processButtonString, $this->getModuleDefineValue('_PASSWORD'));

        $transaction_type = strtoupper((string)$this->getModuleDefineValue('_TXTYPE'));
        $this->errorLog(array(
            array('title' => 'Transaction Type', 'content' => $transaction_type),
            array('title' => 'Submit Data', 'content' => $processButtonString)
        ));

        $process_button_string = zen_draw_hidden_field('VPSProtocol', self::OPAYO_PROTOCOL_VERSION) .
            zen_draw_hidden_field('TxType', $transaction_type) .
            zen_draw_hidden_field('Vendor', $this->getModuleDefineValue('_VENDOR_NAME')) .
            zen_draw_hidden_field('ReferrerID', 'BB5F9F0D-8982-4203-AFD4-AF78017E4B92') .
            zen_draw_hidden_field('Crypt', $crypt);
        return $process_button_string;
    }

    /**
     *
     */
    public function before_process()
    {
        global $messageStack;
        $cryptValue = isset($_GET['crypt']) ? $_GET['crypt'] : '';
        $opayo_return_data = OpayoUtil::decodeAndDecrypt($cryptValue, $this->getModuleDefineValue('_PASSWORD'));
        $this->errorLog(array(
            array('title' => 'Response Data', 'content' => $opayo_return_data)
        ));
        $this->opayoResponse = OpayoUtil::getResponseTokens($opayo_return_data);

        $status = $this->opayoResponse['Status'] ?? '';
        if (in_array($status, array('OK', 'REGISTERED', 'AUTHENTICATED'))) {
            return;
        }
        $error_message = $this->getResponseErrorMessage($status);
        $statusDetail = isset($this->opayoResponse['StatusDetail']) ? $this->opayoResponse['StatusDetail'] : '';
        $payment_error_return = 'ERROR ' . sprintf($error_message, $statusDetail);
        $this->errorLog(array(
            array('title' => 'Response Values', 'content' => implode("\n", $this->opayoResponse))
        ));
        $messageStack->add_session('checkout_payment', $payment_error_return, 'error');
        zen_redirect(zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL', true, false));
    }

    /**
     * @param $zf_order_id
     */
    public function after_order_create($zf_order_id)
    {
        global $db;
        $transactionData = $this->opayoResponse;
        $opayoTransaction = array();
        $opayoTransaction[] = array('fieldName' => 'vpstxid', 'value' => $transactionData['VPSTxId'], 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'zen_order_id', 'value' => $zf_order_id, 'type' => 'integer');
        $opayoTransaction[] = array('fieldName' => 'api_type', 'value' => $this->code, 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'vendor_tx_code', 'value' => $transactionData['VendorTxCode'], 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'transaction_status', 'value' => $transactionData['Status'], 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'status_detail', 'value' => issetorArray($transactionData, 'StatusDetail', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'tx_auth_no', 'value' => issetorArray($transactionData, 'TxAuthNo', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'avs_cv2', 'value' => issetorArray($transactionData, 'AVSCV2', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'address_result', 'value' => issetorArray($transactionData, 'AddressResult', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'postcode_result', 'value' => issetorArray($transactionData, 'PostCodeResult', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'cv2_result', 'value' => issetorArray($transactionData, 'CV2Result', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'three_d_secure_status', 'value' => issetorArray($transactionData, '3DSecureStatus', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'cavv_result', 'value' => issetorArray($transactionData, 'CAVV', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'card_type', 'value' => issetorArray($transactionData, 'CardType', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'last_4_digits', 'value' => issetorArray($transactionData, 'Last4Digits', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'address_status', 'value' => issetorArray($transactionData, 'AddressStatus', ''), 'type' => 'string');
        $opayoTransaction[] = array('fieldName' => 'payer_status', 'value' => issetorArray($transactionData, 'PayerStatus', ''), 'type' => 'string');
        $db->perform(TABLE_OPAYO_TRANSACTION, $opayoTransaction);
    }
}
