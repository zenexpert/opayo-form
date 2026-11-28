<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        if ($this->zcVersionSupported() === false) {
            return false;
        }
        if ($this->purgeOldFiles() === false) {
            return false;
        }
        if ($this->migrateLegacyInstallation() === false) {
            return false;
        }
        parent::executeInstall();
        return true;
    }

    protected function executeUpgrade($oldVersion)
    {
        if ($this->migrateLegacyInstallation() === false) {
            return false;
        }
        parent::executeUpgrade($oldVersion);
        return true;
    }

    protected function executeUninstall()
    {
        $status = function_exists('zen_config')
            ? zen_config('MODULE_PAYMENT_OPAYO_FORM_STATUS')
            : (defined('MODULE_PAYMENT_OPAYO_FORM_STATUS') ? constant('MODULE_PAYMENT_OPAYO_FORM_STATUS') : null);
        if ($status !== null) {
            require_once $this->pluginDir . '/catalog/includes/modules/payment/opayo_form.php';
            $module = new opayo_form();
            $module->remove();
        }
        parent::executeUninstall();
        return true;
    }

    /**
     * Encapsulated payment modules are not loaded by Zen Cart 2.1.0 and earlier.
     */
    protected function zcVersionSupported(): bool
    {
        if (!function_exists('zen_get_zcversion') || version_compare(zen_get_zcversion(), '2.1.0', '<=')) {
            $this->errorContainer->addError(0, ERROR_UNSUPPORTED_ZC_VERSION, false, ERROR_UNSUPPORTED_ZC_VERSION);
            return false;
        }
        return true;
    }

    /**
     * Rename a previous Sage Pay Form (or drop-in Opayo) install.
     * Configuration values, including the encryption password, are kept.
     * Nothing is deleted. Safe to run more than once.
     */
    protected function migrateLegacyInstallation(): bool
    {
        $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
        $configTable = defined('TABLE_CONFIGURATION') ? TABLE_CONFIGURATION : $prefix . 'configuration';
        $ordersTable = defined('TABLE_ORDERS') ? TABLE_ORDERS : $prefix . 'orders';
        $legacyTable = $prefix . 'sagepay_transaction';
        $opayoTable = $prefix . 'opayo_transaction';

        $configLike = $this->likeLiteral('MODULE_PAYMENT_SAGEPAY_ZC_FORM') . '%';
        $alreadyOpayo = $this->dbConn->Execute(
            "SELECT configuration_key FROM " . $this->ident($configTable) . " WHERE configuration_key = 'MODULE_PAYMENT_OPAYO_FORM_STATUS' LIMIT 1"
        );
        if (!is_object($alreadyOpayo) || $alreadyOpayo->EOF) {
            $renamed = $this->executeInstallerSql(
                "UPDATE " . $this->ident($configTable) . "
                 SET configuration_key = REPLACE(configuration_key, 'MODULE_PAYMENT_SAGEPAY_ZC_FORM_', 'MODULE_PAYMENT_OPAYO_FORM_'),
                     configuration_title = REPLACE(REPLACE(REPLACE(REPLACE(configuration_title, 'SagePay', 'Opayo'), 'Sagepay', 'Opayo'), 'Sage Pay', 'Opayo'), 'Opayo Form', 'Opayo by Elavon'),
                     configuration_description = REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(configuration_description, 'Sage Pay Go', 'Opayo'), 'SagePay', 'Opayo'), 'Sagepay', 'Opayo'), 'Sage Pay', 'Opayo'), 'Opayo Form', 'Opayo by Elavon')
                 WHERE configuration_key LIKE '" . $configLike . "'"
            );
            if ($renamed === false) {
                return false;
            }
        }

        $legacyExists = $this->tableExists($legacyTable);
        $opayoExists = $this->tableExists($opayoTable);
        if ($legacyExists && !$opayoExists) {
            if ($this->executeInstallerSql("RENAME TABLE " . $this->ident($legacyTable) . " TO " . $this->ident($opayoTable)) === false) {
                return false;
            }
            $opayoExists = true;
            $legacyExists = false;
        }

        $apiTable = $opayoExists ? $opayoTable : ($legacyExists ? $legacyTable : '');
        if ($apiTable !== '' && $this->columnExists($apiTable, 'api_type')) {
            if ($this->executeInstallerSql(
                "UPDATE " . $this->ident($apiTable) . " SET api_type = 'opayo_form' WHERE api_type = 'sagepay_zc_form'"
            ) === false) {
                return false;
            }
        }

        if ($this->columnExists($ordersTable, 'payment_module_code')) {
            if ($this->executeInstallerSql(
                "UPDATE " . $this->ident($ordersTable) . "
                 SET payment_module_code = 'opayo_form',
                     payment_method = 'Credit/Debit Card (Opayo by Elavon)'
                 WHERE payment_module_code = 'sagepay_zc_form'"
            ) === false) {
                return false;
            }
        }

        return true;
    }

    protected function tableExists(string $table): bool
    {
        $result = $this->dbConn->Execute("SHOW TABLES LIKE '" . $this->likeLiteral($table) . "'");
        return is_object($result) && $result->RecordCount() > 0;
    }

    protected function columnExists(string $table, string $column): bool
    {
        if (!$this->tableExists($table)) {
            return false;
        }
        $result = $this->dbConn->Execute(
            "SHOW COLUMNS FROM " . $this->ident($table) . " LIKE '" . $this->likeLiteral($column) . "'"
        );
        return is_object($result) && $result->RecordCount() > 0;
    }

    protected function ident(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }

    /**
     * SHOW / LIKE treat _ and % as wildcards.
     */
    protected function likeLiteral(string $value): string
    {
        return str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $value);
    }

    protected function purgeOldFiles(): bool
    {
        $errorOccurred = false;

        $adminFiles = [
            'includes/extra_datafiles/' => [
                'sagepay_database_tables.php',
                'opayo_database_tables.php',
            ],
        ];
        if ($this->purgeFileList(DIR_FS_ADMIN, $adminFiles) === false) {
            $errorOccurred = true;
        }

        $catalogFiles = [
            '' => [
                'opayo_migrate.php',
            ],
            'includes/extra_datafiles/' => [
                'sagepay_database_tables.php',
                'opayo_database_tables.php',
            ],
            'includes/modules/payment/' => [
                'sagepay_zc_form.php',
                'opayo_form.php',
                'sagepay_zc/*.*',
                'opayo/*.*',
            ],
        ];
        if ($this->purgeFileList(DIR_FS_CATALOG, $catalogFiles) === false) {
            $errorOccurred = true;
        }

        $languageRoot = DIR_FS_CATALOG . 'includes/languages/';
        if (is_dir($languageRoot)) {
            foreach (scandir($languageRoot) as $language) {
                if ($language === '.' || $language === '..') {
                    continue;
                }
                $paymentLang = 'includes/languages/' . $language . '/modules/payment/';
                if ($this->purgeFileList(DIR_FS_CATALOG, [
                    $paymentLang => [
                        'lang.sagepay_zc_form.php',
                        'lang.opayo_form.php',
                        'sagepay_zc_form.php',
                        'opayo_form.php',
                    ],
                ]) === false) {
                    $errorOccurred = true;
                }
            }
        }

        return !$errorOccurred;
    }

    protected function purgeFileList(string $root, array $filesToCheck): bool
    {
        $errorOccurred = false;
        foreach ($filesToCheck as $dir => $files) {
            $currentDir = $root . $dir;
            foreach ($files as $nextFile) {
                $currentFile = $currentDir . $nextFile;
                if (str_ends_with($currentFile, '*.*')) {
                    if ($this->removeDirectoryAndFiles(substr($currentFile, 0, -4)) === false) {
                        $errorOccurred = true;
                    }
                    continue;
                }
                if (!file_exists($currentFile)) {
                    continue;
                }
                unlink($currentFile);
                if (file_exists($currentFile)) {
                    $errorOccurred = true;
                    $this->errorContainer->addError(
                        0,
                        sprintf(ERROR_UNABLE_TO_DELETE_FILE, $currentFile),
                        false,
                        sprintf(ERROR_UNABLE_TO_DELETE_FILE, str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $currentFile))
                    );
                }
            }
        }
        return !$errorOccurred;
    }

    protected function removeDirectoryAndFiles(string $dirName): bool
    {
        $errorOccurred = false;
        if ($dirName === '.' || $dirName === '..' || !is_dir($dirName)) {
            return true;
        }

        $dirFiles = scandir($dirName);
        foreach ($dirFiles as $nextFile) {
            if ($nextFile === '.' || $nextFile === '..') {
                continue;
            }
            $nextEntry = $dirName . '/' . $nextFile;
            if (is_file($nextEntry)) {
                unlink($nextEntry);
                if (file_exists($nextEntry)) {
                    $errorOccurred = true;
                    $this->errorContainer->addError(
                        0,
                        sprintf(ERROR_UNABLE_TO_DELETE_FILE, $nextEntry),
                        false,
                        sprintf(ERROR_UNABLE_TO_DELETE_FILE, str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $nextEntry))
                    );
                }
            } elseif ($this->removeDirectoryAndFiles($nextEntry) === false) {
                $errorOccurred = true;
            }
        }

        if (is_dir($dirName)) {
            rmdir($dirName);
            if (is_dir($dirName)) {
                $errorOccurred = true;
                $this->errorContainer->addError(
                    0,
                    sprintf(ERROR_UNABLE_TO_REMOVE_DIR, $dirName),
                    false,
                    sprintf(ERROR_UNABLE_TO_REMOVE_DIR, str_replace([DIR_FS_ADMIN, DIR_FS_CATALOG], ['[admin_directory]/', ''], $dirName))
                );
            }
        }

        return !$errorOccurred;
    }
}
