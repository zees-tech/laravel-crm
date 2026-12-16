<?php

namespace Blueraiz\Admin\Http\Controllers\Settings\Warehouse;

use Blueraiz\Activity\Repositories\ActivityRepository;
use Blueraiz\Admin\Http\Controllers\Controller;
use Blueraiz\Admin\Traits\HandlesActivityTimeline;

class ActivityController extends Controller
{
    use HandlesActivityTimeline;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected ActivityRepository $activityRepository
    ) {}

    /**
     * The pivot linking activities to the warehouse.
     */
    protected function timelinePivot(): array
    {
        return ['table' => 'warehouse_activities', 'foreign' => 'warehouse_id'];
    }
}
