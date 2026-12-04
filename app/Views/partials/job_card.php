<?php $isPinned = ! empty($job->pinned_at); ?>
<?php $isApplied = in_array((int) $job->id, $applied ?? [], true); ?>
<a class="job-card<?= $isPinned ? ' job-card-pinned' : '' ?>" href="<?= base_url('lowongan/' . $job->public_token) ?>">
    <div class="d-flex gap-3">
        <?= company_logo((int) $job->company_id, $job->company_logo, $job->company_name) ?>
        <div class="min-w-0 flex-grow-1">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <h3 class="job-title text-truncate"><?= esc($job->title) ?></h3>
                    <div class="text-muted small text-truncate"><?= esc($job->company_name) ?></div>
                </div>
                <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                <?php if ($isPinned): ?><?= badge('Disematkan', 'warning', 'bi-pin-angle-fill') ?><?php endif; ?>
                <?php if ($isApplied): ?><?= badge('Sudah melamar', 'success', 'bi-check2-circle') ?><?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <span class="chip"><i class="bi bi-geo-alt"></i><?= esc($job->location) ?></span>
                <span class="chip"><i class="bi bi-clock"></i><?= esc(job_type_label($job->job_type)) ?></span>
                <?php if (! empty($job->category_name)): ?><span class="chip"><i class="bi bi-tag"></i><?= esc($job->category_name) ?></span><?php endif; ?>
            </div>
            <div class="salary mt-2 small"><i class="bi bi-cash-stack me-1"></i><?= esc(salary_range($job->salary_min, $job->salary_max)) ?></div>
            <p class="text-muted small mb-0 mt-2"><?= esc(snippet($job->description, 150)) ?></p>
            <div class="text-muted small-xs mt-2">
                Diposting <?= esc(ago($job->created_at)) ?>
                <?php if (! empty($job->deadline)): ?> · Batas lamaran <?= esc(tgl($job->deadline)) ?><?php endif; ?>
            </div>
        </div>
    </div>
</a>
