<?php $due_rows = $due_rows ?? array(); ?>
<div class="vd">
  <?php if (!$due_rows): ?>
    <p class="vd-empty">No vehicle is due in the next <?= (int)$due_window; ?> days. Choose the vehicle when you sell tyres and it will be listed here when it is due back.</p>
  <?php endif; ?>
  <?php foreach ($due_rows as $row): ?>
  <article class="vd-row">
    <div class="vd-main">
      <strong><?= htmlspecialchars($row['customer'] !== '' ? $row['customer'] : 'No customer named'); ?></strong>
      <span><?= htmlspecialchars($row['vehicle']); ?></span>
      <?php if ($row['last'] !== ''): ?><small><?= htmlspecialchars($row['last']); ?></small><?php endif; ?>
    </div>
    <div class="vd-when<?= $row['late'] ? ' is-late' : ''; ?>">
      <strong><?= htmlspecialchars($row['why']); ?></strong>
      <span><?= $row['late'] ? 'Was due ' : 'Due '; ?><?= date('d M Y', strtotime($row['due'])); ?></span>
    </div>
    <div class="vd-actions">
      <?php if ($row['link'] !== ''): ?><a href="<?= htmlspecialchars($row['link'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">WhatsApp</a>
      <?php else: ?><small><?= $row['stop'] ? 'Asked not to be messaged' : 'No phone number'; ?></small><?php endif; ?>
      <?= form_open('automobile/due_done'); ?>
        <?php foreach ($row['record_ids'] as $record_id): ?><input type="hidden" name="record_ids[]" value="<?= (int)$record_id; ?>"><?php endforeach; ?>
        <button type="submit">Mark contacted</button>
      <?= form_close(); ?>
    </div>
  </article>
  <?php endforeach; ?>
</div>
<style>
  .vd-empty { margin:0; padding:24px 4px; color:#475569; font-size:14px; }
  .vd-row { display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr) auto; gap:16px; align-items:center; padding:14px 0; border-bottom:1px solid #E2E8F0; }
  .vd-row:last-child { border-bottom:0; }
  .vd-main, .vd-when { display:flex; flex-direction:column; gap:3px; min-width:0; font-size:14px; color:#0F172A; overflow-wrap:anywhere; }
  .vd-row small, .vd-when span { color:#475569; font-size:12.5px; }
  .vd-when.is-late span { color:#B91C1C; font-weight:600; }
  .vd-actions { display:flex; gap:8px; align-items:center; }
  .vd-actions form { margin:0; }
  .vd-actions a, .vd-actions button { min-height:44px; padding:0 16px; display:inline-flex; align-items:center; justify-content:center; border-radius:10px; font-family:inherit; font-size:13px; font-weight:600; line-height:1; cursor:pointer; text-decoration:none; white-space:nowrap; }
  .vd-actions a { background:#0057FF; color:#fff; border:1px solid #0057FF; }
  .vd-actions button { background:#fff; color:#0F172A; border:1px solid #CBD5E1; }
  .vd-actions a:focus-visible, .vd-actions button:focus-visible { outline:3px solid #93C5FD; outline-offset:2px; }
  @media (max-width:700px) {
    .vd-row { grid-template-columns:minmax(0,1fr); gap:10px; }
    .vd-actions a, .vd-actions form, .vd-actions form button { flex:1; width:100%; }
  }
</style>
