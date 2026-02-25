<?php
/**
 * approvalmail - GLPI Plugin
 *
 * Plugin entry point. GLPI loads this file first to register metadata,
 * define constants, and declare plugin lifecycle functions.
 *
 * GLPI 11 Plugin API Reference:
 *   https://glpi-developer-documentation.rtfd.io/en/master/plugins/index.html
 *   https://glpi-developer-documentation.rtfd.io/en/master/plugins/plugin_structure.html
 */

// ── Plugin version constants ──────────────────────────────────────────────────
define('PLUGIN_APPROVALMAIL_VERSION', '1.0.0');

// Minimum and maximum GLPI versions this plugin supports
define('PLUGIN_APPROVALMAIL_MIN_GLPI', '11.0.0');
define('PLUGIN_APPROVALMAIL_MAX_GLPI', '11.99.99');

// Absolute path to this plugin's root directory (no trailing slash)
define('PLUGIN_APPROVALMAIL_DIR', __DIR__);

// Web-accessible base URL for this plugin (used to build Accept/Decline links)
// adjust if GLPI is not at the web root
define('PLUGIN_APPROVALMAIL_WEBDIR', Plugin::getWebDir('approvalmail'));

// ── Fixed recipient address ───────────────────────────────────────────────────
// Change this to the email address that should receive approval requests.
define('PLUGIN_APPROVALMAIL_RECIPIENT', 'approver@example.com');

// ── SMTP configuration ────────────────────────────────────────────────────────
define('PLUGIN_APPROVALMAIL_SMTP_HOST',     'smtp.example.com');
define('PLUGIN_APPROVALMAIL_SMTP_PORT',     587);
define('PLUGIN_APPROVALMAIL_SMTP_USER',     'user@example.com');
define('PLUGIN_APPROVALMAIL_SMTP_PASS',     'secret');
define('PLUGIN_APPROVALMAIL_SMTP_FROM',     'noreply@example.com');
define('PLUGIN_APPROVALMAIL_SMTP_FROM_NAME','GLPI Approval System');

// ─────────────────────────────────────────────────────────────────────────────

/**
 * plugin_version_approvalmail()
 *
 * Returns an array describing the plugin to GLPI.
 * Required by GLPI plugin API.
 *
 * @return array
 */
function plugin_version_approvalmail(): array
{
    return [
        'name'         => 'Approval Mail',
        'version'      => PLUGIN_APPROVALMAIL_VERSION,
        'author'       => 'Your Name',
        'license'      => 'GPL v2+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_APPROVALMAIL_MIN_GLPI,
                'max' => PLUGIN_APPROVALMAIL_MAX_GLPI,
            ],
        ],
    ];
}

/**
 * plugin_approvalmail_check_prerequisites()
 *
 * Called by GLPI before installing/enabling the plugin.
 * Return true if all prerequisites are met.
 *
 * @return bool
 */
function plugin_approvalmail_check_prerequisites(): bool
{
    // Require PHP 8.1+ (PHPMailer 6.x needs it)
    if (PHP_VERSION_ID < 80100) {
        echo 'This plugin requires PHP 8.1 or higher.';
        return false;
    }
    return true;
}

/**
 * plugin_approvalmail_check_config()
 *
 * Called by GLPI to verify the plugin is correctly configured.
 * Return true to allow activation.
 *
 * @param bool $verbose  If true, display messages to the user.
 * @return bool
 */
function plugin_approvalmail_check_config(bool $verbose = false): bool
{
    return true; // No extra config needed for this minimal example
}
