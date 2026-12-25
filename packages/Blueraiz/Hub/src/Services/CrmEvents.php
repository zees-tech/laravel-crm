<?php

namespace Blueraiz\Hub\Services;

use Blueraiz\Hub\Hub;
use Blueraiz\Integrati\CloudEvent;
use Blueraiz\Integrati\Manifest\ManifestBuilder;
use Blueraiz\Tenancy\Models\OwnerOrgProxy;
use Blueraiz\Tenancy\Services\OwnerOrgContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * What the CRM tells the other BlueRaiz apps through Integrati: leads, contacts (people and
 * companies) and quotes, as they are added, changed and deleted. Each event is written to the
 * outbox with the change, and sent by `integrati:relay` afterwards, so none is lost while the hub is
 * down.
 *
 * In every event, `organizationId` is the NoAuth organization the record belongs to, as in NoAuth's
 * own events. The CRM's contact organizations are called companies here, so the two are not
 * mistaken for each other.
 */
class CrmEvents
{
    /**
     * Event types, with what each says.
     */
    public const TYPES = [
        'lead.created' => 'A lead was created.',
        'lead.updated' => 'A lead was changed; changed lists the fields.',
        'lead.won' => 'A lead moved to the won stage.',
        'lead.lost' => 'A lead moved to the lost stage.',
        'lead.deleted' => 'A lead was deleted.',
        'person.created' => 'A person was added to the contacts.',
        'person.updated' => 'A person in the contacts was changed; changed lists the fields.',
        'person.deleted' => 'A person was deleted from the contacts.',
        'company.created' => 'A company (a contact organization) was added.',
        'company.updated' => 'A company (a contact organization) was changed; changed lists the fields.',
        'company.deleted' => 'A company (a contact organization) was deleted.',
        'quote.created' => 'A quote was created.',
        'quote.updated' => 'A quote was changed; changed lists the fields.',
        'quote.deleted' => 'A quote was deleted.',
    ];

    public function __construct(
        protected Hub $hub,
        protected OwnerOrgContext $ownerOrgContext,
    ) {}

    public static function type(string $event): string
    {
        return "blueraiz.crm.{$event}.v1";
    }

    /**
     * Declare every event, with its schema, in the manifest.
     */
    public static function describe(ManifestBuilder $manifest): ManifestBuilder
    {
        foreach (self::TYPES as $event => $description) {
            [$entity, $action] = explode('.', $event);

            $manifest->publishes(self::type($event), $description, self::schema($entity, $action));
        }

        return $manifest;
    }

    public function lead(Model $lead, string $action): void
    {
        $data = ['leadId' => $lead->getKey()];

        if ($action !== 'deleted') {
            $data += [
                'title' => $lead->title,
                'value' => $lead->lead_value === null ? null : (float) $lead->lead_value,
                'status' => $lead->status === null ? null : (bool) $lead->status,
                'lostReason' => $lead->lost_reason,
                'expectedCloseDate' => $this->date($lead->expected_close_date),
                'closedAt' => $this->date($lead->closed_at),
                'pipelineId' => $lead->lead_pipeline_id,
                'stageId' => $lead->lead_pipeline_stage_id,
                'stage' => $lead->lead_pipeline_stage_id ? $lead->stage()->value('code') : null,
                'personId' => $lead->person_id,
                'sourceId' => $lead->lead_source_id,
                'typeId' => $lead->lead_type_id,
                'userId' => $lead->user_id,
            ];
        }

        $this->record($lead, 'lead', $action, $data);
    }

    public function person(Model $person, string $action): void
    {
        $data = ['personId' => $person->getKey()];

        if ($action !== 'deleted') {
            $data += [
                'name' => $person->name,
                'emails' => array_values((array) $person->emails),
                'contactNumbers' => array_values((array) $person->contact_numbers),
                'jobTitle' => $person->job_title,
                'companyId' => $person->organization_id,
                'userId' => $person->user_id,
            ];
        }

        $this->record($person, 'person', $action, $data);
    }

    public function company(Model $company, string $action): void
    {
        $data = ['companyId' => $company->getKey()];

        if ($action !== 'deleted') {
            $data += [
                'name' => $company->name,
                'address' => $company->address ?: null,
                'userId' => $company->user_id,
            ];
        }

        $this->record($company, 'company', $action, $data);
    }

    public function quote(Model $quote, string $action): void
    {
        $data = ['quoteId' => $quote->getKey()];

        if ($action !== 'deleted') {
            $data += [
                'subject' => $quote->subject,
                'subTotal' => $quote->sub_total === null ? null : (float) $quote->sub_total,
                'discountAmount' => $quote->discount_amount === null ? null : (float) $quote->discount_amount,
                'taxAmount' => $quote->tax_amount === null ? null : (float) $quote->tax_amount,
                'adjustmentAmount' => $quote->adjustment_amount === null ? null : (float) $quote->adjustment_amount,
                'grandTotal' => $quote->grand_total === null ? null : (float) $quote->grand_total,
                'expiredAt' => $this->date($quote->expired_at),
                'personId' => $quote->person_id,
                'userId' => $quote->user_id,
            ];
        }

        $this->record($quote, 'quote', $action, $data);
    }

    /**
     * Into the outbox, on the model's connection, so the event joins the change's transaction.
     */
    protected function record(Model $model, string $entity, string $action, array $data): void
    {
        if (! $this->hub->isConfigured()) {
            return;
        }

        if ($action === 'updated') {
            $changed = array_values(array_diff(array_keys($model->getChanges()), ['updated_at']));

            if ($changed === []) {
                return;
            }

            $data['changed'] = $changed;
        }

        $attributes = ['subject' => "{$entity}/{$model->getKey()}", 'time' => now()->toIso8601ZuluString('millisecond')];

        if (filled($tenantId = config('noauth.tenant_id'))) {
            $attributes['tenantid'] = $tenantId;
        }

        $event = CloudEvent::create(
            self::type("{$entity}.{$action}"),
            ['organizationId' => $this->organizationId($model)] + $data,
            $attributes,
        );

        $this->hub->outbox(DB::connection($model->getConnectionName()))->addEvent($event);
    }

    /**
     * The NoAuth organization of the record: its own, once it has one, otherwise the one the
     * request or job works for.
     */
    protected function organizationId(Model $model): ?string
    {
        $ownerOrgId = $model->getAttribute('owner_org_id');

        $ownerOrg = $ownerOrgId
            ? OwnerOrgProxy::modelClass()::query()->find($ownerOrgId)
            : $this->ownerOrgContext->get();

        return $ownerOrg?->noauth_org_id;
    }

    protected function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return $value instanceof \DateTimeInterface
            ? $value->format(DATE_ATOM)
            : (string) $value;
    }

    /**
     * The JSON Schema of an event's data.
     */
    protected static function schema(string $entity, string $action): array
    {
        $id = ['type' => 'integer'];
        $optionalId = ['type' => ['integer', 'null']];
        $text = ['type' => ['string', 'null']];
        $number = ['type' => ['number', 'null']];
        $date = ['type' => ['string', 'null'], 'description' => 'ISO 8601'];
        $entries = ['type' => 'array', 'items' => [
            'type' => 'object',
            'properties' => ['value' => ['type' => 'string'], 'label' => ['type' => ['string', 'null']]],
        ]];

        $key = ['lead' => 'leadId', 'person' => 'personId', 'company' => 'companyId', 'quote' => 'quoteId'][$entity];

        $properties = [
            'organizationId' => ['type' => ['string', 'null'], 'description' => 'The NoAuth organization the record belongs to.'],
            $key => $id,
        ];

        if ($action !== 'deleted') {
            $properties += match ($entity) {
                'lead' => [
                    'title' => $text,
                    'value' => $number,
                    'status' => ['type' => ['boolean', 'null']],
                    'lostReason' => $text,
                    'expectedCloseDate' => $date,
                    'closedAt' => $date,
                    'pipelineId' => $optionalId,
                    'stageId' => $optionalId,
                    'stage' => ['type' => ['string', 'null'], 'description' => 'The stage\'s code, e.g. new, won or lost.'],
                    'personId' => $optionalId,
                    'sourceId' => $optionalId,
                    'typeId' => $optionalId,
                    'userId' => ['type' => ['integer', 'null'], 'description' => 'The CRM user who owns the lead.'],
                ],
                'person' => [
                    'name' => $text,
                    'emails' => $entries,
                    'contactNumbers' => $entries,
                    'jobTitle' => $text,
                    'companyId' => $optionalId,
                    'userId' => $optionalId,
                ],
                'company' => [
                    'name' => $text,
                    'address' => ['type' => ['object', 'null']],
                    'userId' => $optionalId,
                ],
                'quote' => [
                    'subject' => $text,
                    'subTotal' => $number,
                    'discountAmount' => $number,
                    'taxAmount' => $number,
                    'adjustmentAmount' => $number,
                    'grandTotal' => $number,
                    'expiredAt' => $date,
                    'personId' => $optionalId,
                    'userId' => $optionalId,
                ],
            };
        }

        if ($action === 'updated') {
            $properties['changed'] = ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'The fields that changed.'];
        }

        return ['type' => 'object', 'properties' => $properties, 'required' => array_keys(array_slice($properties, 0, 2))];
    }
}
