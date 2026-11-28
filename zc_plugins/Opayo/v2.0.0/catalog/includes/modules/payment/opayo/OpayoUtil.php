<?php
/**
 * Opayo by Elavon
 *
 * @package paymentMethod
 * @copyright Copyright 2003-2016 Zen Cart Development Team
 * @copyright portions (c) 2013, Opayo Europe Ltd.
 * @copyright Portions Copyright Nixak
 * @license http://www.zen-cart.com/license/2_0.txt GNU Public License V2.0
 * @version $Id: Author: ZenExpert 2026-11-28 (refactored from zcwilt  Fri Jan 1 14:43:31 2016 +0000 New in v1.5.5) $
 */

/**
 * Class OpayoUtil
 */
class OpayoUtil
{
    /**
     * @param $url
     * @param $data
     * @param int $ttl
     * @param string $caCertPath
     * @return array
     */
    static public function requestPost($url, $data, $ttl = 30, $caCertPath = '')
    {
        set_time_limit(60);
        $output = array();
        $curlSession = curl_init();

        curl_setopt($curlSession, CURLOPT_URL, $url);
        curl_setopt($curlSession, CURLOPT_HEADER, 0);
        curl_setopt($curlSession, CURLOPT_POST, 1);
        curl_setopt($curlSession, CURLOPT_POSTFIELDS, OpayoUtil::arrayToQueryString($data, '&', true));
        curl_setopt($curlSession, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curlSession, CURLOPT_TIMEOUT, $ttl);
        curl_setopt($curlSession, CURLOPT_SSL_VERIFYHOST, 2);

        if (!empty($caCertPath)) {
            curl_setopt($curlSession, CURLOPT_SSL_VERIFYPEER, 1);
            curl_setopt($curlSession, CURLOPT_CAINFO, $caCertPath);
        } else {
            curl_setopt($curlSession, CURLOPT_SSL_VERIFYPEER, 0);
        }

        $rawresponse = curl_exec($curlSession);

        if (curl_errno($curlSession) == 35) {
          curl_setopt($curlSession, CURLOPT_SSLVERSION, 6);
          $rawresponse = curl_exec($curlSession);
        }

        if (curl_getinfo($curlSession, CURLINFO_HTTP_CODE) !== 200) {
            $output['Status'] = "FAIL";
            $output['StatusDetails'] = "Server Response: " . curl_getinfo($curlSession, CURLINFO_HTTP_CODE);
            $output['Response'] = $rawresponse;

            return $output;
        }
        if (curl_error($curlSession)) {
            $output['Status'] = "FAIL";
            $output['StatusDetail'] = curl_error($curlSession);
            $output['Response'] = $rawresponse;
            return $output;
        }
        curl_close($curlSession);
        $response = OpayoUtil::queryStringToArray($rawresponse, "\r\n");
        return array_merge($output, $response);
    }

    /**
     * @return array
     */
    public static function getUsStateCodes()
    {
        $usStateCodes = array(
            'Alabama' => 'AL',
            'Alaska' => 'AK',
            'American Samoa' => 'AS',
            'Arizona' => 'AZ',
            'Arkansas' => 'AR',
            'Armed Forces Africa' => 'AF',
            'Armed Forces Americas' => 'AA',
            'Armed Forces Canada' => 'AC',
            'Armed Forces Europe' => 'AE',
            'Armed Forces Middle East' => 'AM',
            'Armed Forces Pacific' => 'AP',
            'California' => 'CA',
            'Colorado' => 'CO',
            'Connecticut' => 'CT',
            'Delaware' => 'DE',
            'District of Columbia' => 'DC',
            'Federated States Of Micronesia' => 'FM',
            'Florida' => 'FL',
            'Georgia' => 'GA',
            'Guam' => 'GU',
            'Hawaii' => 'HI',
            'Idaho' => 'ID',
            'Illinois' => 'IL',
            'Indiana' => 'IN',
            'Iowa' => 'IA',
            'Kansas' => 'KS',
            'Kentucky' => 'KY',
            'Louisiana' => 'LA',
            'Maine' => 'ME',
            'Marshall Islands' => 'MH',
            'Maryland' => 'MD',
            'Massachusetts' => 'MA',
            'Michigan' => 'MI',
            'Minnesota' => 'MN',
            'Mississippi' => 'MS',
            'Missouri' => 'MO',
            'Montana' => 'MT',
            'Nebraska' => 'NE',
            'Nevada' => 'NV',
            'New Hampshire' => 'NH',
            'New Jersey' => 'NJ',
            'New Mexico' => 'NM',
            'New York' => 'NY',
            'North Carolina' => 'NC',
            'North Dakota' => 'ND',
            'Northern Mariana Islands' => 'MP',
            'Ohio' => 'OH',
            'Oklahoma' => 'OK',
            'Oregon' => 'OR',
            'Pennsylvania' => 'PA',
            'Puerto Rico' => 'PR',
            'Rhode Island' => 'RI',
            'South Carolina' => 'SC',
            'South Dakota' => 'SD',
            'Tennessee' => 'TN',
            'Texas' => 'TX',
            'Utah' => 'UT',
            'Vermont' => 'VT',
            'Virgin Islands' => 'VI',
            'Virginia' => 'VA',
            'Washington' => 'WA',
            'West Virginia' => 'WV',
            'Wisconsin' => 'WI',
            'Wyoming' => 'WY'
        );
        return $usStateCodes;
    }

    /**
     * Encrypt a Form crypt string.
     *
     * Protocol A1.1: AES (128-bit block) in CBC mode with PKCS#5 padding,
     * using the encryption password as both the key and the IV, then
     * uppercase hex with a leading '@'.
     *
     * OpenSSL applies PKCS#7 padding itself (identical to PKCS#5 for a
     * 16-byte block). Do not pad the plaintext before calling this.
     *
     * @param string $strIn
     * @param string $strEncryptionPassword
     * @return string
     */
    public static function encryptAndEncode($strIn, $strEncryptionPassword)
    {
        list($cipher, $key, $iv) = self::cipherKeyAndIv($strEncryptionPassword);
        $strCrypt = openssl_encrypt((string)$strIn, $cipher, $key, OPENSSL_RAW_DATA, $iv);
        if ($strCrypt === false) {
            return '';
        }
        return '@' . strtoupper(bin2hex($strCrypt));
    }

    /**
     * PKCS#5 / PKCS#7 padding. Kept for callers that pad themselves.
     * encryptAndEncode() does not use this; OpenSSL pads the plaintext.
     *
     * @param string $input
     * @return string
     */
    public static function addPKCS5Padding($input)
    {
        $blocksize = 16;
        $padding = '';
        $padlength = $blocksize - (strlen($input) % $blocksize);
        for ($i = 1; $i <= $padlength; $i++) {
            $padding .= chr($padlength);
        }
        return $input . $padding;
    }

    /**
     * Decrypt a Form crypt string. Accepts the '@' prefix and either hex case.
     * Returns an empty string when the value cannot be decrypted.
     *
     * @param string $strIn
     * @param string $strEncryptionPassword
     * @return string
     */
    public static function decodeAndDecrypt($strIn, $strEncryptionPassword)
    {
        $strIn = rawurldecode(trim((string)$strIn));
        if ($strIn === '') {
            return '';
        }
        if ($strIn[0] === '@') {
            $strIn = substr($strIn, 1);
        }
        if ($strIn === '' || (strlen($strIn) % 2) !== 0 || !ctype_xdigit($strIn)) {
            return '';
        }
        $binary = hex2bin($strIn);
        if ($binary === false) {
            return '';
        }
        list($cipher, $key, $iv) = self::cipherKeyAndIv($strEncryptionPassword);
        $plain = openssl_decrypt($binary, $cipher, $key, OPENSSL_RAW_DATA, $iv);
        if ($plain === false) {
            return '';
        }
        return $plain;
    }

    /**
     * Map the Opayo encryption password onto an OpenSSL cipher, key and IV.
     *
     * A Form password is 16 bytes, used as both the AES-128 key and the IV.
     * 24- and 32-byte passwords are accepted as AES-192 / AES-256 with the
     * first block used as the IV. Shorter passwords are NUL-padded to 16 bytes,
     * which is what mcrypt did before PHP 7.1.
     *
     * @param string $password
     * @return array
     */
    private static function cipherKeyAndIv($password)
    {
        $password = (string)$password;
        $length = strlen($password);
        if ($length === 24) {
            return array('AES-192-CBC', $password, substr($password, 0, 16));
        }
        if ($length === 32) {
            return array('AES-256-CBC', $password, substr($password, 0, 16));
        }
        if ($length === 16) {
            return array('AES-128-CBC', $password, $password);
        }
        if ($length < 16) {
            $password = str_pad($password, 16, "\0");
        } else {
            $password = substr($password, 0, 16);
        }
        return array('AES-128-CBC', $password, $password);
    }

    /**
     * @param $cryptEntries
     * @return string
     */
    public static function processCryptEntries($cryptEntries)
    {
        $plain = '';
        foreach ($cryptEntries as $key => $value) {
            $plain .= $key . '=' . (string)$value . '&';
        }
        $plain = rtrim($plain, "&");
        return $plain;
    }

    /**
     * @param $query_string
     * @return array
     */
    public static function getResponseTokens($query_string)
    {
        $result = array();
        if(!empty($query_string)) parse_str($query_string, $result);
        return $result;
    }

    /**
     * @param array $data
     * @param string $delimiter
     * @param bool|false $urlencoded
     * @return string
     */
    static public function arrayToQueryString(array $data, $delimiter = '&', $urlencoded = false)
    {
        $queryString = '';
        $delimiterLength = strlen($delimiter);

        // Parse each value pairs and concate to query string
        foreach ($data as $name => $value) {
            // Apply urlencode if it is required
            if ($urlencoded) {
                $value = urlencode($value);
            }
            $queryString .= $name . '=' . $value . $delimiter;
        }

        // remove the last delimiter
        return substr($queryString, 0, -1 * $delimiterLength);
    }

    /**
     * @param $data
     * @param string $delimeter
     * @return array
     */
    static public function queryStringToArray($data, $delimeter = "&")
    {
        // Explode query by delimiter
        $pairs = explode($delimeter, $data);
        $queryArray = array();

        // Explode pairs by "="
        foreach ($pairs as $pair) {
            $keyValue = explode('=', $pair);

            // Use first value as key
            $key = array_shift($keyValue);

            // Implode others as value for $key
            $queryArray[$key] = implode('=', $keyValue);
        }
        return $queryArray;
    }
}
