<?php

namespace App\Services;

use App\Models\Contact;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ContactService
{
    public function create(array $attributes): Contact
    {
        return DB::transaction(function () use ($attributes) {
            $contact = Contact::create(Arr::except($attributes, ['tag_ids']));
            $contact->tags()->sync($attributes['tag_ids'] ?? []);

            return $contact;
        });
    }

    public function update(Contact $contact, array $attributes): Contact
    {
        return DB::transaction(function () use ($contact, $attributes) {
            $contact->update(Arr::except($attributes, ['tag_ids']));
            $contact->tags()->sync($attributes['tag_ids'] ?? []);

            return $contact;
        });
    }
}
