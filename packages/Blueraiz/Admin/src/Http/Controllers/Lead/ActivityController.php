<?php

namespace Blueraiz\Admin\Http\Controllers\Lead;

use Blueraiz\Activity\Repositories\ActivityRepository;
use Blueraiz\Admin\Http\Controllers\Controller;
use Blueraiz\Admin\Traits\HandlesActivityTimeline;
use Blueraiz\Email\Repositories\AttachmentRepository;

class ActivityController extends Controller
{
    use HandlesActivityTimeline;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected ActivityRepository $activityRepository,
        protected AttachmentRepository $attachmentRepository
    ) {}

    /**
     * The pivot linking activities to the lead.
     */
    protected function timelinePivot(): array
    {
        return ['table' => 'lead_activities', 'foreign' => 'lead_id'];
    }

    /**
     * The timeline carries the record's notes and correspondence, so it is held to the same data
     * scope as the record's own page.
     */
    protected function timelineOwnerTable(): ?string
    {
        return 'leads';
    }

    /**
     * Emails are linked to the lead through the `lead_id` column.
     */
    protected function timelineEmailColumn(): ?string
    {
        return 'lead_id';
    }
}
