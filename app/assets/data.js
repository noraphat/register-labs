/* Data page: table browser + SELECT editor. Ported from noraphat.dev sql-lab.js. */
(() => {
  'use strict';
  const app = document.getElementById('data-app');
  if (!app) return;

  const DEFAULT_SORT = { members: 'updated_at', flows: 'created_at' };
  const state = { table: 'members', page: 1, pages: 1, sort: 'updated_at', direction: 'desc', q: '' };
  const $ = (id) => document.getElementById(id);
  const browserState = $('browser-state');
  const browserWrap = $('browser-table');
  const queryState = $('query-state');
  const queryWrap = $('query-result');
  const editor = $('sql-editor');

  const STATE_CLASS = {
    '': 'text-muted-foreground',
    empty: 'text-muted-foreground',
    error: 'border border-destructive/30 bg-destructive/10 text-destructive',
    success: 'text-primary',
  };
  function setStatus(el, message, kind = '') {
    el.textContent = message;
    el.className = `rounded-lg px-3 py-2 text-sm ${STATE_CLASS[kind] || STATE_CLASS['']}`;
    el.dataset.kind = kind;
    el.hidden = false;
  }

  function displayValue(value) {
    if (value === null || value === undefined) return 'NULL';
    if (typeof value === 'boolean') return value ? 'true' : 'false';
    return String(value);
  }

  function makeTable(columns, rows, sortable = false) {
    const table = document.createElement('table');
    table.className = 'table min-w-full whitespace-nowrap';
    const head = table.createTHead().insertRow();
    columns.forEach((column) => {
      const th = document.createElement('th');
      th.className = 'px-3';
      if (sortable) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'font-medium hover:text-foreground';
        button.textContent = column + (state.sort === column ? (state.direction === 'asc' ? ' ↑' : ' ↓') : '');
        button.addEventListener('click', () => {
          if (state.sort === column) state.direction = state.direction === 'asc' ? 'desc' : 'asc';
          else { state.sort = column; state.direction = 'asc'; }
          state.page = 1;
          loadTable();
        });
        th.append(button);
      } else th.textContent = column;
      head.append(th);
    });
    const tbody = table.createTBody();
    rows.forEach((row) => {
      const tr = tbody.insertRow();
      tr.dataset.testid = 'data-row';
      columns.forEach((column) => {
        const td = tr.insertCell();
        const value = row[column];
        td.className = 'px-3 font-mono text-xs';
        td.dataset.column = column;
        td.textContent = displayValue(value);
        if (value === null || value === undefined) td.classList.add('italic', 'text-muted-foreground');
        if (value === true) td.classList.add('text-primary');
        if (value === false) td.classList.add('text-destructive');
      });
    });
    return table;
  }

  function showSchema(schema) {
    const root = $('table-schema');
    root.replaceChildren();
    schema.forEach((column) => {
      const item = document.createElement('span');
      item.className = 'badge badge-muted font-mono';
      item.textContent = `${column.name}: ${column.type}`;
      root.append(item);
    });
  }

  async function loadTable() {
    setStatus(browserState, 'กำลังโหลดข้อมูล…');
    browserWrap.hidden = true;
    $('pagination').hidden = true;
    const params = new URLSearchParams({ table: state.table, page: String(state.page), per_page: '10', sort: state.sort, direction: state.direction });
    if (state.q) params.set('q', state.q);
    try {
      const response = await fetch(`api/table.php?${params}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
      const json = await response.json();
      if (!response.ok) throw new Error(json.error?.message || 'โหลดข้อมูลไม่สำเร็จ');
      const data = json.data;
      state.page = data.page;
      state.pages = data.pages;
      $('current-table').textContent = data.table;
      showSchema(data.schema);
      browserWrap.replaceChildren();
      if (data.rows.length === 0) {
        setStatus(browserState, state.q ? 'ไม่พบแถวที่ตรงกับคำค้น' : 'ยังไม่มีข้อมูลจากเบราว์เซอร์นี้ ลองสมัครสมาชิกในเวอร์ชันใดก็ได้ก่อน', 'empty');
      } else {
        browserState.hidden = true;
        browserWrap.append(makeTable(data.columns, data.rows, true));
        browserWrap.hidden = false;
      }
      $('page-info').textContent = `${data.total} แถว · หน้า ${data.page} / ${data.pages}`;
      $('page-prev').disabled = data.page <= 1;
      $('page-next').disabled = data.page >= data.pages;
      $('pagination').hidden = false;
    } catch (error) {
      setStatus(browserState, error.message || 'โหลดข้อมูลไม่สำเร็จ', 'error');
    }
  }

  async function runQuery() {
    const sql = editor.value.trim();
    setStatus(queryState, 'กำลังตรวจและรัน query…');
    queryWrap.hidden = true;
    $('sql-run').disabled = true;
    try {
      const response = await fetch('api/query.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ sql }),
      });
      const json = await response.json();
      if (!response.ok) throw new Error(json.error?.message || 'Query ถูกปฏิเสธ');
      const data = json.data;
      queryWrap.replaceChildren();
      const summary = document.createElement('p');
      summary.className = 'mb-2 text-xs text-muted-foreground';
      summary.dataset.testid = 'result-summary';
      summary.textContent = `${data.row_count} แถว · ตรงเงื่อนไข ${data.matched_count} · ${data.duration_ms} ms · ${data.table}`;
      queryWrap.append(summary);
      if (data.rows.length) {
        const scroll = document.createElement('div');
        scroll.className = 'overflow-x-auto';
        scroll.append(makeTable(data.columns, data.rows));
        queryWrap.append(scroll);
      } else {
        const empty = document.createElement('p');
        empty.className = 'text-sm text-muted-foreground';
        empty.textContent = 'Query ถูกต้อง แต่ไม่มีแถวที่ตรงเงื่อนไข';
        queryWrap.append(empty);
      }
      queryWrap.hidden = false;
      setStatus(queryState, 'รันสำเร็จ', 'success');
    } catch (error) {
      setStatus(queryState, error.message || 'รัน query ไม่สำเร็จ', 'error');
    } finally {
      $('sql-run').disabled = false;
    }
  }

  async function admin(body) {
    const response = await fetch('api/admin.php', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify(body),
    });
    const json = await response.json();
    if (!response.ok) throw new Error(json.error?.message || 'ไม่สำเร็จ');
    window.location.reload();
  }

  document.querySelectorAll('[data-table-name]').forEach((button) => button.addEventListener('click', () => {
    document.querySelectorAll('[data-table-name]').forEach((b) => {
      const active = b === button;
      b.setAttribute('aria-pressed', active ? 'true' : 'false');
      b.classList.toggle('bg-primary-soft', active);
    });
    state.table = button.dataset.tableName;
    state.page = 1;
    state.sort = DEFAULT_SORT[state.table];
    state.direction = 'desc';
    state.q = '';
    $('browser-search').value = '';
    loadTable();
  }));
  document.querySelectorAll('[data-sql-example]').forEach((button) => button.addEventListener('click', () => {
    editor.value = button.dataset.sqlExample;
    editor.dispatchEvent(new Event('input'));
    editor.focus();
  }));
  let searchTimer;
  $('browser-search').addEventListener('input', (event) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { state.q = event.target.value.trim(); state.page = 1; loadTable(); }, 250);
  });
  $('browser-refresh').addEventListener('click', loadTable);
  $('page-prev').addEventListener('click', () => { if (state.page > 1) { state.page--; loadTable(); } });
  $('page-next').addEventListener('click', () => { if (state.page < state.pages) { state.page++; loadTable(); } });
  $('sql-run').addEventListener('click', runQuery);
  $('sql-clear').addEventListener('click', () => { editor.value = ''; editor.dispatchEvent(new Event('input')); editor.focus(); });
  editor.addEventListener('keydown', (event) => { if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') { event.preventDefault(); runQuery(); } });
  editor.addEventListener('input', () => { $('sql-char-count').textContent = `${new TextEncoder().encode(editor.value).length} / ${editor.maxLength} bytes`; });
  editor.dispatchEvent(new Event('input'));

  const adminForm = $('admin-form');
  if (adminForm) {
    adminForm.addEventListener('submit', (event) => {
      event.preventDefault();
      admin({ key: adminForm.elements.key.value }).catch((error) => setStatus($('admin-state'), error.message, 'error'));
    });
  }
  const adminLeave = $('admin-leave');
  if (adminLeave) adminLeave.addEventListener('click', () => admin({ logout: true }));

  loadTable();
})();
