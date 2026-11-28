# Opayo by Elavon for Zen Cart

**Platform:** Zen Cart 2.2.0 or later  
**PHP:** 8.2 or newer  
**Integration:** Opayo Form (Protocol 3.00)  

> **Disclaimer:** Please note that this plugin is installed and used at your own risk. If you are unsure of how to complete the installation procedure documented below, please seek support in the official Forum section (keep in mind Forums are public and work on voluntary basis) or contact me for paid assistance. ZenExpert takes no responsibility for problems related to the installation or use of this plugin.

Opayo by Elavon is an encapsulated Zen Cart payment module for the Opayo Form integration (previously Sage Pay Form). The customer is sent to the Opayo payment pages to enter card details, so the card number never touches your server. Version 2.0.0 replaces the removed PHP `mcrypt` extension with OpenSSL (AES-128-CBC) for PHP 8.2+ compatibility. It installs from `zc_plugins` through Plugin Manager with zero core file edits.

## Table of Contents
- [Requirements](#requirements)
- [Installation](#installation)
- [Upgrading from Sage Pay Form](#upgrading-from-sage-pay-form)
- [Configuration](#configuration)
- [Features & Usage](#features--usage)
  - [Checkout Flow](#checkout-flow)
  - [Admin Order Details](#admin-order-details)
  - [Sandbox Test Cards](#sandbox-test-cards)
  - [Debug Logging](#debug-logging)
- [Common Issues](#common-issues)
- [Sources and Credits](#sources-and-credits)
- [Contributing](#contributing)
- [License](#license)

## Requirements

*   **Zen Cart:** 2.2.0 or later. Encapsulated payment modules are not loaded on Zen Cart 2.0 or 2.1.
*   **PHP:** 8.2 or newer.
*   **OpenSSL:** PHP OpenSSL extension with the `aes-128-cbc` cipher (`mcrypt` is not used and does not need to be installed).
*   **Opayo Account:** An Opayo by Elavon vendor account with **Form** integration enabled. Direct and Server integrations are not supported by this module.
*   **Outbound HTTPS:** Not required from the store server for the payment itself. The browser posts the checkout form directly to Opayo, and Opayo returns the customer to your checkout.

## Installation

Use this section for a store that has never had the Sage Pay Form module installed. If you are replacing `sagepay_zc_form`, or a copy of this module that was uploaded into `includes/`, follow [Upgrading from Sage Pay Form](#upgrading-from-sage-pay-form) as well. The plugin installer performs that migration when you install it.

1. Back up the database.
2. Unzip the package and upload the `zc_plugins/Opayo` folder into your store's `zc_plugins` directory, so the manifest is at `zc_plugins/Opayo/v2.0.0/manifest.php`. Do not copy the module into `includes/` or `admin/includes/`.
3. Navigate to your Zen Cart Admin and go to **Plugins > Plugin Manager**.
4. Locate **Opayo by Elavon** and click **Install**. This registers the encapsulated plugin and renames any existing Sage Pay Form settings and the `sagepay_transaction` table.
5. Go to **Modules > Payment**. On a new store, select **Opayo by Elavon** and click **Install** to create the configuration keys and `opayo_transaction` table (prefixed with your `DB_PREFIX`).
6. If you were already taking Sage Pay payments, the module will already show as installed after step 4 because the old configuration keys were renamed. Do not click Install again.
7. Open the module settings and enter your **Opayo Vendor Name** and **Encryption Password** from MyOpayo. The encryption password is the Form integration password, not your MyOpayo login password. An upgraded store already has these values.
8. Leave **Transaction Mode** on `test` until a sandbox payment succeeds.
9. Place a test order using the [Sandbox Test Cards](#sandbox-test-cards).
10. When ready for live payments, switch **Transaction Mode** to `live` and replace the vendor name and encryption password with your live MyOpayo credentials. Sandbox and live credentials are not interchangeable.

### Plugin Directory Layout
Zen Cart reads these paths directly from `zc_plugins`; they are not copied into the store:

```text
zc_plugins/Opayo/v2.0.0/manifest.php
zc_plugins/Opayo/v2.0.0/Installer/ScriptedInstaller.php
zc_plugins/Opayo/v2.0.0/admin/includes/extra_datafiles/opayo_database_tables.php
zc_plugins/Opayo/v2.0.0/catalog/includes/extra_datafiles/opayo_database_tables.php
zc_plugins/Opayo/v2.0.0/catalog/includes/languages/english/modules/payment/lang.opayo_form.php
zc_plugins/Opayo/v2.0.0/catalog/includes/modules/payment/opayo_form.php
zc_plugins/Opayo/v2.0.0/catalog/includes/modules/payment/opayo/
```

> **Note:** Only an English language file is included. For another language, copy `lang.opayo_form.php` to `zc_plugins/Opayo/v2.0.0/catalog/includes/languages/OTHER/modules/payment/` and translate the strings. Do not place a copy in the store's `includes/languages` directory - the installer removes any copy found there because an encapsulated module must not also live in `includes/`.

### MyOpayo Account Notes
*   Form integration must be enabled on the vendor account.
*   Copy the vendor name and Form encryption password exactly (both are case sensitive).
*   If MyOpayo restricts transactions by IP address, allow the store server's outbound IP. Even though the customer's browser submits the form, any IP lock on the vendor account must still permit the integration.
*   Success and failure URLs are sent with each transaction and return to Zen Cart's `checkout_process` page over HTTPS. You do not need to hard-code them.
*   **Live gateway:** `https://live.opayo.eu.elavon.com/gateway/service/vspform-register.vsp`
*   **Sandbox gateway:** `https://sandbox.opayo.eu.elavon.com/gateway/service/vspform-register.vsp`

## Upgrading from Sage Pay Form

Version 2.0.0 uses a new module code (`opayo_form`) installed as an encapsulated plugin and does not reuse the old file names. Installing the plugin in Plugin Manager runs the migration automatically—no separate script is needed, and nothing is placed in the catalog root.

The migration does not delete rows and is safe to run more than once. Let Plugin Manager install the plugin **before** opening **Modules > Payment**; clicking Install there on top of an unmigrated Sage Pay configuration would create a duplicate set of keys.

### What Plugin Installation Changes

| Before | After |
| --- | --- |
| `MODULE_PAYMENT_SAGEPAY_ZC_FORM_*` configuration keys | Renamed to `MODULE_PAYMENT_OPAYO_FORM_*`. Titles and descriptions referencing Sage Pay are rewritten to Opayo. Existing values (including vendor name and encryption password) are preserved. |
| `sagepay_transaction` (with your `DB_PREFIX`) | Renamed to `opayo_transaction`. If both tables already exist, neither is renamed or dropped. |
| `api_type = sagepay_zc_form` | Updated to `api_type = opayo_form`. |
| Orders with `payment_module_code = sagepay_zc_form` | Updated to `payment_module_code = opayo_form` and `payment_method = Credit/Debit Card (Opayo by Elavon)`. |
| Old module files under `includes/`, `admin/includes/`, and `opayo_migrate.php` in catalog root | Deleted, including any previous non-encapsulated copy of Opayo. If a file cannot be deleted, installation stops and reports the exact path to remove. |

### Upgrade Steps
1. Back up the database. This step is not optional.
2. Upload `zc_plugins/Opayo` as described under [Installation](#installation). You do not need to remove the old Sage Pay files manually; the installer removes them using Zen Cart's active admin path.
3. In **Plugins > Plugin Manager**, install **Opayo by Elavon** and check the result. If an old file could not be deleted, remove the reported file manually and try again.
4. Go to **Modules > Payment**. **Opayo by Elavon** should already show as installed with your vendor name and encryption password carried over. Do not click Install again. Sage Pay Form should no longer be listed.
5. Open the settings and verify **Transaction Mode** (a store previously using the Sage Pay simulator/test server should stay on `test` until tested against the new sandbox URL) and confirm the encryption password matches MyOpayo.
6. Open an older card-paid order and confirm the Opayo transaction details still appear (VPSTxId, vendor transaction code, status, AVS/CV2, last four digits).
7. Place a test order before re-enabling a live store.

> **Note:** If an order is placed before the database rename finishes, the payment class still recognises a leftover `MODULE_PAYMENT_SAGEPAY_ZC_FORM_*` constant for that request. Installing through Plugin Manager is the path that actually rewrites the database—do not rely on that fallback.

### Partial or Repeated Runs
*   Re-running installation or upgrading only updates rows and keys still named Sage Pay; existing `OPAYO_FORM` settings are left untouched.
*   If both `sagepay_transaction` and `opayo_transaction` exist, the installer will not drop either table. Compare them manually before dropping anything. It still updates `api_type` on `opayo_transaction` and retags orders.
*   Removing the payment module under **Modules > Payment** deletes the configuration keys only; it does not drop `opayo_transaction`.
*   Uninstalling the plugin under Plugin Manager also removes the configuration keys if the payment module is installed, without dropping `opayo_transaction` or renaming keys back to Sage Pay.

## Configuration

Once installed, configure the module under **Modules > Payment > Opayo by Elavon**:

*   **Enable Opayo by Elavon:** Turns the payment method on or off at checkout.
*   **Opayo Vendor Name:** The vendor login name from MyOpayo (not the company name on your invoice).
*   **Encryption Password:** The Form integration encryption password (used as the AES key). If it does not match MyOpayo, Opayo rejects the transaction and the return crypt cannot be read.
*   **Vendor email address:** Address Opayo uses as `VendorEMail`. Leave blank to use the Zen Cart store owner address.
*   **Transaction Mode:** `test` posts to the sandbox gateway; `live` posts to the live gateway. In test mode, the module sends billing address `88` and postcode `412` so AVS matches sandbox rules. Real customer billing addresses are restored automatically in `live` mode.
*   **Transaction Type:** `Payment` captures immediately, `Deferred` authorises for later capture in MyOpayo, and `Authenticate` checks the card only. `Payment` is the usual choice.
*   **Transaction Currency:** `Default Currency` sends the store's default currency, or force `GBP`, `EUR`, or `USD`. Opayo Form accepts those three; select one explicitly if your store uses another default currency.
*   **Sort order of display:** Position in the checkout payment list (lower numbers appear first).
*   **Payment Zone:** Restrict the payment method to a specific zone, or leave available to all zones.
*   **Set Order Status:** Order status applied to successful orders (`0` uses the store default).
*   **AVS / 3D-Secure:** Leave both on **Default** to use your vendor account rules unless instructed otherwise by Opayo.
*   **Shopping basket:** Sends cart line items in the Opayo basket field (defaults to `true`).
*   **Send Email / Email Message:** Controls who receives Opayo confirmation emails (neither, vendor and customer, or vendor only). The optional message is included in successful customer emails (alphanumeric text only, up to 7500 characters).
*   **Debug Mode:** `Off`, `Log File`, or `Log and Email`. Turn off on a live store once testing is complete.

## Features & Usage

### Checkout Flow
At checkout, the module builds the Form registration fields (amount, currency, billing and delivery addresses, and optional basket) and encrypts them with AES-128-CBC using the encryption password as both the key and initialisation vector, as required by Opayo Form protocol 3.00.
*   The customer's browser posts `VPSProtocol` (`3.00`), `TxType`, `Vendor`, and `Crypt` directly to Opayo.
*   Opayo collects the card details (including 3D-Secure when required by your account rules) and returns the customer to `checkout_process` with an encrypted `crypt` response.
*   Responses with status `OK`, `REGISTERED`, or `AUTHENTICATED` complete the order; any other status redirects the customer back to the payment page with the corresponding error message.
*   Customers see **Credit/Debit Card (Opayo by Elavon)** as the payment method title in the catalog.

### Admin Order Details
On a successful payment, the module stores a record in `opayo_transaction` and displays the Opayo transaction ID, vendor transaction code, status, authorisation code, AVS/CV2 results, 3D-Secure status, card type, and last four digits on the admin order page.
*   Capture, void, and refund actions for `Deferred` or `Authenticate` transactions are managed in MyOpayo rather than Zen Cart.
*   **MyOpayo Live:** [https://live.opayo.eu.elavon.com/myopayo/login/auth](https://live.opayo.eu.elavon.com/myopayo/login/auth)
*   **MyOpayo Sandbox:** [https://sandbox.opayo.eu.elavon.com/myopayo/login/auth](https://sandbox.opayo.eu.elavon.com/myopayo/login/auth)

### Sandbox Test Cards
These test cards work only while **Transaction Mode** is set to `test`. Use any future expiry date; test mode automatically supplies the billing address values required for a sandbox AVS match.

| Card | Number |
| --- | --- |
| Visa | `4929000000006` |
| Mastercard | `5404000000000001` |
| Visa Debit / Delta | `4462000000000003` |
| Visa Electron | `4917300000000008` |
| American Express | `374200000000004` |
| JCB | `3569990000000009` |
| Diners | `36000000000008` |
| Solo | `6334900000000005` (issue 01) |
| UK Maestro | `5641820000000005` (issue 01) |

*   **Matching CV2:** `123`
*   **Matching Billing Address Number:** `88`
*   **Matching Billing Postcode:** `412`
*   **3D-Secure Password:** `password` (lower case)

### Debug Logging
When **Debug Mode** is set to **Log File**, every registration request and gateway return is logged to your Zen Cart logs directory (`DIR_FS_LOGS`, or the SQL cache directory if undefined) as `Opayo_Debug_<timestamp>`.
*   **Log and Email** additionally sends the log output to the store owner's email address.
*   Logs include transaction fields and the decrypted response (including customer name, email, and address), but never card numbers.
*   Always disable debug mode after testing and ensure old log files are not stored in a publicly accessible directory.

## Common Issues

*   **Module reports "OpenSSL problem" and will not enable:** The server lacks the PHP OpenSSL extension or the `aes-128-cbc` cipher. Ask your host to enable OpenSSL; installing `mcrypt` will not resolve this.
*   **Opayo returns `MALFORMED`, `INVALID`, or redirects immediately back to payment:** The encryption password does not match the Form password in MyOpayo, or the vendor name is incorrect. Sandbox and live passwords differ—re-copy them carefully (there is no extra salt or separate key).
*   **Payments hit the wrong gateway:** `test` mode always posts to `sandbox.opayo.eu.elavon.com` and `live` always posts to `live.opayo.eu.elavon.com`. Legacy Sage Pay hostnames are not used.
*   **AVS never matches in test mode:** Test mode automatically sends address `88` and postcode `412`. If you modified that behaviour, ensure those exact values are used in the sandbox.
*   **Currency is rejected:** Opayo Form on this integration supports `GBP`, `EUR`, and `USD`. Explicitly select one under **Transaction Currency** if your store default differs.
*   **Plugin Manager requires Zen Cart 2.2.0 or later:** Zen Cart 2.0 and 2.1 do not load encapsulated payment modules from `zc_plugins`. Upgrade Zen Cart first.
*   **Opayo does not appear under Modules > Payment:** The plugin has not been installed in Plugin Manager, or the folder path is not exactly `zc_plugins/Opayo/v2.0.0/`.
*   **Both Sage Pay and Opayo appear under Modules > Payment:** An old `includes/modules/payment/sagepay_zc_form.php` file remains on disk. Remove the file named in the installer error and reinstall the plugin.
*   **Duplicate settings created with default `testvendor` password:** **Modules > Payment > Install** was clicked before Plugin Manager renamed the Sage Pay keys. Restore your database backup, then install via Plugin Manager first. Do not remove the payment module after keys are renamed, as removing it deletes them.
*   **Both transaction tables exist:** A previous attempt created `opayo_transaction` while `sagepay_transaction` still existed. The installer will not guess which to keep—compare both tables manually before dropping either.
*   **Old order no longer displays card results:** The order's `payment_module_code` is still `sagepay_zc_form` or `api_type` was not updated. Install the plugin again only if Plugin Manager shows it as not installed. Do not uninstall the plugin unnecessarily, as uninstalling removes the Opayo configuration keys.

## Sources and Credits
*   PHP 8.2 encapsulated rebuild of the Zen Cart Sage Pay Form payment module (Zen Cart Development Team, with portions by Nixak).
*   Follows the Opayo / Sage Pay Form Integration and Protocol Guidelines (protocol 3.00) using OpenSSL AES-128-CBC with PKCS#7 padding.
*   External PHP libraries used in this plugin: none.

## Contributing
Found a bug? Feel free to submit an issue or pull request.

## License
GNU Public License V2.0
