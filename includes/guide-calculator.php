<?php
declare(strict_types=1);
$calculator = [
    'rotary-sieve-shaker-stack-size' => [
        'Sieve stack height calculator',
        'Multiply the number of identical sieves by the height each adds when nested. Add the combined extra height of the pan and lid. Measure the assembled stack before ordering.',
        [['Number of sieves',6,1],['Nested height per sieve (mm)',45,0.1],['Pan and lid together (mm)',65,0.1]],
        'Estimated stack height', 'mm'
    ],
    'graduated-pipette-delivery-marks' => [
        'Graduated pipette volume calculator',
        'For delivery between two scale marks, take the absolute difference between the readings. Use the same pipette and scale for both readings. This calculation excludes any liquid beyond the last mark.',
        [['Capacity (mL)',10,0.001],['Initial reading (mL)',1.2,0],['Final reading (mL)',4.7,0]],
        'Volume between marks', 'mL'
    ],
    'school-laboratory-furniture-layout' => [
        'Student workstation calculator',
        'Divide the largest class by the students per station and round up. Allow separately for accessible work areas, demonstrations and preparation space.',
        [['Students in the largest class',32,1],['Students per station',4,1]],
        'Group stations required', 'stations'
    ],
][$slug] ?? null;
if (!$calculator) return;
[$toolTitle,$instructions,$fields,$resultLabel,$unit] = $calculator;
?>
<section aria-labelledby="tool-title" style="padding:1rem;background:#eff7fb;border-left:4px solid #095487;margin:1.5rem 0">
  <h2 id="tool-title" style="margin-top:0"><?= e($toolTitle) ?></h2>
  <p><?= e($instructions) ?></p>
  <form id="measurement-tool" hidden>
    <p>Example values are shown. Enter your own measurements or counts.</p>
    <div style="display:grid;gap:1rem;grid-template-columns:repeat(auto-fit,minmax(min(100%,185px),1fr))">
      <?php foreach ($fields as $i=>[$label,$example,$minimum]): ?>
        <label style="display:flex;flex-direction:column;justify-content:space-between;font-weight:600"><?= e($label) ?>
          <input type="number" required min="<?= $minimum ?>" max="100000" step="<?= $minimum === 1 ? '1' : ($unit === 'mm' ? '0.1' : '0.001') ?>" value="<?= $example ?>" style="background:white;color:#082744;width:100%;min-width:0;padding:.6rem;border:1px solid #627888;font-size:1rem">
        </label>
      <?php endforeach; ?>
    </div>
    <p><strong><output aria-live="polite"></output></strong></p>
    <button type="reset" class="btn btn-outline">Restore example</button>
  </form>
</section>
<script>
(() => {
  const form = document.getElementById('measurement-tool');
  const inputs = [...form.querySelectorAll('input')];
  const output = form.querySelector('output');
  const unit = <?= json_encode($unit) ?>;
  function calculate() {
    const invalid = inputs.find(field => !field.validity.valid);
    if (invalid) {
      output.value = invalid.labels[0].textContent.trim() + ' — ' + invalid.validationMessage;
      return;
    }
    const [a,b,c] = inputs.map(field => field.valueAsNumber);
    if (unit === 'mL' && Math.max(b,c) > a) {
      output.value = 'Neither reading can exceed the pipette capacity.';
      return;
    }
    const n = unit === 'mm' ? a*b+c : unit === 'mL' ? Math.abs(b-c) : Math.ceil(a/b);
    output.value = <?= json_encode($resultLabel) ?> + ' — ' + Number(n.toFixed(3)) + (unit === 'stations' ? '' : ' '+unit);
  }
  form.addEventListener('submit', e => e.preventDefault());
  form.addEventListener('input', calculate);
  form.addEventListener('reset', () => setTimeout(calculate,0));
  form.hidden = false;
  calculate();
})();
</script>
