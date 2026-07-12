<?php
/**
 * Shared page shell — bottom half.
 *
 * Closes the content/main/shell, then loads JS: Bootstrap, optional Chart.js /
 * FullCalendar (based on $useCharts / $useCalendar), the shared app.js, and
 * finally any page-provided inline script in $pageInlineJs (guaranteed to run
 * after all libraries are available).
 */

declare(strict_types=1);
?>
        </main>
    </div><!-- /app-main -->
</div><!-- /app-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($useCharts)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<?php if (!empty($useCalendar)): ?>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<?php endif; ?>
<script src="<?= e(ASSETS_URL) ?>/js/app.js"></script>
<?php foreach (($pageJs ?? []) as $__src): ?>
<script src="<?= e($__src) ?>"></script>
<?php endforeach; ?>

<?php foreach (get_flashes() as $__f): ?>
<script>document.addEventListener('DOMContentLoaded',function(){LU.toast(<?= json_encode($__f['message']) ?>,<?= json_encode($__f['type']) ?>);});</script>
<?php endforeach; ?>

<?php if (!empty($pageInlineJs)): ?>
<script><?= $pageInlineJs ?></script>
<?php endif; ?>
</body>
</html>
