-- sql/install.sql
-- Runs when the plugin is installed from Setup > Plugins in GLPI.
-- Creates the table that stores every approval request submitted via the form.
--
-- GLPI database conventions:
--   https://glpi-developer-documentation.rtfd.io/en/master/plugins/database.html
--
-- Table name follows the pattern: glpi_plugin_<pluginname>_<objects>

CREATE TABLE IF NOT EXISTS `glpi_plugin_approvalmail_requests` (
    `id`               INT          UNSIGNED NOT NULL AUTO_INCREMENT,
    `requester_name`   VARCHAR(255) NOT NULL DEFAULT '',
    `requester_email`  VARCHAR(255) NOT NULL DEFAULT '',
    `subject`          VARCHAR(255) NOT NULL DEFAULT '',
    `description`      TEXT,
    -- status: 'pending' | 'accepted' | 'declined'
    `status`           VARCHAR(20)  NOT NULL DEFAULT 'pending',
    `date_creation`    DATETIME     DEFAULT NULL,
    `date_mod`         DATETIME     DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Approval requests submitted via the approvalmail plugin form'
