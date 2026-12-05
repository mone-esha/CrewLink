(function () {
  'use strict';

  const form    = document.getElementById('assistant-form');
  const input   = document.getElementById('assistant-input');
  const btn     = document.getElementById('assistant-btn');
  const spinner = document.getElementById('assistant-spinner');
  const out     = document.getElementById('assistant-result');

  
  let originalMessage = '';
  let followUpPending = false;

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, c => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
  }

  function clearFollowUp() {
    followUpPending = false;
    originalMessage = '';
    const box = document.getElementById('assistant-followup');
    if (box) box.remove();
  }

  function renderFollowUp(question) {
    followUpPending = true;
    
    const old = document.getElementById('assistant-followup');
    if (old) old.remove();

    const box = document.createElement('div');
    box.id = 'assistant-followup';
    box.className = 'card mb-3 border-primary';
    box.innerHTML = `
      <div class="card-body">
        <p class="mb-2"><strong>Assistant:</strong> ${escapeHtml(question)}</p>
        <div class="input-group">
          <input type="text" id="followup-input" class="form-control"
                 placeholder="Type your answer…">
          <button type="button" id="followup-send" class="btn btn-primary">Send</button>
          <button type="button" id="followup-cancel" class="btn btn-outline-secondary">Cancel</button>
        </div>
      </div>`;
    out.parentNode.insertBefore(box, out);

    const fInput = document.getElementById('followup-input');
    fInput.focus();
    fInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('followup-send').click();
      }
    });
    document.getElementById('followup-send').addEventListener('click', () => {
      const answer = fInput.value.trim();
      if (!answer) return;
      box.remove();
      submit(originalMessage + ' ' + answer);
    });
    document.getElementById('followup-cancel').addEventListener('click', () => {
      box.remove();
      clearFollowUp();
    });
  }

  function render(data) {
    let html = '';

    
    if (data.message) {
      html += `<div class="alert alert-info">${escapeHtml(data.message)}</div>`;
    }

    
    if (data.suggestions && data.suggestions.length) {
      html += data.suggestions.map(s => `
        <div class="card mb-2">
          <div class="card-body">
            <h5 class="card-title mb-1">${escapeHtml(s.role)} — ${escapeHtml(s.event)}</h5>
            <p class="mb-1 text-muted">${escapeHtml(s.shift)} · ${s.slots_left} slot(s) left</p>
            <p class="mb-2">${escapeHtml(s.reason)}</p>
            <button class="btn btn-sm btn-success apply-btn" data-role-id="${s.role_id}">Apply</button>
          </div>
        </div>`).join('');
    }

    if (!html) {
      html = '<div class="alert alert-info">No matching roles right now.</div>';
    }
    out.innerHTML = html;

    out.querySelectorAll('.apply-btn').forEach(b =>
      b.addEventListener('click', () => applyToRole(b.dataset.roleId, b)));

    
    if (data.follow_up) {
      renderFollowUp(data.follow_up);
    } else if (!data.message || !data.message.includes('unavailable')) {
      
      clearFollowUp();
    }
  }

  async function applyToRole(roleId, button) {
    button.disabled = true;
    button.textContent = 'Applying…';
    try {
      const res = await fetch('/?page=apply', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
          role_id: roleId,
          csrf_token: window.CSRF_TOKEN
        })
      });
      button.textContent = 'Applied';
      button.classList.replace('btn-success', 'btn-secondary');
    } catch (err) {
      button.disabled = false;
      button.textContent = 'Apply';
      alert('Could not apply. Try again.');
    }
  }

  async function submit(text) {
    originalMessage = text;
    btn.disabled = true;
    spinner.classList.remove('d-none');
    out.innerHTML = '';

    try {
      const res = await fetch('/api/assistant.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.CSRF_TOKEN
        },
        body: JSON.stringify({ message: text })
      });

      let data = null;
      try { data = await res.json(); } catch (_) {}

      if (!res.ok) {
        
        const msg = (data && (data.error || data.message)) || 'Request failed (' + res.status + ').';
        throw new Error(msg);
      }
      if (!data) throw new Error('Empty response from server.');

      render(data);
    } catch (err) {
      out.innerHTML = `<div class="alert alert-danger">${escapeHtml(err.message || 'Something went wrong, try again.')}</div>`;
      clearFollowUp();
    } finally {
      btn.disabled = false;
      spinner.classList.add('d-none');
    }
  }

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const text = input.value.trim();
    if (!text) {
      out.innerHTML = '<div class="alert alert-warning">Please describe your availability.</div>';
      return;
    }
    
    clearFollowUp();
    submit(text);
  });
})();