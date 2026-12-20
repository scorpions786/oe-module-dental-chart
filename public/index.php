<?php

/**
 * Interactive SVG/JSON FDI Dental Chart UI.
 *
 * @package   OpenEMR
 * @link      https://www.open-emr.org
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

require_once dirname(__DIR__, 4) . '/globals.php';

use OpenEMR\Common\Acl\AccessDeniedHelper;
use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Csrf\CsrfUtils;
use OpenEMR\Common\Session\SessionWrapperFactory;
use OpenEMR\Core\Header;
use OpenEMR\Modules\DentalChart\Services\DentalChartService;

if (!AclMain::aclCheckCore('patients', 'med')) {
    AccessDeniedHelper::denyWithTemplate(
        'ACL check failed for patients/med: Dental Chart',
        xl('Dental Chart')
    );
}

$session = SessionWrapperFactory::getInstance()->getActiveSession();
$canWrite = AclMain::aclCheckCore('patients', 'med', '', 'write');
$csrfToken = CsrfUtils::collectCsrfToken($session);

$pid = (int)($session->get('pid') ?? 0);
$encounter = (int)($session->get('encounter') ?? 0);
$authUserId = (int)($session->get('authUserID') ?? 0);
$today = date('Y-m-d');

$service = new DentalChartService();
$statusMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pid > 0) {
    if (!CsrfUtils::verifyCsrfToken((string)($_POST['csrf_token_form'] ?? ''), $session)) {
        CsrfUtils::csrfNotVerified();
    }
    if (!$canWrite) {
        AccessDeniedHelper::denyWithTemplate(
            'ACL check failed for patients/med write: Dental Chart',
            xl('Dental Chart')
        );
    }

    try {
        $service->saveChart(
            $pid,
            $encounter,
            $authUserId,
            (string)($_POST['chart_date'] ?? $today),
            (string)($_POST['teeth_json'] ?? '{}'),
            (string)($_POST['general_notes'] ?? ''),
            max(0, (int)($_POST['chart_id'] ?? 0))
        );
        $statusMsg = xl('Dental chart saved.');
    } catch (\InvalidArgumentException $e) {
        $errorMsg = $e->getMessage();
    } catch (\Throwable $e) {
        error_log('DentalChart error: ' . $e->getMessage());
        $errorMsg = xl('An unexpected error occurred while saving the dental chart.');
    }
}

$charts = $pid > 0 ? $service->listByPatient($pid) : [];
$statusColors = [];
foreach (DentalChartService::STATUSES as $key => $meta) {
    $statusColors[$key] = $meta['color'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo xlt('Dental Chart (SVG/JSON)'); ?></title>
    <?php Header::setupHeader(['common']); ?>
    <link rel="stylesheet" href="assets/css/dental-chart.css">
</head>
<body class="body_top">
<div
    class="container-fluid py-3"
    id="dental-chart-app"
    data-status-colors="<?php echo attr(json_encode($statusColors)); ?>"
    data-msg-empty="<?php echo xla('No tooth findings recorded.'); ?>"
>
    <h2 class="mb-3"><?php echo xlt('Dental Chart (FDI Permanent Dentition)'); ?></h2>

    <?php if ($pid <= 0) : ?>
        <div class="alert alert-info">
            <?php echo xlt('Please select a patient first to view or record a dental chart.'); ?>
        </div>
    <?php else : ?>
        <?php if ($statusMsg !== '') : ?>
            <div class="alert alert-success"><?php echo text($statusMsg); ?></div>
        <?php endif; ?>
        <?php if ($errorMsg !== '') : ?>
            <div class="alert alert-danger"><?php echo text($errorMsg); ?></div>
        <?php endif; ?>

        <div class="card card-body mb-3">
            <div class="mb-2 small">
                <?php foreach (DentalChartService::STATUSES as $key => $meta) : ?>
                    <span class="mr-3">
                        <span class="status-swatch" style="background-color: <?php echo attr($meta['color']); ?>;"></span>
                        <?php echo xlt($meta['label']); ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <svg class="dental-svg mb-3" viewBox="0 0 880 210" role="img" aria-label="<?php echo xla('FDI Adult Dental Chart'); ?>">
                <text x="440" y="18" class="tooth-label"><?php echo xlt('Upper Arch (Maxillary)'); ?></text>
                <?php foreach (DentalChartService::UPPER_TEETH as $idx => $tooth) : ?>
                    <?php $x = 20 + ($idx * 52) + ($idx >= 8 ? 20 : 0); ?>
                    <g class="tooth-group" data-tooth="<?php echo attr($tooth); ?>">
                        <rect class="tooth-shape" x="<?php echo attr((string)$x); ?>" y="30" width="44" height="54" rx="10" fill="#ffffff" />
                        <text class="tooth-label" x="<?php echo attr((string)($x + 22)); ?>" y="62"><?php echo text($tooth); ?></text>
                    </g>
                <?php endforeach; ?>

                <line x1="440" y1="24" x2="440" y2="188" stroke="#adb5bd" stroke-dasharray="4 4" />
                <line x1="16" y1="104" x2="864" y2="104" stroke="#adb5bd" />

                <?php foreach (DentalChartService::LOWER_TEETH as $idx => $tooth) : ?>
                    <?php $x = 20 + ($idx * 52) + ($idx >= 8 ? 20 : 0); ?>
                    <g class="tooth-group" data-tooth="<?php echo attr($tooth); ?>">
                        <rect class="tooth-shape" x="<?php echo attr((string)$x); ?>" y="122" width="44" height="54" rx="10" fill="#ffffff" />
                        <text class="tooth-label" x="<?php echo attr((string)($x + 22)); ?>" y="154"><?php echo text($tooth); ?></text>
                    </g>
                <?php endforeach; ?>
                <text x="440" y="198" class="tooth-label"><?php echo xlt('Lower Arch (Mandibular)'); ?></text>
            </svg>

            <?php if ($canWrite) : ?>
                <div class="border rounded p-3 bg-light mb-3">
                    <div class="form-row align-items-end">
                        <div class="col-md-2 mb-2">
                            <label class="small mb-1"><?php echo xlt('Selected Tooth'); ?></label>
                            <div class="font-weight-bold h5 mb-0" id="selected-tooth-label">-</div>
                        </div>
                        <div class="col-md-3 mb-2">
                            <label for="tooth-status-select" class="small mb-1"><?php echo xlt('Condition'); ?></label>
                            <select id="tooth-status-select" class="form-control form-control-sm">
                                <?php foreach (DentalChartService::STATUSES as $key => $meta) : ?>
                                    <option value="<?php echo attr($key); ?>"><?php echo xlt($meta['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label for="tooth-note-input" class="small mb-1"><?php echo xlt('Tooth Note'); ?></label>
                            <input type="text" id="tooth-note-input" class="form-control form-control-sm" maxlength="500">
                        </div>
                        <div class="col-md-3 mb-2">
                            <button type="button" class="btn btn-primary btn-sm mr-1" id="btn-apply-tooth"><?php echo xlt('Apply'); ?></button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btn-clear-tooth"><?php echo xlt('Clear'); ?></button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <table class="table table-sm table-bordered mb-3">
                <thead>
                <tr>
                    <th><?php echo xlt('Tooth (FDI)'); ?></th>
                    <th><?php echo xlt('Status'); ?></th>
                    <th><?php echo xlt('Note'); ?></th>
                </tr>
                </thead>
                <tbody id="findings-summary-body"></tbody>
            </table>

            <?php if ($canWrite) : ?>
                <form method="post" action="index.php">
                    <input type="hidden" name="csrf_token_form" value="<?php echo attr($csrfToken); ?>">
                    <input type="hidden" name="chart_id" id="chart_id" value="0">
                    <input type="hidden" name="teeth_json" id="teeth_json" value="{}">
                    <div class="form-row">
                        <div class="col-md-3 mb-2">
                            <label for="chart_date"><?php echo xlt('Chart Date'); ?></label>
                            <input type="date" class="form-control form-control-sm" id="chart_date" name="chart_date" value="<?php echo attr($today); ?>" required>
                        </div>
                        <div class="col-md-9 mb-2">
                            <label for="general_notes"><?php echo xlt('General Notes'); ?></label>
                            <input type="text" class="form-control form-control-sm" id="general_notes" name="general_notes">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success btn-sm"><?php echo xlt('Save Dental Chart'); ?></button>
                </form>
            <?php endif; ?>
        </div>

        <h5><?php echo xlt('Saved Dental Charts'); ?></h5>
        <div class="table-responsive">
            <table class="table table-sm table-bordered table-striped">
                <thead>
                <tr>
                    <th><?php echo xlt('Date'); ?></th>
                    <th><?php echo xlt('Recorded Teeth'); ?></th>
                    <th><?php echo xlt('General Notes'); ?></th>
                    <th><?php echo xlt('Action'); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php if ($charts === []) : ?>
                    <tr><td colspan="4" class="text-center text-muted py-3"><?php echo xlt('No saved charts yet.'); ?></td></tr>
                <?php else : ?>
                    <?php foreach ($charts as $chart) : ?>
                        <tr>
                            <td><?php echo text((string)$chart['chart_date']); ?></td>
                            <td><?php echo text((string)count($chart['teeth'])); ?></td>
                            <td><?php echo text((string)($chart['general_notes'] ?? '')); ?></td>
                            <td>
                                <button
                                    type="button"
                                    class="btn btn-outline-primary btn-sm btn-load-chart"
                                    data-id="<?php echo attr((string)$chart['id']); ?>"
                                    data-date="<?php echo attr((string)$chart['chart_date']); ?>"
                                    data-notes="<?php echo attr((string)($chart['general_notes'] ?? '')); ?>"
                                    data-teeth="<?php echo attr(json_encode($chart['teeth'])); ?>"
                                >
                                    <?php echo xlt('Load'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<script src="assets/js/dental-chart.js"></script>
</body>
</html>
