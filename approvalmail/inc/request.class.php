<?php
/**
 * inc/request.class.php – Database model for approval requests
 *
 * Extends CommonDBTM, the base class for all GLPI objects that have
 * a corresponding database table. This gives us add(), update(),
 * getFromDB(), delete() and other CRUD methods for free.
 *
 * CommonDBTM API reference:
 *   https://glpi-developer-documentation.rtfd.io/en/master/devapi/commondbtml.html
 *
 * Table: glpi_plugin_approvalmail_requests
 * Columns:
 *   id               INT  AUTO_INCREMENT PRIMARY KEY
 *   requester_name   VARCHAR(255)
 *   requester_email  VARCHAR(255)
 *   subject          VARCHAR(255)
 *   description      TEXT
 *   status           VARCHAR(20)   – 'pending' | 'accepted' | 'declined'
 *   date_creation    DATETIME
 *   date_mod         DATETIME
 */

/**
 * Class PluginApprovalmailRequest
 *
 * Naming convention: Plugin<Pluginname><Classname>
 * File convention:   inc/<classname>.class.php
 *
 * @see CommonDBTM
 */
class PluginApprovalmailRequest extends CommonDBTM
{
    // ── Status constants ──────────────────────────────────────────────────────

    /** Request has been submitted but not yet reviewed */
    const STATUS_PENDING  = 'pending';

    /** Approver clicked the Accept link */
    const STATUS_ACCEPTED = 'accepted';

    /** Approver clicked the Decline link */
    const STATUS_DECLINED = 'declined';

    // ── CommonDBTM configuration ──────────────────────────────────────────────

    /**
     * GLPI reads this property to derive the table name.
     * Convention: glpi_plugin_<pluginname>_<classname(plural)>
     * Result: glpi_plugin_approvalmail_requests
     *
     * @var string
     */
    public static $rightname = 'plugin_approvalmail_request';

    /**
     * getTable()
     *
     * Override the default table-name resolver to be explicit.
     * CommonDBTM would calculate the same name automatically but
     * being explicit avoids any edge-case issues.
     *
     * @return string
     */
    public static function getTable($classname = null): string
    {
        return 'glpi_plugin_approvalmail_requests';
    }

    // ── Helper methods ────────────────────────────────────────────────────────

    /**
     * getStatusLabel()
     *
     * Returns a human-readable label for a given status string.
     *
     * @param string $status  One of the STATUS_* constants.
     * @return string
     */
    public static function getStatusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_PENDING  => 'Pending',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_DECLINED => 'Declined',
            default               => 'Unknown',
        };
    }

    /**
     * getAllStatuses()
     *
     * Returns an associative array suitable for use in a <select> element.
     *
     * @return array<string, string>
     */
    public static function getAllStatuses(): array
    {
        return [
            self::STATUS_PENDING  => 'Pending',
            self::STATUS_ACCEPTED => 'Accepted',
            self::STATUS_DECLINED => 'Declined',
        ];
    }
}
