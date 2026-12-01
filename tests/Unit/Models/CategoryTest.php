<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_has_many_contacts(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();
        Contact::factory()->count(3)->create(['category_id' => $category->id]);
        Contact::factory()->create(['category_id' => $otherCategory->id]);

        $this->assertInstanceOf(HasMany::class, $category->contacts());
        $this->assertCount(3, $category->contacts);
        $this->assertContainsOnlyInstancesOf(Contact::class, $category->contacts);
    }

    public function test_deleting_category_cascades_to_contacts(): void
    {
        $category = Category::factory()->create();
        $contact = Contact::factory()->create(['category_id' => $category->id]);

        $category->delete();

        $this->assertModelMissing($contact);
    }
}
