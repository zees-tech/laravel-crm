<?php

namespace Blueraiz\Admin\Listeners;

use Blueraiz\Admin\Traits\ScopesMailAccess;
use Blueraiz\Email\Repositories\EmailRepository;

class Person
{
    use ScopesMailAccess;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected EmailRepository $emailRepository) {}

    /**
     * @param  \Blueraiz\Contact\Models\Person  $person
     * @return void
     */
    public function linkToEmail($person)
    {
        if (! $email = $this->linkableRequestedEmail($person->user_id)) {
            return;
        }

        $this->emailRepository->update([
            'person_id' => $person->id,
        ], $email->id);
    }
}
