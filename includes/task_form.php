<?php /* task_form.php - call from post-task.php (create) and edit-task.php (update) */ ?>
<main class="container py-4" style="max-width: 760px;">
  <h1 class="h3 fw-bold mb-3"><?= $editing ? 'Edit task' : 'Post a task' ?></h1>
  <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

  <form id="taskForm" method="post" class="card card-body shadow-sm" novalidate>
    <div class="mb-3"><label for="title" class="form-label">Title</label>
      <input type="text" class="form-control" id="title" name="title" maxlength="100" value="<?= e($task['title']) ?>" required>
      <div class="invalid-feedback">Title is required.</div></div>
    <div class="mb-3"><label for="description" class="form-label">Description</label>
      <textarea class="form-control" id="description" name="description" rows="3" required><?= e($task['description']) ?></textarea>
      <div class="invalid-feedback">Describe the task.</div></div>
    <div class="row g-3 mb-3">
      <div class="col-md-6"><label for="category" class="form-label">Category</label>
        <select id="category" name="category" class="form-select" required>
          <option value="">Choose one</option>
          <?php foreach ($CATEGORIES as $c): ?><option <?= $task['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select><div class="invalid-feedback">Pick a category.</div></div>
      <div class="col-md-6"><label for="deadline" class="form-label">Deadline</label>
        <input type="date" class="form-control" id="deadline" name="deadline" value="<?= e($task['deadline']) ?>" required>
        <div class="invalid-feedback">Pick a deadline.</div></div>
    </div>
    <div class="mb-3"><label for="location" class="form-label">Location or "Online"</label>
      <input type="text" class="form-control" id="location" name="location" value="<?= e($task['location']) ?>" required>
      <div class="invalid-feedback">Say where the task will happen.</div></div>

    <div class="mb-3"><span class="form-label d-block">Payment mode</span>
      <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="mode" value="Cash" id="modeCash" <?= $task['mode'] === 'Cash' ? 'checked' : '' ?>>
        <label class="form-check-label" for="modeCash">Cash</label></div>
      <div class="form-check form-check-inline">
        <input class="form-check-input" type="radio" name="mode" value="SkillBarter" id="modeBarter" <?= $task['mode'] === 'SkillBarter' ? 'checked' : '' ?>>
        <label class="form-check-label" for="modeBarter">Skill-Barter</label></div>
    </div>
    <div class="mb-3" id="cashBox"><label for="amount" class="form-label">Amount (Rs.)</label>
      <input type="number" class="form-control" id="amount" name="amount" min="1" step="50" value="<?= e($task['amount']) ?>">
      <div class="invalid-feedback">Enter an amount greater than 0.</div>
      <div class="form-text">Recorded for information only. No payment is processed.</div></div>
    <div class="mb-3 d-none" id="barterBox"><label for="skillWanted" class="form-label">Skill I want in return</label>
      <input type="text" class="form-control" id="skillWanted" name="skill_wanted" maxlength="60" value="<?= e($task['skill_wanted']) ?>">
      <div class="invalid-feedback">Say which skill you want in return.</div></div>

    <?php if ($editing && !$checklistOpen): ?>
    <!-- somebody is already working on it, so the checklist is locked -->
    <div class="mb-3"><span class="form-label d-block">Completion checklist <span class="badge text-bg-secondary">locked</span></span>
      <ul class="small mb-1"><?php foreach ($items as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
      <div class="form-text">The checklist cannot change after an applicant is assigned.</div></div>
    <?php else: ?>
    <!-- rows are added by validation.js (on edit it fills them with the saved items) -->
    <div class="mb-3"><span class="form-label d-block">Completion checklist <span class="text-muted">(2 to 4 items)</span></span>
      <div id="checklistList" data-items="<?= e(json_encode(array_values($items ?? []))) ?>"></div>
      <button type="button" id="addItem" class="btn btn-outline-secondary btn-sm">+ Add item</button></div>
    <?php endif; ?>

    <div class="text-end">
      <a href="my-tasks.php" class="btn btn-link">Cancel</a>
      <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Post task' ?></button>
    </div>
  </form>
</main>