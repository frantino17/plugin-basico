-- sql/uninstall.sql
-- Runs when the plugin is uninstalled from Setup > Plugins in GLPI.
-- Permanently drops the table created by install.sql.

DROP TABLE IF EXISTS `glpi_plugin_approvalmail_requests`
