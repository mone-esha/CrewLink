(function () {
  'use strict';

  function setBusy(btn, busy) {
    if (busy) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>…';
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
    }
  }

  function updateCell(cell, data) {
    cell.dataset.checkedIn = data.checked_in_at ? '1' : '0';
    cell.dataset.checkedOut = data.checked_out_at ? '1' : '0';

    const state = cell.querySelector('.checkin-state');
    if (state) {
      if (data.checked_out_at) {
        state.textContent = 'Checked out at ' + formatTime(data.checked_out_at);
      } else if (data.checked_in_at) {
        state.textContent = 'Checked in at ' + formatTime(data.checked_in_at);
      } else {
        state.textContent = 'Not checked in';
      }
    }
    const inBtn  = cell.querySelector('[data-checkin="in"]');
    const outBtn = cell.querySelector('[data-checkin="out"]');
    if (inBtn)  inBtn.disabled  = !!data.checked_in_at;
    if (outBtn) outBtn.disabled = !data.checked_in_at || !!data.checked_out_at;
  }

  function formatTime(sql) {
    
    const d = new Date(sql.replace(' ', 'T'));
    if (isNaN(d)) return sql;
    return d.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
  }

  function showError(msg) {
    let box = document.getElementById('checkin-error');
    if (!box) {
      box = document.createElement('div');
      box.id = 'checkin-error';
      box.className = 'alert alert-danger';
      const table = document.querySelector('table');
      if (table) table.parentNode.insertBefore(box, table);
    }
    box.textContent = msg;
    box.style.display = 'block';
    clearTimeout(box._hide);
    box._hide = setTimeout(() => { box.style.display = 'none'; }, 5000);
  }

  async function doAction(cell, btn, action) {
    const appId = cell.dataset.applicationId;
    setBusy(btn, true);

    let response, data;
    try {
      response = await fetch('/api/checkin.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.CSRF_TOKEN
        },
        body: JSON.stringify({ application_id: parseInt(appId, 10), action: action })
      });
      data = await response.json().catch(() => null);
    } catch (err) {
      setBusy(btn, false);
      showError('Network error. Check your connection and try again.');
      return;
    }

    if (response.ok && data && data.ok) {
      setBusy(btn, false);
      updateCell(cell, data);
      return;
    }

    setBusy(btn, false);
    showError((data && data.error) || 'Something went wrong, try again.');
  }

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-checkin]');
    if (!btn) return;
    e.preventDefault();
    const cell = btn.closest('.checkin-cell');
    if (!cell) return;
    doAction(cell, btn, btn.dataset.checkin === 'in' ? 'checkin' : 'checkout');
  });

  
  document.querySelectorAll('.checkin-cell').forEach(cell => {
    const inBtn  = cell.querySelector('[data-checkin="in"]');
    const outBtn = cell.querySelector('[data-checkin="out"]');
    const ci = cell.dataset.checkedIn === '1';
    const co = cell.dataset.checkedOut === '1';
    if (inBtn)  inBtn.disabled  = ci;
    if (outBtn) outBtn.disabled = !ci || co;
  });
})();