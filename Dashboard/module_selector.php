<?php
// module_selector.php (vanilla JS, no jQuery)
// session_start(); // if you need session
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1"/>
<title>Module Selector (vanilla JS)</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
<style>
  body { background:#f8f9fa; padding:18px; }
  .small-card { font-size:0.92rem; padding:8px; }
  .compact-card { margin-bottom:6px; position:relative; padding-top:1.4rem; }
  .compact-card .remove-btn { position:absolute; top:6px; right:6px; width:28px; height:28px; padding:0; }
  table th.sortable { cursor:pointer; user-select:none; }
  .controls-row .form-control, .controls-row .form-select { min-height:38px; }
  #modulesTable tbody tr td { vertical-align: middle; }
  #selectedModuleCard .card-body { padding:0.6rem 0.9rem; }
  .btn-sm { padding:.25rem .4rem; font-size:.78rem; }
</style>
</head>
<body>

<div class="container" style="max-width:980px">
  <h2 class="">Select Module</h3>

  <!-- Selected module card -->
  <div id="selectedModuleCard" class="card mb-3 d-none small-card compact-card">
    <div class="card-body d-flex justify-content-between align-items-start">
      <div>
        <strong id="sel_name"></strong>
        <div class="text-muted small">Code: <span id="sel_code"></span> — Credits: <span id="sel_credits"></span></div>
        <div class="text-muted small">Year: <span id="sel_year"></span>, Sem: <span id="sel_semester"></span></div>
        <div class="text-muted small">Program ID: <span id="sel_program"></span></div>
      </div>
      <div class="text-end">
        <button id="changeModuleBtn" class="btn btn-sm btn-outline-primary">Change</button>
      </div>
    </div>
  </div>

  <!-- Controls + table wrapper -->
  <div id="moduleControls">
    <div class="row g-2 controls-row mb-2">
      <div class="col-md-4">
        <input id="searchInput" class="form-control" placeholder="Search name / code / year / semester..." />
      </div>
      <div class="col-md-3">
        <select id="programFilter" class="form-select">
          <option value="0">All programs</option>
        </select>
      </div>
      <div class="col-md-2">
        <select id="yearFilter" class="form-select">
          <option value="">All years</option>
          <option>1</option><option>2</option><option>3</option><option>4</option>
        </select>
      </div>
      <div class="col-md-2">
        <select id="semesterFilter" class="form-select">
          <option value="">All semesters</option>
          <option>1</option><option>2</option>
        </select>
      </div>
      <div class="col-md-1 text-end">
        <button id="refreshBtn" class="btn btn-outline-secondary btn-sm">Refresh</button>
      </div>
    </div>

    <div class="table-responsive mb-2">
      <table class="table table-sm table-striped table-bordered" id="modulesTable">
        <thead class="table-light">
          <tr>
            <th class="sortable" data-field="name">Name <span class="sort-indicator"></span></th>
            <th class="sortable" data-field="credits">Credits <span class="sort-indicator"></span></th>
            <th class="sortable" data-field="code">Code <span class="sort-indicator"></span></th>
            <th class="sortable" data-field="year">Year <span class="sort-indicator"></span></th>
            <th class="sortable" data-field="semester">Semester <span class="sort-indicator"></span></th>
            <th>Program ID</th>
            <th style="width:100px">Action</th>
          </tr>
        </thead>
        <tbody id="modulesTbody"></tbody>
      </table>
    </div>

    <nav><ul id="pagination" class="pagination pagination-sm justify-content-center"></ul></nav>
  </div>
</div>

<script>
(() => {
  // config & state
  const perPage = 10;
  let page = 1, pages = 1;
  let search = '', program_id = 0, year = '', semester = '';
  let sortField = 'name', sortOrder = 'asc'; // asc|desc
  let debounceTimer = null;

  // DOM refs
  const el = id => document.getElementById(id);
  const modulesTbody = el('modulesTbody');
  const paginationEl = el('pagination');
  const searchInput = el('searchInput');
  const programFilter = el('programFilter');
  const yearFilter = el('yearFilter');
  const semesterFilter = el('semesterFilter');
  const refreshBtn = el('refreshBtn');
  const selectedCard = el('selectedModuleCard');
  const changeBtn = el('changeModuleBtn');
  const moduleControls = el('moduleControls');

  // module map: id -> module object (so selection via delegation is easy)
  const moduleMap = new Map();

  // load programs into dropdown
  function loadPrograms(){
    fetch('get_programs.php', {cache:'no-cache'})
      .then(r => r.json())
      .then(j => {
        if(j && j.success && Array.isArray(j.data)){
          j.data.forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.textContent = p.name;
            programFilter.appendChild(opt);
          });
        }
      }).catch(() => {/* ignore */});
  }

  // update sort indicators in headers
  function updateSortIndicators(){
    document.querySelectorAll('th.sortable').forEach(th => {
      const f = th.dataset.field;
      const sp = th.querySelector('.sort-indicator');
      if(!sp) return;
      sp.textContent = (f === sortField) ? (sortOrder === 'asc' ? ' ▲' : ' ▼') : '';
    });
  }

  // load modules via AJAX
  function loadModules(){
    const params = new URLSearchParams({
      page, perPage,
      search: search || '',
      program_id: program_id || 0,
      year: year || '',
      semester: semester || '',
      sortField, sortOrder
    });

    // show loading row
    modulesTbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">Loading…</td></tr>';

    fetch('get_modules.php?' + params.toString(), {cache:'no-cache'})
      .then(r => r.json())
      .then(json => {
        if(!json || !json.success){
          modulesTbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Failed to load modules</td></tr>';
          return;
        }
        const data = json.data || [];
        const total = json.total || 0;
        pages = json.pages || 1;

        moduleMap.clear();
        modulesTbody.innerHTML = '';

        if(data.length === 0){
          modulesTbody.innerHTML = '<tr><td colspan="7" class="text-center">No modules found.</td></tr>';
        } else {
          // build rows
          for(const m of data){
            moduleMap.set(String(m.id), m);
            const tr = document.createElement('tr');

            const tdName = document.createElement('td'); tdName.textContent = m.name; tr.appendChild(tdName);
            const tdCredits = document.createElement('td'); tdCredits.textContent = m.credits; tr.appendChild(tdCredits);
            const tdCode = document.createElement('td'); tdCode.textContent = m.code; tr.appendChild(tdCode);
            const tdYear = document.createElement('td'); tdYear.textContent = m.year; tr.appendChild(tdYear);
            const tdSem = document.createElement('td'); tdSem.textContent = m.semester; tr.appendChild(tdSem);
            const tdProg = document.createElement('td'); tdProg.textContent = m.program_id; tr.appendChild(tdProg);

            const tdAct = document.createElement('td');
            const btn = document.createElement('button');
            btn.className = 'btn btn-sm btn-primary select-btn';
            btn.type = 'button';
            btn.dataset.id = m.id;
            btn.textContent = 'Select';
            tdAct.appendChild(btn);
            tr.appendChild(tdAct);

            modulesTbody.appendChild(tr);
          }
        }

        renderPagination();
        updateSortIndicators();
      })
      .catch(err => {
        console.error(err);
        modulesTbody.innerHTML = '<tr><td colspan="7" class="text-center text-danger">Error loading modules</td></tr>';
      });
  }

  // pagination rendering (compact)
  function renderPagination(){
    paginationEl.innerHTML = '';
    const createItem = (p, label, disabled=false, active=false) => {
      const li = document.createElement('li');
      li.className = 'page-item' + (disabled ? ' disabled' : '') + (active ? ' active' : '');
      const a = document.createElement('a');
      a.className = 'page-link';
      a.href = '#';
      a.dataset.page = p;
      a.textContent = label;
      a.addEventListener('click', (e) => {
        e.preventDefault();
        const np = Number(a.dataset.page);
        if(!disabled && np >= 1 && np <= pages && np !== page){ page = np; loadModules(); }
      });
      li.appendChild(a);
      return li;
    };

    paginationEl.appendChild(createItem(Math.max(1,page-1), '‹', page<=1));
    let start = Math.max(1, page-2);
    let end = Math.min(pages, start+4);
    if(end - start < 4) start = Math.max(1, end-4);
    for(let p = start; p <= end; p++){
      paginationEl.appendChild(createItem(p, p, false, p === page));
    }
    paginationEl.appendChild(createItem(Math.min(pages,page+1), '›', page>=pages));
  }

  // render selected module card; hide controls if selected
  function renderSelectedModule(){
    const s = localStorage.getItem('selectedModule');
    if(!s){
      selectedCard.classList.add('d-none');
      moduleControls.style.display = ''; // show controls & table
      return;
    }
    try {
      const m = JSON.parse(s);
      el('sel_name').textContent = m.name || '';
      el('sel_code').textContent = m.code || '';
      el('sel_credits').textContent = m.credits || '';
      el('sel_year').textContent = m.year || '';
      el('sel_semester').textContent = m.semester || '';
      el('sel_program').textContent = m.program_id || '';
      selectedCard.classList.remove('d-none');
      moduleControls.style.display = 'none'; // hide table + controls
    } catch(e) {
      console.error('Invalid selectedModule data', e);
      localStorage.removeItem('selectedModule');
      selectedCard.classList.add('d-none');
      moduleControls.style.display = '';
    }
  }

  // event bindings
  // delegated click for Select buttons
  modulesTbody.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.select-btn');
    if(!btn) return;
    const id = String(btn.dataset.id);
    const mod = moduleMap.get(id);
    if(!mod) return;
    localStorage.setItem('selectedModule', JSON.stringify(mod));
    renderSelectedModule();
    // Do NOT show table again - per request
  });

  // change button
  changeBtn.addEventListener('click', () => {
    localStorage.removeItem('selectedModule');
    renderSelectedModule();
    page = 1;
    loadModules();
  });

  // search debounce
  searchInput.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      search = searchInput.value.trim();
      page = 1;
      loadModules();
    }, 300);
  });

  // filters
  programFilter.addEventListener('change', () => { program_id = parseInt(programFilter.value || 0); page = 1; loadModules(); });
  yearFilter.addEventListener('change', () => { year = yearFilter.value || ''; page = 1; loadModules(); });
  semesterFilter.addEventListener('change', () => { semester = semesterFilter.value || ''; page = 1; loadModules(); });

  // refresh
  refreshBtn.addEventListener('click', () => { loadModules(); });

  // sorting (click header)
  document.querySelectorAll('th.sortable').forEach(th => {
    th.addEventListener('click', () => {
      const f = th.dataset.field;
      if(sortField === f) sortOrder = (sortOrder === 'asc' ? 'desc' : 'asc');
      else { sortField = f; sortOrder = 'asc'; }
      page = 1;
      loadModules();
    });
  });

  // init
  loadPrograms();
  renderSelectedModule();
  if(!localStorage.getItem('selectedModule')) loadModules();

})();
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
