<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_belongs_to_category(): void
    {
        $category = Category::factory()->create(['content' => '商品トラブル']);
        $contact = Contact::factory()->create(['category_id' => $category->id]);

        $this->assertInstanceOf(BelongsTo::class, $contact->category());
        $this->assertTrue($contact->category->is($category));
        $this->assertSame('商品トラブル', $contact->category->content);
    }

    public function test_tags_can_be_synced(): void
    {
        $contact = Contact::factory()->create();
        [$question, $request, $bug] = Tag::factory()->count(3)->create();

        $contact->tags()->sync([$question->id, $request->id]);
        $this->assertEqualsCanonicalizing([$question->id, $request->id], $contact->tags()->pluck('tags.id')->all());

        $contact->tags()->sync([$bug->id]);
        $this->assertEqualsCanonicalizing([$bug->id], $contact->fresh()->tags->pluck('id')->all());
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $question->id]);

        $contact->tags()->sync([]);
        $this->assertCount(0, $contact->fresh()->tags);
    }

    public function test_full_name_and_gender_label_accessors(): void
    {
        $contact = Contact::factory()->make(['first_name' => '山田', 'last_name' => '太郎', 'gender' => 2]);

        $this->assertSame('山田 太郎', $contact->full_name);
        $this->assertSame('女性', $contact->gender_label);
    }

    public function test_search_scope_filters_by_all_conditions(): void
    {
        $category = Category::factory()->create();
        $target = Contact::factory()->create([
            'first_name' => '山田',
            'last_name' => '太郎',
            'email' => 'yamada@example.com',
            'gender' => 1,
            'category_id' => $category->id,
        ]);
        Contact::factory()->create([
            'first_name' => '佐藤',
            'last_name' => '花子',
            'email' => 'sato@example.com',
            'gender' => 2,
            'category_id' => Category::factory()->create()->id,
        ]);

        $this->assertTrue(Contact::search(['keyword' => '太郎'])->sole()->is($target));
        $this->assertTrue(Contact::search(['keyword' => 'yamada@'])->sole()->is($target));
        $this->assertTrue(Contact::search(['gender' => 1])->sole()->is($target));
        $this->assertTrue(Contact::search(['category_id' => $category->id])->sole()->is($target));
        $this->assertSame(2, Contact::search(['gender' => 0])->count());
        $this->assertTrue(Contact::search([
            'keyword' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'date' => $target->created_at->toDateString(),
        ])->sole()->is($target));
        $this->assertSame(0, Contact::search(['date' => '2000-01-01'])->count());
    }

    public function test_deleting_contact_cascades_to_contact_tag(): void
    {
        $contact = Contact::factory()->create();
        $contact->tags()->attach(Tag::factory()->create());

        $contact->delete();

        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }
}
