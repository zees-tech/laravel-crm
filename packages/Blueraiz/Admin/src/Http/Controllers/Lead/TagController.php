<?php

namespace Blueraiz\Admin\Http\Controllers\Lead;

use Blueraiz\Admin\Http\Controllers\Controller;
use Blueraiz\Lead\Repositories\LeadRepository;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;

class TagController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected LeadRepository $leadRepository) {}

    /**
     * Store a newly created resource in storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function attach($id)
    {
        $lead = $this->leadRepository->findOrFail($id);

        $this->preventUnauthorizedAccess($lead->user_id);

        Event::dispatch('leads.tag.create.before', $id);

        if (! $lead->tags->contains(request()->input('tag_id'))) {
            $lead->tags()->attach(request()->input('tag_id'));
        }

        Event::dispatch('leads.tag.create.after', $lead);

        return response()->json([
            'message' => trans('admin::app.leads.view.tags.create-success'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $leadId
     * @return Response
     */
    public function detach($leadId)
    {
        $lead = $this->leadRepository->findOrFail($leadId);

        $this->preventUnauthorizedAccess($lead->user_id);

        Event::dispatch('leads.tag.delete.before', $leadId);

        $lead->tags()->detach(request()->input('tag_id'));

        Event::dispatch('leads.tag.delete.after', $lead);

        return response()->json([
            'message' => trans('admin::app.leads.view.tags.destroy-success'),
        ]);
    }
}
