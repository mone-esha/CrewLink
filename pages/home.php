<?php
$pageTitle = 'Welcome to CrewLink';
require __DIR__ . '/../includes/header.php';
?>

<!-- Hero Section -->
<div class="px-4 py-5 my-5 text-center bg-light rounded-4 shadow-sm border">
    <div class="py-3">
        <i class="bi bi-calendar2-heart text-primary" style="font-size: 4rem;"></i>
    </div>
    <h1 class="display-5 fw-bold text-body-emphasis mb-3">Organize. Volunteer. Make an impact.</h1>
    <div class="col-lg-7 mx-auto">
        <p class="lead mb-4 text-muted">
            CrewLink connects event organizers with passionate volunteers. Create shifts, manage applications, and track attendance, all in one simple platform.
        </p>
        <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
            <?php if (!isLoggedIn()): ?>
                <a href="/?page=signup" class="btn btn-primary btn-lg px-4 gap-3">Sign up to volunteer</a>
                <a href="/?page=login" class="btn btn-outline-secondary btn-lg px-4">Log in</a>
            <?php else: ?>
                <a href="/?page=events" class="btn btn-primary btn-lg px-4 gap-3">Browse Events</a>
                <?php if (($_SESSION['role'] ?? '') === 'volunteer'): ?>
                    <a href="/?page=my_applications" class="btn btn-outline-secondary btn-lg px-4">My Applications</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Features Grid -->
<div class="row g-4 py-5 row-cols-1 row-cols-lg-3">
    
    <!-- Feature 1 -->
    <div class="col d-flex align-items-start">
        <div class="icon-square text-bg-primary d-inline-flex align-items-center justify-content-center fs-4 flex-shrink-0 me-3 rounded" style="width: 48px; height: 48px;">
            <i class="bi bi-calendar-event"></i>
        </div>
        <div>
            <h3 class="fs-5 text-body-emphasis fw-bold">Browse Events</h3>
            <p>Find upcoming volunteer opportunities in your area. Filter by date, location, or keyword.</p>
        </div>
    </div>

    <!-- Feature 2 -->
    <div class="col d-flex align-items-start">
        <div class="icon-square text-bg-success d-inline-flex align-items-center justify-content-center fs-4 flex-shrink-0 me-3 rounded" style="width: 48px; height: 48px;">
            <i class="bi bi-person-check"></i>
        </div>
        <div>
            <h3 class="fs-5 text-body-emphasis fw-bold">Apply with One Click</h3>
            <p>See open roles, shift times, and available slots. Apply instantly and get accepted by the organizer.</p>
        </div>
    </div>

    <!-- Feature 3 -->
    <div class="col d-flex align-items-start">
        <div class="icon-square text-bg-info d-inline-flex align-items-center justify-content-center fs-4 flex-shrink-0 me-3 rounded" style="width: 48px; height: 48px;">
            <i class="bi bi-check2-circle"></i>
        </div>
        <div>
            <h3 class="fs-5 text-body-emphasis fw-bold">Check In & Track</h3>
            <p>Organizers can track attendance, mark no-shows, and export reports, all from a live dashboard.</p>
        </div>
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>