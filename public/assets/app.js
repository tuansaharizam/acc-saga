(function(){
  const cmd = document.getElementById('cmd');
  const openBtn = document.getElementById('cmdOpen');
  const input = document.getElementById('cmdInput');
  const list = document.getElementById('cmdList');

  function open(){
    if(!cmd) return;
    cmd.classList.add('is-open');
    cmd.setAttribute('aria-hidden','false');
    setTimeout(()=>{ input && input.focus(); }, 0);
  }

  function close(){
    if(!cmd) return;
    cmd.classList.remove('is-open');
    cmd.setAttribute('aria-hidden','true');
    if(input) input.value='';
    filter('');
  }

  function filter(q){
    if(!list) return;
    const term = (q || '').toLowerCase();
    list.querySelectorAll('a').forEach(a=>{
      const show = a.textContent.toLowerCase().includes(term);
      a.style.display = show ? '' : 'none';
    });
  }

  if(openBtn){
    openBtn.addEventListener('click', open);
  }

  document.addEventListener('keydown', (e)=>{
    const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
    const ctrlOrCmd = isMac ? e.metaKey : e.ctrlKey;

    if(ctrlOrCmd && e.key.toLowerCase() === 'k'){
      e.preventDefault();
      open();
    }

    if(e.key === 'Escape'){
      close();
    }
  });

  document.querySelectorAll('[data-cmd-close]').forEach(el=>{
    el.addEventListener('click', close);
  });

  if(input){
    input.addEventListener('input', ()=> filter(input.value));
  }
})();

// ==========================================================
// Sidebar collapse (minimal) + popover via CSS
// ==========================================================
(function(){
  const app = document.getElementById('appShell');
  const btns = document.querySelectorAll('.js-sidebar-toggle');
  if(!app || !btns || btns.length === 0) return;

  const key = 'pbt_sidebar_collapsed';
  function apply(val){
    if(val) app.classList.add('is-collapsed');
    else app.classList.remove('is-collapsed');
  }

  // init
  let saved = null;
  try { saved = localStorage.getItem(key); } catch(e) { saved = null; }
  apply(saved === '1');

  document.querySelectorAll('.sidebar .nav-item, .sidebar .nav-summary').forEach(function(el){
    if(!el.getAttribute('title') && el.dataset && el.dataset.title){
      el.setAttribute('title', el.dataset.title);
    }
  });

  btns.forEach(btn => {
    btn.addEventListener('click', function(){
      const now = !app.classList.contains('is-collapsed');
      apply(now);
      try { localStorage.setItem(key, now ? '1' : '0'); } catch(e) {}
    });
  });
})();


// ==========================================================
// Vendor UI (Select2 + DataTables)
// ==========================================================
(function($){
  if(!$) return;

  function initSelect2(ctx){
    if(!$.fn.select2) return;
    const $root = ctx ? $(ctx) : $(document);

    $root.find('select.select, select.select2').each(function(){
      const $el = $(this);
      if($el.data('select2')) return;

      const isTopbar = $el.hasClass('select-topbar');

      $el.select2({
        width: 'resolve',
        minimumResultsForSearch: 8,
        dropdownCssClass: isTopbar ? 'select2-topbar-dark' : '',
        selectionCssClass: isTopbar ? 'select2-topbar-dark' : ''
      });
    });
  }

  function parseJsonAttr($el, name){
    const raw = ($el.attr('data-' + name) || '').trim();
    if(!raw) return null;

    // 1) Try normal JSON.
    try { return JSON.parse(raw); } catch(e) {}

    // 2) Try to unescape \" which is often used inside HTML attrs.
    try {
      const cleaned = raw.replace(/\\"/g, '"');
      return JSON.parse(cleaned);
    } catch(e) {}

    return null;
  }

  
  // Apply server-rendered toolbar configs (<script class="tt-config">) to the nearest table.
  function applyTableToolbarConfigs(){
    document.querySelectorAll('script.tt-config').forEach(function(s){
      let cfg = null;
      try { cfg = JSON.parse(s.textContent || '{}'); } catch(e) { cfg = null; }
      if(!cfg) return;

      const tid = (s.getAttribute('data-table-id') || '').trim();
      let tbl = null;
      if(tid){
        tbl = document.getElementById(tid);
      }
      if(!tbl){
        let n = s.nextElementSibling;
        while(n && n.tagName !== 'TABLE'){ n = n.nextElementSibling; }
        tbl = n;
      }
      if(!tbl) return;

      if(cfg.filters) tbl.setAttribute('data-filters', JSON.stringify(cfg.filters));
      if(cfg.quick) tbl.setAttribute('data-quick', JSON.stringify(cfg.quick));
    });
  }

  function addToolbarFilters(dt, $tbl){
    const filters = parseJsonAttr($tbl, 'filters');
    if(!Array.isArray(filters) || filters.length === 0) return;

    const $wrap = $tbl.closest('.dataTables_wrapper');
    const $filtersBox = $wrap.find('.tt-filters');
    if($filtersBox.length === 0) return;

    // Cari indeks kolum berdasarkan nama/label (fallback jika f.column tiada)
    function findColIndex(f){
      const explicit = (f && typeof f.column === 'number') ? f.column : null;
      if(explicit !== null) return explicit;

      const name = (f && f.name) ? String(f.name).toLowerCase() : '';
      const label = (f && f.label) ? String(f.label).toLowerCase() : '';

      const headers = [];
      $tbl.find('thead th').each(function(){
        headers.push(String($(this).text() || '').trim().toLowerCase());
      });

      const candidates = [];
      if(name) candidates.push(name);
      if(label) candidates.push(label);

      for(let i=0;i<headers.length;i++){
        const h = headers[i];
        for(const c of candidates){
          if(!c) continue;
          if(h === c || h.includes(c) || c.includes(h)) return i;
        }
      }
      return null;
    }

    filters.forEach(function(f){
      const label = (f && f.label) ? String(f.label) : 'Tapis';
      const col = findColIndex(f);
      const opts = (f && Array.isArray(f.options)) ? f.options : [];
      if(col === null) return;

      const $grp = $('<div class="tt-filter"></div>');
      const $lab = $('<span class="filter-label"></span>').text(label + ':');
      const $sel = $('<select class="select select--sm"></select>');

      // Options
      if(opts.length > 0){
        opts.forEach(function(o){
          const val = (o === null || typeof o === 'undefined') ? '' : String(o);
          $sel.append($('<option></option>').attr('value', val).text(val === '' ? 'Semua' : val));
        });
      }else{
        // Fallback: derive unique values from DT column
        const uniq = {};
        dt.column(col).data().each(function(v){
          const s = String(v ?? '').trim();
          if(s !== '') uniq[s] = true;
        });
        $sel.append($('<option></option>').attr('value','').text('Semua'));
        Object.keys(uniq).sort().forEach(function(v){
          $sel.append($('<option></option>').attr('value', v).text(v));
        });
      }

      $sel.on('change', function(){
        const val = $(this).val() ? String($(this).val()) : '';
        dt.column(col).search(val).draw();
      });

      $grp.append($lab).append($sel);
      $filtersBox.append($grp);
    });
  }

  function addToolbarQuickActions(dt, $tbl){
    const actions = parseJsonAttr($tbl, 'quick');
    if(!Array.isArray(actions) || actions.length === 0) return;

    const $wrap = $tbl.closest('.dataTables_wrapper');
    const $box = $wrap.find('.tt-quick');
    if($box.length === 0) return;

    actions.forEach(function(a){
      if(!a) return;
      const text = String(a.text ?? 'Aksi');
      const href = a.href ? String(a.href) : null;
      const action = a.action ? String(a.action) : null;
      const target = a.target ? String(a.target) : null;
      const msg = a.message ? String(a.message) : 'Mockup.';
      const style = String(a.class ?? '').toLowerCase();

      const cls = ['btn','btn-sm'];
      if(style === 'primary') cls.push('btn-primary');
      if(style === 'secondary') cls.push('btn-outline-secondary');
      if(style === 'success') cls.push('btn-outline-success');
      if(style === 'info') cls.push('btn-outline-primary');
      if(style === 'dark') cls.push('btn-outline-dark');
      if(style === 'ghost') cls.push('btn-ghost');
      if(style === 'danger') cls.push('btn-danger');

      const $btn = href
        ? $('<a/>').attr('href', href)
        : $('<button/>').attr('type', 'button');

      $btn.addClass(cls.join(' ')).text(text);

      if(action){
        $btn.on('click', function(e){
          // prevent anchor default if action is provided
          if(href) e.preventDefault();

          if(action === 'alert'){
            window.alert(msg);
            return;
          }

          if(action === 'scrollTo'){
            const sel = target || 'body';
            const el = document.querySelector(sel);
            if(el){
              el.scrollIntoView({behavior:'smooth', block:'start'});
            }
            return;
          }

          if(action === 'addRow' || action === 'trimRows'){
            window.alert('Mockup: aksi ini akan diaktifkan kemudian.');
            return;
          }

          // default
          window.alert('Mockup: aksi tidak disokong.');
        });
      }

      $box.append($btn);
    });
  }

  function initEnhancedTable($tbl){
    if(!$tbl || $tbl.length === 0) return null;

    // skip kalau ditanda manual
    if($tbl.attr('data-no-dt') === '1') return null;
    if(!$.fn.DataTable) return null;
    if($.fn.dataTable.isDataTable($tbl[0])) return $tbl.DataTable();

    const isEntryGrid = $tbl.find('input, select, textarea').length > 0;

    const domToolbar = "<'table-toolbar'<'tt-left'<'tt-filters'><'tt-search'f>><'tt-right'<'tt-quick'><'tt-export'B>>>";

    const dtOpts = {
      paging: !isEntryGrid,
      pageLength: 10,
      lengthChange: false,
      searching: true,
      ordering: true,
      info: !isEntryGrid,
      autoWidth: false,
      dom: isEntryGrid ? (domToolbar + "rt") : (domToolbar + "rt<'dt-bottom'ip>"),
      buttons: [
        { extend: 'copy', text: 'Salin', className: 'btn btn-sm btn-outline-secondary' },
        { extend: 'csv', text: 'CSV', className: 'btn btn-sm btn-outline-primary' },
        { extend: 'excel', text: 'Excel', className: 'btn btn-sm btn-outline-success' },
        { extend: 'print', text: 'Cetak', className: 'btn btn-sm btn-outline-dark' }
      ],
      language: {
        search: '',
        searchPlaceholder: 'Cari…',
        emptyTable: 'Tiada rekod.',
        info: '_START_–_END_ daripada _TOTAL_ rekod',
        infoEmpty: '0 rekod',
        zeroRecords: 'Tiada rekod padanan.',
        paginate: {
          previous: 'Sebelum',
          next: 'Seterusnya'
        }
      }
    };

    const dt = $tbl.DataTable(dtOpts);

    // Inject standard toolbar elements
    addToolbarFilters(dt, $tbl);
    addToolbarQuickActions(dt, $tbl);

    // Ensure select2 in table wrapper
    initSelect2($tbl.closest('.dataTables_wrapper'));

    return dt;
  }

  $(function(){
    applyTableToolbarConfigs();
    initSelect2(document);

    // DataTables untuk semua jadual
    $('table.table').each(function(){
      initEnhancedTable($(this));
    });
  });

})(window.jQuery);

// ==========================================================
// Program & Bajet: toggle UI (Implikasi Kewangan)
// ==========================================================
(function(){
  function apply(){
    const block = document.getElementById('budgetBlock');
    if(!block) return;
    const checked = document.querySelector('input[name="implikasi"]:checked');
    const val = checked ? String(checked.value || '') : '';
    block.style.display = (val === 'Ada') ? '' : 'none';
  }

  document.addEventListener('change', function(e){
    if(e && e.target && e.target.name === 'implikasi') apply();
  });

  document.addEventListener('DOMContentLoaded', apply);
  // DOMContentLoaded mungkin telah berlalu (jika script di hujung) – apply segera.
  apply();
})();
