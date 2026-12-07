<?php
/**
 * Shared Admin Partial: Inline Event Schedule Editor
 * Expects $schedule_items (array) and $event_date (string)
 */
$schedule_items = $schedule_items ?? [];
$default_sched_date = !empty($event_date) ? $event_date : date('Y-m-d');
$rows_to_render = !empty($schedule_items) ? $schedule_items : [[
    'activity_name' => '',
    'activity_date' => $default_sched_date,
    'start_time' => '',
    'end_time' => '',
    'description' => '',
]];
?>
<div id="eventScheduleSection" class="mt-4 pt-3 border-top">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h5 class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-clock-history text-primary"></i> Event Schedule &amp; Timetable
            </h5>
            <p class="text-muted small mb-0">Add registration start time, panels, keynotes, or session timings (editable by admin only).</p>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" id="addScheduleRowBtn" data-default-date="<?php echo e($default_sched_date); ?>">
            <i class="bi bi-plus-circle me-1"></i> Add Schedule Item
        </button>
    </div>

    <div id="scheduleRowsContainer" class="d-flex flex-column gap-3">
        <?php foreach ($rows_to_render as $item): ?>
            <div class="schedule-row p-3 rounded-3 border bg-light">
                <div class="row g-2">
                    <div class="col-md-5">
                        <label class="form-label small mb-1">Session / Activity Name</label>
                        <input type="text" name="schedule_name[]" class="form-control form-control-sm" placeholder="e.g. Registration & Check-in" value="<?php echo e($item['activity_name'] ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Date</label>
                        <input type="date" name="schedule_date[]" class="form-control form-control-sm" value="<?php echo e($item['activity_date'] ?? $default_sched_date); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">Start Time</label>
                        <input type="time" name="schedule_start[]" class="form-control form-control-sm" value="<?php echo e(substr((string)($item['start_time'] ?? ''), 0, 5)); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small mb-1">End Time</label>
                        <input type="time" name="schedule_end[]" class="form-control form-control-sm" value="<?php echo e(substr((string)($item['end_time'] ?? ''), 0, 5)); ?>">
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 mt-2">
                    <input type="text" name="schedule_desc[]" class="form-control form-control-sm flex-grow-1" placeholder="Brief description (optional, e.g. Opening remarks and badge pickup)" value="<?php echo e($item['description'] ?? ''); ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-schedule-row flex-shrink-0" title="Remove">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
