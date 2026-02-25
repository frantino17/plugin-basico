<?php
/**
 * front/action.php – Accept / Decline handler
 *
 * This page is linked from the approval email.
 * It reads the ?id= and ?action= query parameters,
 * updates the request status in the database, and
 * shows a simple confirmation page.
 *
 * Example URLs (sent inside the email):
 *   Accept:  http(s)://<glpi>/plugins/approvalmail/front/action.php?id=5&action=accept
 *   Decline: http(s)://<glpi>/plugins/approvalmail/front/action.php?id=5&action=decline
 *
 * No authentication required (per spec).
 */

// Bootstrap GLPI
include('../../../inc/includes.php');

Html::header('Approval Action', '', 'plugins', 'approvalmail');

// ── Read and validate query-string parameters ────────────────────────────────
$id     = (int)   ($_GET['id']     ?? 0);
$action = strtolower(trim($_GET['action'] ?? ''));

$allowed_actions = ['accept', 'decline'];

if ($id <= 0 || !in_array($action, $allowed_actions, true)) {
    // Invalid request – show a generic error and stop
    echo '<div class="container mt-4"><div class="alert alert-danger">'
       . 'Invalid request. Please check the link you followed.'
       . '</div></div>';
    Html::footer();
    exit;
}

// ── Load the request record ──────────────────────────────────────────────────
$request = new PluginApprovalmailRequest();

if (!$request->getFromDB($id)) {
    echo '<div class="container mt-4"><div class="alert alert-warning">'
       . 'Request #' . $id . ' was not found in the database.'
       . '</div></div>';
    Html::footer();
    exit;
}

// ── Map action string → status constant ─────────────────────────────────────
$new_status = ($action === 'accept')
    ? PluginApprovalmailRequest::STATUS_ACCEPTED
    : PluginApprovalmailRequest::STATUS_DECLINED;

$status_label = ($action === 'accept') ? 'Accepted' : 'Declined';
$alert_class  = ($action === 'accept') ? 'alert-success' : 'alert-warning';

// ── Update the record ────────────────────────────────────────────────────────
$updated = $request->update([
    'id'          => $id,
    'status'      => $new_status,
    'date_mod'    => date('Y-m-d H:i:s'),
]);

// ── Render confirmation page ─────────────────────────────────────────────────
?>
<div class="container mt-4" style="max-width:560px">

    <?php if ($updated): ?>

        <div class="alert <?= $alert_class ?>">
            <h4 class="alert-heading">Request <?= htmlspecialchars($status_label) ?>!</h4>
            <p>
                Request <strong>#<?= $id ?></strong>
                — <em><?= htmlspecialchars($request->fields['subject']) ?></em>
                — has been marked as <strong><?= htmlspecialchars($status_label) ?></strong>.
            </p>
            <hr>
            <p class="mb-0">
                Submitted by:
                <?= htmlspecialchars($request->fields['requester_name']) ?>
                &lt;<?= htmlspecialchars($request->fields['requester_email']) ?>&gt;
            </p>
        </div>

    <?php else: ?>

        <div class="alert alert-danger">
            <h4 class="alert-heading">Update Failed</h4>
            <p>Could not update the status of request #<?= $id ?>. Please try again later.</p>
        </div>

    <?php endif; ?>

    <a href="<?= PLUGIN_APPROVALMAIL_WEBDIR ?>/front/form.php" class="btn btn-secondary">
        Back to Request Form
    </a>

</div>

<?php Html::footer(); ?>
