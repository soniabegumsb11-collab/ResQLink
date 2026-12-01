<?php
/**
 * Shared relief-request form fields (used by create_request.php and edit_request.php).
 * Keeps both screens identical and shows a live priority score preview.
 */

function rq_request_fields(array $v)
{
    $categories = [
        'Food'     => 'bi-basket2',
        'Water'    => 'bi-droplet',
        'Medicine' => 'bi-capsule',
        'Shelter'  => 'bi-house-heart',
    ];
    $levels = [
        'low'      => 'Low',
        'medium'   => 'Medium',
        'high'     => 'High',
        'critical' => 'Critical',
    ];

    $selectedCategory = (string) ($v['category'] ?? '');
    $selectedUrgency  = (string) ($v['urgency_level'] ?? '');
    ?>
    <div class="mb-4">
        <label class="form-label">Relief category <span class="req">*</span></label>
        <div class="row g-2">
            <?php $first = true; foreach ($categories as $name => $icon): ?>
                <div class="col-6 col-md-3">
                    <label class="choice">
                        <input type="radio" name="category" value="<?= rq_e($name) ?>"
                               <?= $selectedCategory === $name ? 'checked' : '' ?> <?= $first ? 'required' : '' ?>>
                        <span class="choice-box"><i class="bi <?= rq_e($icon) ?>"></i><?= rq_e($name) ?></span>
                    </label>
                </div>
            <?php $first = false; endforeach; ?>
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label" for="description">Situation description <span class="req">*</span></label>
        <textarea id="description" name="description" class="form-control" rows="4"
                  placeholder="Describe the emergency and the support you need..." required><?= rq_e($v['description'] ?? '') ?></textarea>
        <div class="field-help">Explain what happened and what kind of help is needed.</div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-5">
            <label class="form-label" for="people_affected">People affected <span class="req">*</span></label>
            <input type="number" id="people_affected" name="people_affected" class="form-control" min="1"
                   value="<?= rq_e($v['people_affected'] ?? '') ?>" placeholder="e.g. 100" required>
            <div class="field-help">Total number of people who need assistance.</div>
        </div>
        <div class="col-md-7">
            <label class="form-label">Urgency level <span class="req">*</span></label>
            <div class="row g-2">
                <?php $first = true; foreach ($levels as $key => $label): ?>
                    <div class="col-6">
                        <label class="choice choice-row">
                            <input type="radio" name="urgency_level" value="<?= rq_e($key) ?>"
                                   <?= $selectedUrgency === $key ? 'checked' : '' ?> <?= $first ? 'required' : '' ?>>
                            <span class="choice-box <?= $key === 'critical' ? 'sev-box-critical' : '' ?>">
                                <span class="sev-dot sev-<?= rq_e($key) ?>"></span><?= rq_e($label) ?>
                            </span>
                        </label>
                    </div>
                <?php $first = false; endforeach; ?>
            </div>
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label" for="location">Emergency location <span class="req">*</span></label>
        <textarea id="location" name="location" class="form-control" rows="2"
                  placeholder="Village, area, union, upazila or district..." required><?= rq_e($v['location'] ?? '') ?></textarea>
        <div class="field-help">A clear location helps the response team find the affected area.</div>
    </div>
    <?php
}

/** Side panel that explains and previews the priority score (people x urgency weight). */
function rq_priority_panel()
{
    ?>
    <aside class="rq-card h-100">
        <div class="rq-card-head"><div><h3>How priority works</h3><p>Higher scores are served first</p></div></div>
        <div class="rq-card-body">
            <div class="calc-box" aria-live="polite">
                <div class="calc-label">Estimated priority score</div>
                <div class="calc-score" id="priorityPreview">—</div>
                <div class="calc-formula" id="priorityFormula">People affected &times; urgency weight</div>
            </div>
            <ul class="weight-list">
                <li><span class="sev-dot sev-low"></span> Low <b>&times; 1</b></li>
                <li><span class="sev-dot sev-medium"></span> Medium <b>&times; 2</b></li>
                <li><span class="sev-dot sev-high"></span> High <b>&times; 3</b></li>
                <li><span class="sev-dot sev-critical"></span> Critical <b>&times; 4</b></li>
            </ul>
            <p class="field-help mb-0">The admin team sees requests sorted by this score, so accurate numbers help the right support reach you sooner.</p>
        </div>
    </aside>
    <?php
}

/** Script for the live priority preview. */
function rq_priority_script()
{
    return <<<'JS'
<script>
(function () {
    var weights = { low: 1, medium: 2, high: 3, critical: 4 };
    var people = document.getElementById('people_affected');
    var out = document.getElementById('priorityPreview');
    var formula = document.getElementById('priorityFormula');
    if (!people || !out) { return; }

    function update() {
        var checked = document.querySelector('input[name="urgency_level"]:checked');
        var n = parseInt(people.value, 10);
        if (!checked || isNaN(n) || n < 1) {
            out.textContent = '\u2014';
            formula.innerHTML = 'People affected &times; urgency weight';
            return;
        }
        var w = weights[checked.value] || 1;
        out.textContent = n * w;
        formula.textContent = n + ' people \u00d7 ' + w;
    }
    people.addEventListener('input', update);
    document.querySelectorAll('input[name="urgency_level"]').forEach(function (r) {
        r.addEventListener('change', update);
    });
    update();
})();
</script>
JS;
}
