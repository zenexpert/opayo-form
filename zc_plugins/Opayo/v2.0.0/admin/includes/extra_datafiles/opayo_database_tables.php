<?php
/**
 * Opayo by Elavon
 *
 * @package paymentMethod
 * @copyright Copyright 2003-2015 Zen Cart Development Team
 * @copyright Portions Copyright 2003 osCommerce
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: Author: Author: ZenExpert 2026-11-28 (refactored from Wilt New in v1.5.5) $
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!defined('DB_PREFIX')) {
    define('DB_PREFIX', '');
}
if (!defined('TABLE_OPAYO_TRANSACTION')) {
    define('TABLE_OPAYO_TRANSACTION', DB_PREFIX . 'opayo_transaction');
}


