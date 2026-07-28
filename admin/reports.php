<?php
require_once "../config/db.php";
require_once "../config/auth.php";
require_once "../config/functions.php";

adminOnly();

$tournaments = getTournamentList($conn);
$tournamentGroups = groupTournamentsByName($tournaments);
include "../public/header.php";
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary text-white py-3">
                    <h4 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>Reports</h4>
                </div>
                <div class="card-body p-4">
                    <form method="get" action="report_view.php" target="_blank" id="reportForm">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Tournament</label>
                            <input type="hidden" name="tournament_id" id="tournamentInput" value="">
                            <button type="button" class="btn btn-outline-secondary w-100 text-start d-flex justify-content-between align-items-center" onclick="TournamentPicker.open()">
                                <span id="tournamentTriggerLabel">Select tournament</span>
                                <i class="bi bi-chevron-down"></i>
                            </button>
                            <div class="form-text text-danger d-none" id="tournamentRequiredHint">Please choose a tournament.</div>
                        </div>
                        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-printer me-2"></i>Generate Printable Report</button>
                    </form>
                    <script>
                        document.getElementById('reportForm').addEventListener('submit', function (event) {
                            var hint = document.getElementById('tournamentRequiredHint');
                            if (!document.getElementById('tournamentInput').value) {
                                event.preventDefault();
                                hint.classList.remove('d-none');
                                TournamentPicker.open();
                            } else {
                                hint.classList.add('d-none');
                            }
                        });
                    </script>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$tpGroups = $tournamentGroups;
$tpMode = 'select';
$tpInputId = 'tournamentInput';
$tpLabelId = 'tournamentTriggerLabel';
include "../public/tournament_picker.php";
?>

<?php include "../public/footer.php"; ?>
