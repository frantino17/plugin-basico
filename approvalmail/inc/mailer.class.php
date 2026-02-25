<?php
/**
 * inc/mailer.class.php – PHPMailer wrapper for approvalmail plugin
 *
 * This class loads the bundled PHPMailer library and provides a single
 * method for sending the approval-request email.
 *
 * PHPMailer is embedded inside the plugin under lib/PHPMailer/src/
 * so the plugin has no external Composer dependency.
 *
 * PHPMailer documentation: https://github.com/PHPMailer/PHPMailer
 * GLPI class naming convention (inc/*.class.php):
 *   https://glpi-developer-documentation.rtfd.io/en/master/plugins/plugin_structure.html
 */

// Manually require PHPMailer source files (no Composer needed)
require_once PLUGIN_APPROVALMAIL_DIR . '/lib/PHPMailer/src/Exception.php';
require_once PLUGIN_APPROVALMAIL_DIR . '/lib/PHPMailer/src/PHPMailer.php';
require_once PLUGIN_APPROVALMAIL_DIR . '/lib/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Class PluginApprovalmailMailer
 *
 * Wraps PHPMailer with the SMTP settings defined in setup.php.
 * GLPI autoloader expects plugin classes to follow the naming pattern:
 *   Plugin<Pluginname><Classname>  →  stored in inc/<classname>.class.php
 */
class PluginApprovalmailMailer
{
    /**
     * Send an approval-request email.
     *
     * @param string $to_address      Recipient email address (the approver)
     * @param string $requester_name  Name of the person who submitted the form
     * @param string $requester_email Email of the requester (for Reply-To)
     * @param string $subject         Request subject
     * @param string $description     Request description
     * @param string $accept_url      Full URL the approver clicks to accept
     * @param string $decline_url     Full URL the approver clicks to decline
     *
     * @return bool  true if the email was accepted by the SMTP server
     */
    public function sendApprovalRequest(
        string $to_address,
        string $requester_name,
        string $requester_email,
        string $subject,
        string $description,
        string $accept_url,
        string $decline_url
    ): bool {

        $mail = new PHPMailer(true); // true = enable exceptions

        try {
            // ── SMTP transport ────────────────────────────────────────────────
            $mail->isSMTP();
            $mail->Host       = PLUGIN_APPROVALMAIL_SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = PLUGIN_APPROVALMAIL_SMTP_USER;
            $mail->Password   = PLUGIN_APPROVALMAIL_SMTP_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // 'tls'
            $mail->Port       = PLUGIN_APPROVALMAIL_SMTP_PORT;

            // ── Addresses ─────────────────────────────────────────────────────
            $mail->setFrom(
                PLUGIN_APPROVALMAIL_SMTP_FROM,
                PLUGIN_APPROVALMAIL_SMTP_FROM_NAME
            );
            $mail->addAddress($to_address);
            $mail->addReplyTo($requester_email, $requester_name);

            // ── Content ───────────────────────────────────────────────────────
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = '[Approval Request] ' . $subject;
            $mail->Body    = $this->buildHtmlBody(
                $requester_name,
                $requester_email,
                $subject,
                $description,
                $accept_url,
                $decline_url
            );
            // Plain-text fallback for clients that don't render HTML
            $mail->AltBody = $this->buildTextBody(
                $requester_name,
                $requester_email,
                $subject,
                $description,
                $accept_url,
                $decline_url
            );

            $mail->send();
            return true;

        } catch (PHPMailerException $e) {
            // Log the error using GLPI's built-in logger so it appears in
            // GLPI's log files without crashing the page.
            // Toolbox::logError() is available since GLPI 9.x.
            Toolbox::logError('[approvalmail] PHPMailer error: ' . $e->getMessage());
            return false;
        }
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Build the HTML email body.
     */
    private function buildHtmlBody(
        string $name,
        string $email,
        string $subject,
        string $description,
        string $accept_url,
        string $decline_url
    ): string {
        // Escape all dynamic values before inserting into HTML
        $name        = htmlspecialchars($name,        ENT_QUOTES, 'UTF-8');
        $email       = htmlspecialchars($email,       ENT_QUOTES, 'UTF-8');
        $subject     = htmlspecialchars($subject,     ENT_QUOTES, 'UTF-8');
        $description = nl2br(htmlspecialchars($description, ENT_QUOTES, 'UTF-8'));
        $accept_url  = htmlspecialchars($accept_url,  ENT_QUOTES, 'UTF-8');
        $decline_url = htmlspecialchars($decline_url, ENT_QUOTES, 'UTF-8');

        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head><meta charset="UTF-8"><title>Approval Request</title></head>
        <body style="font-family:Arial,sans-serif;color:#333;max-width:600px;margin:auto;padding:20px">

            <h2 style="color:#0056b3">New Approval Request</h2>

            <table style="width:100%;border-collapse:collapse;margin-bottom:20px">
                <tr>
                    <td style="padding:8px;background:#f5f5f5;font-weight:bold;width:30%">From</td>
                    <td style="padding:8px">{$name} &lt;{$email}&gt;</td>
                </tr>
                <tr>
                    <td style="padding:8px;background:#f5f5f5;font-weight:bold">Subject</td>
                    <td style="padding:8px">{$subject}</td>
                </tr>
                <tr>
                    <td style="padding:8px;background:#f5f5f5;font-weight:bold;vertical-align:top">Description</td>
                    <td style="padding:8px">{$description}</td>
                </tr>
            </table>

            <p style="margin-bottom:30px">Please review the request above and choose an action:</p>

            <table style="width:100%">
                <tr>
                    <td style="text-align:center;padding:10px">
                        <a href="{$accept_url}"
                           style="background:#28a745;color:#fff;padding:14px 28px;
                                  text-decoration:none;border-radius:4px;font-size:16px;
                                  display:inline-block">
                            ✅ Accept
                        </a>
                    </td>
                    <td style="text-align:center;padding:10px">
                        <a href="{$decline_url}"
                           style="background:#dc3545;color:#fff;padding:14px 28px;
                                  text-decoration:none;border-radius:4px;font-size:16px;
                                  display:inline-block">
                            ❌ Decline
                        </a>
                    </td>
                </tr>
            </table>

            <hr style="margin-top:40px">
            <p style="font-size:12px;color:#888">
                This email was sent automatically by the GLPI Approval Mail plugin.
            </p>

        </body>
        </html>
        HTML;
    }

    /**
     * Build the plain-text email body (fallback).
     */
    private function buildTextBody(
        string $name,
        string $email,
        string $subject,
        string $description,
        string $accept_url,
        string $decline_url
    ): string {
        return <<<TEXT
        New Approval Request
        ====================

        From:        {$name} <{$email}>
        Subject:     {$subject}
        Description: {$description}

        Please click one of the links below:

        ACCEPT:  {$accept_url}
        DECLINE: {$decline_url}

        --
        This email was sent automatically by the GLPI Approval Mail plugin.
        TEXT;
    }
}
