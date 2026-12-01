<?php

namespace Tests\Unit\Models;

use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_belongs_to_many_contacts_through_pivot_table(): void
    {
        $tag = Tag::factory()->create();
        $contacts = Contact::factory()->count(2)->create();
        $tag->contacts()->attach($contacts->pluck('id'));

        $this->assertInstanceOf(BelongsToMany::class, $tag->contacts());
        $this->assertSame('contact_tag', $tag->contacts()->getTable());
        $this->assertEqualsCanonicalizing($contacts->pluck('id')->all(), $tag->contacts->pluck('id')->all());
        $this->assertNotNull($tag->contacts->first()->pivot->created_at);

        foreach ($contacts as $contact) {
            $this->assertDatabaseHas('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $tag->id]);
        }
    }

    public function test_deleting_tag_cascades_to_contact_tag(): void
    {
        $tag = Tag::factory()->create();
        $contact = Contact::factory()->create();
        $tag->contacts()->attach($contact);

        $tag->delete();

        $this->assertDatabaseMissing('contact_tag', ['tag_id' => $tag->id]);
        $this->assertModelExists($contact);
    }
}
