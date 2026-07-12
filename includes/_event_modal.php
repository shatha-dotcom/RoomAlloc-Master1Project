<?php
/** Shared calendar event-details modal (populated by calendar.js). */
declare(strict_types=1);
?>
<div class="modal fade" id="eventModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-calendar-event text-danger"></i> Class Details</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <dl class="row mb-0 small">
        <dt class="col-4 text-muted">Course</dt><dd class="col-8" id="evCourse">—</dd>
        <dt class="col-4 text-muted">Room</dt><dd class="col-8" id="evRoom">—</dd>
        <dt class="col-4 text-muted">Professor</dt><dd class="col-8" id="evProfessor">—</dd>
        <dt class="col-4 text-muted">When</dt><dd class="col-8" id="evDay">—</dd>
        <dt class="col-4 text-muted">Type</dt><dd class="col-8" id="evType">—</dd>
        <dt class="col-4 text-muted">Status</dt><dd class="col-8" id="evStatus">—</dd>
        <dt class="col-4 text-muted">Term</dt><dd class="col-8" id="evTerm">—</dd>
        <dt class="col-4 text-muted">Runs</dt><dd class="col-8" id="evRuns">—</dd>
      </dl>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
  </div></div>
</div>
