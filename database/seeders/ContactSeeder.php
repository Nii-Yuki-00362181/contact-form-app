<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Seeder;

class ContactSeeder extends Seeder
{
    public function run(): void
    {
        $tagIds = Tag::pluck('id');

        Contact::factory()
            ->count(20)
            ->create()
            ->each(function (Contact $contact) use ($tagIds) {
                $contact->tags()->attach($tagIds->random(rand(1, 3)));
            });
    }
}
