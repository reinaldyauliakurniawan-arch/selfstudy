<div class="page-head"><div><h1>Components</h1><p>Design tokens and components for visual review.</p></div></div>

<div class="stack">
  <section class="card">
    <h2>Buttons</h2>
    <div class="btn-row">
      <button class="btn btn-primary" type="button">Primary</button>
      <button class="btn btn-secondary" type="button">Secondary</button>
      <button class="btn btn-danger" type="button">Delete</button>
      <button class="btn btn-ghost" type="button">Ghost</button>
      <button class="btn btn-primary btn-sm" type="button">Small</button>
      <button class="btn btn-primary" type="button" disabled>Disabled</button>
    </div>
  </section>

  <section class="card">
    <h2>Inputs</h2>
    <div class="form-grid cols-2">
      <div class="field"><label for="c1">Text</label><input id="c1" type="text" placeholder="Type here"></div>
      <div class="field"><label for="c2">Select</label><select id="c2"><option>Option one</option><option>Option two</option></select></div>
      <div class="field"><label for="c3">Invalid</label><input id="c3" type="text" aria-invalid="true" aria-describedby="c3e" value="150"><p class="field-error" id="c3e">Score must be between 0 and 100.</p></div>
      <div class="field"><label for="c4">Number</label><input id="c4" type="number" value="78"></div>
      <div class="field span-all"><label for="c5">Textarea</label><textarea id="c5" data-count="1500" data-min="20"></textarea></div>
    </div>
    <fieldset>
      <legend>Choose one</legend>
      <label class="opt"><input type="radio" name="r" checked><span class="letter">A</span><span>First option</span></label>
      <label class="check"><input type="checkbox" checked> Issue certificate</label>
    </fieldset>
  </section>

  <div class="grid grid-3">
    <div class="card"><div class="stat"><span class="label">Tests completed</span><span class="value">12</span></div></div>
    <a class="card card-link card-accent" href="#"><h3>Clickable card</h3><p class="meta"><span>Normal</span><span>20 questions</span></p></a>
    <div class="card"><h3>Badges</h3><div class="chips"><span class="badge">Default</span><span class="badge badge-lime">Inference</span><span class="badge badge-green">Released</span><span class="badge badge-new">New</span><span class="badge badge-warning">Incomplete</span><span class="badge badge-danger">Error</span></div></div>
  </div>

  <section class="card">
    <h2>Alerts and verdicts</h2>
    <div class="alert alert-success"><?= icon('check') ?><span>Answer saved</span></div>
    <div class="alert alert-error"><?= icon('alert') ?><span>Score must be between 0 and 100.</span></div>
    <div class="alert alert-warning"><?= icon('alert') ?><span>Non-standard question count. Scores will be scaled.</span></div>
    <div class="btn-row"><?= verdict_html(1, true) ?><?= verdict_html(0, true) ?><?= verdict_html(null, false) ?></div>
  </section>

  <section class="card">
    <h2>Modal and toast</h2>
    <div class="btn-row">
      <button class="btn btn-secondary" type="button" onclick="document.getElementById('demo-dlg').showModal()">Open dialog</button>
      <button class="btn btn-secondary" type="button" onclick="JS.toast('Answer saved')">Show toast</button>
    </div>
  </section>

  <section class="card">
    <h2>Progress</h2>
    <ul class="skill-bars">
      <li><div class="row"><strong>Inference</strong><span class="num">48% · 25 questions</span></div><div class="bar"><span style="width:48%"></span></div></li>
      <li class="insufficient"><div class="row"><strong>Main Idea</strong><span>Not enough data yet · 4 questions</span></div><div class="bar"><span style="width:75%"></span></div></li>
    </ul>
  </section>

  <div class="table-wrap">
    <table class="table"><thead><tr><th>Student</th><th class="num">Score</th><th>Status</th></tr></thead>
    <tbody><tr><td>Siti Rahmawati</td><td class="num">78</td><td><span class="badge badge-green">Released</span></td></tr><tr><td>Andi Saputra</td><td class="num">64</td><td><span class="badge badge-warning">Incomplete</span></td></tr></tbody></table>
  </div>
</div>

<dialog id="demo-dlg" aria-labelledby="demo-dlg-title">
  <form method="dialog">
    <div class="dialog-body"><h2 id="demo-dlg-title">Submit test?</h2><p>You have 3 unanswered questions and 2 flagged for review.</p></div>
    <div class="dialog-actions"><button class="btn btn-secondary" value="cancel">Keep working</button><button class="btn btn-primary" value="ok">Submit</button></div>
  </form>
</dialog>
