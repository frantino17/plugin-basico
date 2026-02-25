<?php
/**
 * hook.php – Plugin lifecycle hooks for approvalmail
 *
 * GLPI calls these functions during installation, uninstallation,
 * and when registering hooks for runtime events.
 *
 * Hook API reference:
 *   https://glpi-developer-documentation.rtfd.io/en/master/plugins/hooks.html
 *   https://glpi-developer-documentation.rtfd.io/en/master/plugins/database.html
 */

/**
 * plugin_approvalmail_install()
 *
 * Runs when the plugin is installed from Setup > Plugins.
 * Creates the database table that stores approval requests.
 *
 * @return bool  true on success
 */
function plugin_approvalmail_install(): bool
{
    /** @var \DBmysql $DB */
    global $DB;

    $sql_file = PLUGIN_APPROVALMAIL_DIR . '/sql/install.sql';

    if (!file_exists($sql_file)) {
        return false;
    }

    // Read and execute each statement in the SQL file
    $sql = file_get_contents($sql_file);

    // Split on semicolons so we can execute each statement separately
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        fn(string $s) => $s !== ''
    );

    foreach ($statements as $statement) {
        $DB->doQuery($statement);
    }

    return true;
}

/**
 * plugin_approvalmail_uninstall()
 *
 * Runs when the plugin is uninstalled from Setup > Plugins.
 * Drops the database table created during installation.
 *
 * @return bool  true on success
 */
function plugin_approvalmail_uninstall(): bool
{
    /** @var \DBmysql $DB */
    global $DB;

    $sql_file = PLUGIN_APPROVALMAIL_DIR . '/sql/uninstall.sql';

    if (!file_exists($sql_file)) {
        return false;
    }

    $sql = file_get_contents($sql_file);

    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        fn(string $s) => $s !== ''
    );

    foreach ($statements as $statement) {
        $DB->doQuery($statement);
    }

    return true;
}
