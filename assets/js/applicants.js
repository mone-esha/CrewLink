(function () {
  'use strict';

  function setBusy(btn, busy) {
    if (busy) {
      btn.dataset.originalHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML =
        '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>…';
    } else {
      btn.disabled = false;
      if (btn.dataset.originalHtml) btn.innerHTML = btn.dataset.originalHtml;
    }
  }

  function updateRoleSummary(slotsLeft) {
    const el = document.getElementById('role-slots-left');
    if (!el) return;
    el.textContent = slotsLeft + ' slot' + (slotsLeft === 1 ? '' : 's') + ' left';
    if (slotsLeft === 0) {
      el.classList.remove('text-success');
      el.classList.add('text-danger');
    }
  }

  async function decide(applicationId, decision, btn) {
    const row = btn.closest('tr');
    const actionCell = row.querySelector('.action-cell');
    const badgeCell = row.querySelector('.status-cell .badge');

    setBusy(btn, true);
    
    const sibling = actionCell.querySelector(
      decision === 'accept' ? '[data-decision="reject"]' : '[data-decision="accept"]'
    );
    if (sibling) sibling.disabled = true;

    let response, data;
    try {
      response = await fetch('/api/application_decide.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.CSRF_TOKEN
        },
        body: JSON.stringify({ application_id: applicationId, decision: decision })
      });
      data = await response.json().catch(() => null);
    } catch (err) {
      
      setBusy(btn, false);
      if (sibling) sibling.disabled = false;
      showError('Network error. Check your connection and try again.');
      return;
    }

    if (response.ok && data && data.ok) {
      
      if (badgeCell) {
        badgeCell.textContent = data.status;
        badgeCell.className = 'badge bg-' + (data.status === 'accepted' ? 'success' : 'danger');
      }
      
      actionCell.innerHTML = '<span class="text-muted small">—</span>';
      
      if (data.status === 'accepted') {
        updateRoleSummary(data.slots_left);
      }
      return;
    }

    
    setBusy(btn, false);
    if (sibling) sibling.disabled = false;

    let msg = (data && data.error) || 'Something went wrong. Try again.';
    if (response.status === 409) {
      msg = (data && data.error) || 'This application can no longer be decided.';
    }
    showError(msg);

    
    if (response.status === 409 && /full/i.test(msg)) {
      setTimeout(() => window.location.reload(), 1200);
    }
  }

  function showError(msg) {
    let box = document.getElementById('decide-error');
    if (!box) {
      box = document.createElement('div');
      box.id = 'decide-error';
      box.className = 'alert alert-danger';
      const table = document.querySelector('table');
      if (table) table.parentNode.insertBefore(box, table);
    }
    box.textContent = msg;
    box.style.display = 'block';
    clearTimeout(box._hide);
    box._hide = setTimeout(() => { box.style.display = 'none'; }, 5000);
  }

  document.addEventListener('click', function (e) {
    const btn = e.target.closest('[data-decision]');
    if (!btn) return;
    e.preventDefault();

    const applicationId = parseInt(btn.dataset.applicationId, 10);
    const decision = btn.dataset.decision;
    if (!applicationId || (decision !== 'accept' && decision !== 'reject')) return;

    decide(applicationId, decision, btn);
  });
})();