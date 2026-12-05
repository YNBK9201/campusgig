<?php
require 'includes/init.php';
login_required();
$title = 'Verify completion';
include 'includes/header.php';
?>
<!-- UI only for the interim demo. Saving to the database comes in the next stage. -->
<main class="container py-4" style="max-width: 760px;">
    <h1 class="h3 fw-bold mb-3">Verify completion</h1>

    <div class="card shadow-sm mb-3">
      <div class="card-body">
        <h2 class="h5 fw-bold mb-1">Record lecture notes for Networking</h2>
        <p class="mb-2 small text-muted">Posted by you &nbsp;|&nbsp; Status: Submitted &nbsp;|&nbsp; Applicant: Nimal P.</p>
        <span class="badge badge-barter">Skill-Barter</span>
        <span class="small text-muted ms-2">Skill wanted: Graphic design</span>
        <hr>
        <h3 class="h6 fw-bold">Applicant's submission</h3>
        <p class="mb-0 small">Notes for all 5 topics are in the PDF linked below. Shared on Thursday evening.</p>
        <a href="#" class="small">notes-networking.pdf</a>
      </div>
    </div>

    <form id="verifyForm" class="card card-body shadow-sm" novalidate>
      <h3 class="h6 fw-bold">Completion checklist</h3>
      <div class="form-check mb-1">
        <input class="form-check-input check-item" type="checkbox" id="c1">
        <label class="form-check-label" for="c1">Notes cover all 5 topics</label>
      </div>
      <div class="form-check mb-1">
        <input class="form-check-input check-item" type="checkbox" id="c2">
        <label class="form-check-label" for="c2">Submitted as PDF</label>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input check-item" type="checkbox" id="c3">
        <label class="form-check-label" for="c3">Shared before the deadline</label>
      </div>

      <!-- only needed when rejecting -->
      <div class="mb-3">
        <label for="reason" class="form-label">Reason for rejecting <span class="text-muted">(only if you reject)</span></label>
        <textarea id="reason" class="form-control" rows="2"></textarea>
        <div class="invalid-feedback">Give a short reason so the applicant knows what to fix.</div>
      </div>

      <div class="mb-3">
        <span class="form-label d-block">Rate the applicant</span>
        <div class="stars" role="radiogroup" aria-label="Rating from 1 to 5">
          <!-- order is reversed on purpose, css flips it so hover fills from the left -->
          <input type="radio" name="score" id="s5" value="5"><label for="s5" title="5 stars">&#9733;</label>
          <input type="radio" name="score" id="s4" value="4"><label for="s4" title="4 stars">&#9733;</label>
          <input type="radio" name="score" id="s3" value="3"><label for="s3" title="3 stars">&#9733;</label>
          <input type="radio" name="score" id="s2" value="2"><label for="s2" title="2 stars">&#9733;</label>
          <input type="radio" name="score" id="s1" value="1"><label for="s1" title="1 star">&#9733;</label>
        </div>
        <div id="starError" class="rating-error text-danger small">Choose a rating from 1 to 5.</div>
      </div>

      <div class="d-flex gap-2">
        <button type="submit" id="completeBtn" class="btn btn-primary" disabled>Mark completed</button>
        <button type="submit" id="rejectBtn" class="btn btn-outline-danger">Reject</button>
      </div>
      <div class="form-text mt-2">Mark completed unlocks once every checklist item is ticked.</div>
    </form>
  </main>
<?php include 'includes/footer.php'; ?>
