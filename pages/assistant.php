<?php
require_once __DIR__ . '/../includes/helpers.php';

requireRole('volunteer');

$pageTitle = 'Find my role';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-8">
    <h1 class="h3 mb-1">Find my role</h1>
    <p class="text-muted mb-3">Describe when you're free and what you're good at. The assistant will suggest open roles you're eligible for.</p>

    <form id="assistant-form" class="mb-4">
      <div class="mb-3">
        <textarea id="assistant-input" class="form-control" rows="3"
                  placeholder="I'm free Saturday morning and I have first aid training."></textarea>
      </div>
      <button id="assistant-btn" class="btn btn-primary" type="submit">
        <span class="spinner-border spinner-border-sm d-none me-1" id="assistant-spinner" role="status" aria-hidden="true"></span>
        Find my role
      </button>
    </form>

    <div id="assistant-result"></div>
  </div>
</div>
<script src="/assets/js/assistant.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>