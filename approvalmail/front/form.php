<?php
/**
 * front/form.php – Public-facing approval request form
 *
 * This page shows a simple HTML form that any user can fill in.
 * On submission it:
 *   1. Saves the request to the DB via PluginApprovalmailRequest.
 *   2. Sends an approval email with Accept/Decline links via PluginApprovalmailMailer.
 *
 * URL: http(s)://<glpi>/plugins/approvalmail/front/form.php
 *
 * GLPI front-end page conventions:
 *   https://glpi-developer-documentation.rtfd.io/en/master/plugins/tips.html
 */

// Bootstrap GLPI (provides $DB, session, Html helpers, autoloader, etc.)
include('../../../inc/includes.php');

// Load our plugin classes (GLPI autoloader uses inc/*.class.php convention)
// GLPI 11 autoloads plugin classes automatically when the plugin is active.
// We reference them by their canonical class name here.

Html::header('Approval Request', '', 'plugins', 'approvalmail');

// ── Handle POST submission ────────────────────────────────────────────────────
$message = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect and sanitise inputs (basic – no advanced validation required)
    $requester_name  = trim(strip_tags($_POST['requester_name']  ?? ''));
    $requester_email = trim(strip_tags($_POST['requester_email'] ?? ''));
    $subject         = trim(strip_tags($_POST['subject']         ?? ''));
    $description     = trim(strip_tags($_POST['description']     ?? ''));

    if ($requester_name === '' || $requester_email === '' || $subject === '') {
        $error = 'Please fill in all required fields.';
    } else {

        // 1. Persist the request in the database
        $request = new PluginApprovalmailRequest();
        $id = $request->add([
            'requester_name'  => $requester_name,
            'requester_email' => $requester_email,
            'subject'         => $subject,
            'description'     => $description,
            'status'          => PluginApprovalmailRequest::STATUS_PENDING,
            'date_creation'   => date('Y-m-d H:i:s'),
        ]);

        if ($id === false) {
            $error = 'Could not save the request. Please try again.';
        } else {
            // 2. Generate Accept / Decline URLs
            //    These are plain URLs – no token auth required per spec.
            $base         = rtrim(PLUGIN_APPROVALMAIL_WEBDIR, '/');
            $accept_url   = $base . '/front/action.php?id=' . (int)$id . '&action=accept';
            $decline_url  = $base . '/front/action.php?id=' . (int)$id . '&action=decline';

            // 3. Send the email
            $mailer = new PluginApprovalmailMailer();
            $sent   = $mailer->sendApprovalRequest(
                PLUGIN_APPROVALMAIL_RECIPIENT,
                $requester_name,
                $requester_email,
                $subject,
                $description,
                $accept_url,
                $decline_url
            );

            if ($sent) {
                $message = 'Your request has been submitted and an approval email has been sent.';
            } else {
                // Request was saved; only the email failed
                $message = 'Request saved (ID: ' . (int)$id . ') but the email could not be sent. '
                         . 'Check your SMTP settings in setup.php.';
            }
        }
    }
}
?>

<div class="container mt-4" style="max-width:640px">

    <h2>Submit an Approval Request</h2>
    <p class="text-muted">Fill in the form below. An email will be sent to the approver.</p>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <?php
        // GLPI 11 provides Html::hidden for CSRF but the spec says no security –
        // we skip it to keep things minimal.
        ?>

        <div class="mb-3">
            <label for="requester_name" class="form-label">Your Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="requester_name" name="requester_name"
                   value="<?= htmlspecialchars($_POST['requester_name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label for="requester_email" class="form-label">Your Email <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="requester_email" name="requester_email"
                   value="<?= htmlspecialchars($_POST['requester_email'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="subject" name="subject"
                   value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4"
            ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Submit Request</button>
    </form>

</div>

<?php Html::footer(); ?>
