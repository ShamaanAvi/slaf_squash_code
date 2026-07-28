<?php
/**
 * Shared tournament picker overlay: pick a tournament by name, then (if that
 * name has more than one age-category row) pick the age category.
 *
 * Expected variables set by the including page before `include`:
 *   $tpGroups            array from groupTournamentsByName() (config/functions.php)
 *   $tpMode              'navigate' | 'select'
 *   $tpNavigateTemplate  string with a literal "{id}" placeholder, e.g. 'list.php?players={id}'
 *                         (required when $tpMode === 'navigate')
 *   $tpInputId           DOM id of an existing hidden <input> to populate with the chosen row id
 *                         (required when $tpMode === 'select')
 *   $tpLabelId           DOM id of an existing element to update with "Name — Category" text
 *                         (optional, 'select' mode)
 *   $tpAutoSubmitFormId  DOM id of a <form> to submit once a row is chosen
 *                         (optional, 'select' mode)
 *   $tpAddCategoryTemplate  string with a literal "{id}" placeholder, e.g.
 *                         'list.php?add_category_for={id}'. When set, the category
 *                         panel shows an "Add Category" link that navigates there
 *                         (using the id of the first row in the group). Optional.
 *
 * The including page controls what opens the overlay by calling
 * TournamentPicker.open() from its own trigger element/button.
 */

$tpMode = $tpMode ?? 'navigate';
$tpRows = [];
foreach ($tpGroups ?? [] as $group) {
    $rows = [];
    foreach ($group['rows'] as $row) {
        $rows[] = [
            'id' => (int)$row['id'],
            'category_name' => $row['category_name'] ?? '',
            'category_gender' => $row['category_gender'] ?? '',
            'tier' => $row['tier'] ?? '',
            'held_on' => $row['held_on'] ?? '',
            'end_on' => $row['end_on'] ?? '',
        ];
    }
    $tpRows[] = [
        'display_name' => $group['display_name'],
        'rows' => $rows,
    ];
}
?>
<div class="tournament-overlay-backdrop d-none" id="tournamentPickerBackdrop">
    <div class="tournament-overlay-dialog tournament-picker-dialog">
        <div class="card shadow border-0">
            <div class="card-header bg-primary text-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0" id="tournamentPickerTitle"><i class="bi bi-trophy me-2"></i>Choose Tournament</h5>
                <button type="button" class="btn btn-outline-light btn-sm" id="tournamentPickerClose"><i class="bi bi-x-lg me-1"></i>Close</button>
            </div>
            <div class="card-body p-3">
                <button type="button" class="btn btn-sm btn-link ps-0 d-none mb-2" id="tournamentPickerBack"><i class="bi bi-arrow-left me-1"></i>Back to tournaments</button>
                <div class="list-group" id="tournamentPickerList"></div>
                <div class="text-center text-muted py-4 d-none" id="tournamentPickerEmpty">No tournaments found.</div>
            </div>
            <div class="card-footer bg-white d-none" id="tournamentPickerFooter">
                <a href="#" class="btn btn-outline-primary btn-sm w-100" id="tournamentPickerAddCategory"><i class="bi bi-plus-circle me-1"></i>Add Category</a>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var groups = <?php echo json_encode($tpRows, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    var mode = <?php echo json_encode($tpMode); ?>;
    var navigateTemplate = <?php echo json_encode($tpNavigateTemplate ?? ''); ?>;
    var inputId = <?php echo json_encode($tpInputId ?? ''); ?>;
    var labelId = <?php echo json_encode($tpLabelId ?? ''); ?>;
    var autoSubmitFormId = <?php echo json_encode($tpAutoSubmitFormId ?? ''); ?>;
    var addCategoryTemplate = <?php echo json_encode($tpAddCategoryTemplate ?? ''); ?>;

    var backdrop = document.getElementById('tournamentPickerBackdrop');
    var title = document.getElementById('tournamentPickerTitle');
    var list = document.getElementById('tournamentPickerList');
    var empty = document.getElementById('tournamentPickerEmpty');
    var backBtn = document.getElementById('tournamentPickerBack');
    var closeBtn = document.getElementById('tournamentPickerClose');
    var footer = document.getElementById('tournamentPickerFooter');
    var addCategoryLink = document.getElementById('tournamentPickerAddCategory');

    function genderBadgeClass(gender) {
        if (gender === 'Male') return 'bg-primary-subtle text-primary-emphasis';
        if (gender === 'Female') return 'bg-danger-subtle text-danger-emphasis';
        return 'bg-secondary-subtle text-secondary-emphasis';
    }

    function formatDates(row) {
        if (row.end_on && row.end_on !== row.held_on) {
            return row.held_on + ' to ' + row.end_on;
        }
        return row.held_on;
    }

    function clearList() {
        list.innerHTML = '';
    }

    function showNames() {
        title.innerHTML = '<i class="bi bi-trophy me-2"></i>Choose Tournament';
        backBtn.classList.add('d-none');
        footer.classList.add('d-none');
        clearList();
        empty.classList.toggle('d-none', groups.length !== 0);
        groups.forEach(function (group) {
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action tournament-picker-row d-flex justify-content-between align-items-center';
            item.innerHTML = '<span class="fw-bold">' + escapeHtml(group.display_name) + '</span>' +
                '<span class="badge bg-light text-dark border">' + group.rows.length + (group.rows.length === 1 ? ' category' : ' categories') + '</span>';
            item.addEventListener('click', function () {
                if (group.rows.length === 1) {
                    resolve(group, group.rows[0]);
                } else {
                    showCategories(group, true);
                }
            });
            list.appendChild(item);
        });
    }

    function showCategories(group, allowBack) {
        title.innerHTML = '<i class="bi bi-trophy me-2"></i>' + escapeHtml(group.display_name);
        backBtn.classList.toggle('d-none', !allowBack || groups.length <= 1);
        clearList();
        empty.classList.add('d-none');
        if (addCategoryTemplate && group.rows.length) {
            addCategoryLink.href = addCategoryTemplate.replace('{id}', group.rows[0].id);
            footer.classList.remove('d-none');
        } else {
            footer.classList.add('d-none');
        }
        group.rows.forEach(function (row) {
            var item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action tournament-picker-row';
            item.innerHTML =
                '<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">' +
                '<span class="fw-bold">' + escapeHtml(row.category_name) + '</span>' +
                '<span class="badge ' + genderBadgeClass(row.category_gender) + '">' + escapeHtml(row.category_gender) + '</span>' +
                '</div>' +
                '<div class="text-muted small mt-1">Tier ' + escapeHtml(row.tier) + ' &middot; ' + escapeHtml(formatDates(row)) + '</div>';
            item.addEventListener('click', function () {
                resolve(group, row);
            });
            list.appendChild(item);
        });
    }

    function escapeHtml(value) {
        var div = document.createElement('div');
        div.textContent = value == null ? '' : String(value);
        return div.innerHTML;
    }

    function resolve(group, row) {
        if (mode === 'navigate') {
            window.location.href = navigateTemplate.replace('{id}', row.id);
            return;
        }
        var input = inputId ? document.getElementById(inputId) : null;
        if (input) {
            input.value = row.id;
        }
        var label = labelId ? document.getElementById(labelId) : null;
        if (label) {
            label.textContent = group.display_name + ' — ' + row.category_name;
        }
        close();
        if (autoSubmitFormId) {
            var form = document.getElementById(autoSubmitFormId);
            if (form) {
                form.submit();
            }
        }
    }

    function otherOverlayOpen() {
        return document.querySelector('.tournament-overlay-backdrop:not(#tournamentPickerBackdrop):not(.d-none)') !== null;
    }

    function open() {
        showNames();
        backdrop.classList.remove('d-none');
        document.body.classList.add('tournament-overlay-open');
    }

    function openForIndex(index) {
        var group = groups[index];
        if (!group || group.rows.length === 1) {
            open();
            return;
        }
        backdrop.classList.remove('d-none');
        document.body.classList.add('tournament-overlay-open');
        showCategories(group, false);
    }

    function close() {
        backdrop.classList.add('d-none');
        if (!otherOverlayOpen()) {
            document.body.classList.remove('tournament-overlay-open');
        }
    }

    backBtn.addEventListener('click', showNames);
    closeBtn.addEventListener('click', close);
    backdrop.addEventListener('click', function (event) {
        if (event.target === backdrop) {
            close();
        }
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !backdrop.classList.contains('d-none')) {
            close();
        }
    });

    window.TournamentPicker = { open: open, openForIndex: openForIndex, close: close };
})();
</script>
