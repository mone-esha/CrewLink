(function () {
  'use strict';

  const card = (id) => document.querySelector(`.card[data-ann-id="${id}"]`);

  function setBusy(btn, busy) {
    if (busy) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
    }
  }

  function showError(msg) {
    let box = document.getElementById('ann-error');
    if (!box) {
      box = document.createElement('div');
      box.id = 'ann-error';
      box.className = 'alert alert-danger';
      document.querySelector('h1').after(box);
    }
    box.textContent = msg;
    box.style.display = 'block';
    clearTimeout(box._t);
    box._t = setTimeout(() => { box.style.display = 'none'; }, 5000);
  }

  async function api(action, payload) {
    const res = await fetch('/api/announcement_action.php', {
      method: 'POST',
      headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.CSRF_TOKEN
        },
      body: JSON.stringify(Object.assign({ action }, payload))
    });
    let data = null;
    try { data = await res.json(); } catch (_) {}
    return { ok: res.ok, status: res.status, data };
  }

  
  async function togglePin(btn) {
    const id = btn.dataset.id;
    setBusy(btn, true);
    const { ok, data } = await api('pin', { announcement_id: id });
    setBusy(btn, false);
    if (!ok || !data || !data.ok) { showError((data && data.error) || 'Failed to pin.'); return; }
    const c = card(id);
    if (c) {
      c.dataset.pinned = data.is_pinned ? '1' : '0';
      const badge = c.querySelector('.pinned-badge');
      if (badge) badge.style.display = data.is_pinned ? '' : 'none';
      btn.textContent = data.is_pinned ? 'Unpin' : 'Pin';
    }
  }

  
  async function del(btn) {
    const id = btn.dataset.id;
    if (!confirm('Delete this announcement?')) return;
    setBusy(btn, true);
    const { ok, data } = await api('delete', { announcement_id: id });
    setBusy(btn, false);
    if (!ok || !data || !data.ok) { showError((data && data.error) || 'Failed to delete.'); return; }
    const c = card(id);
    if (c) c.remove();
  }

  
  function edit(btn) {
    const id = btn.dataset.id;
    const c = card(id);
    if (!c) return;
    const titleEl = c.querySelector('.ann-title');
    const bodyEl = c.querySelector('.ann-body');
    const tpl = document.getElementById('edit-tpl');
    const form = tpl.content.firstElementChild.cloneNode(true);
    form.querySelector('.ann-edit-title').value = titleEl.textContent.trim();
    form.querySelector('.ann-edit-body').value = bodyEl.textContent.trim();

    const actions = c.querySelector('[data-action="pin"]').parentElement;
    actions.style.display = 'none';
    titleEl.style.display = 'none';
    bodyEl.style.display = 'none';

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btnSave = form.querySelector('button[type="submit"]');
      setBusy(btnSave, true);
      const { ok, data } = await api('edit', {
        announcement_id: id,
        title: form.querySelector('.ann-edit-title').value.trim(),
        body: form.querySelector('.ann-edit-body').value.trim()
      });
      setBusy(btnSave, false);
      if (!ok || !data || !data.ok) { showError((data && data.error) || 'Failed to save.'); return; }
      titleEl.textContent = form.querySelector('.ann-edit-title').value.trim();
      bodyEl.textContent = form.querySelector('.ann-edit-body').value.trim();
      form.remove();
      actions.style.display = '';
      titleEl.style.display = '';
      bodyEl.style.display = '';
    });

    form.querySelector('[data-cancel]').addEventListener('click', () => {
      form.remove();
      actions.style.display = '';
      titleEl.style.display = '';
      bodyEl.style.display = '';
    });

    bodyEl.parentElement.insertBefore(form, bodyEl.nextSibling);
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-action]');
    if (!btn) return;
    e.preventDefault();
    const action = btn.dataset.action;
    if (action === 'pin') togglePin(btn);
    else if (action === 'delete') del(btn);
    else if (action === 'edit') edit(btn);
  });
})();