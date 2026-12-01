<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TagManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_authenticated_user_can_view_tag_edit_page(): void
    {
        $tag = Tag::factory()->create(['name' => '質問']);

        $this->actingAs($this->user)
            ->get("/admin/tags/{$tag->id}/edit")
            ->assertOk()
            ->assertViewIs('admin.tags.edit')
            ->assertViewHas('tag', fn (Tag $viewTag) => $viewTag->is($tag))
            ->assertSee('質問');
    }

    public function test_authenticated_user_can_store_tag(): void
    {
        $this->actingAs($this->user)
            ->post('/admin/tags', ['name' => '新機能の要望'])
            ->assertRedirect('/admin');

        $this->assertDatabaseHas('tags', ['name' => '新機能の要望']);
    }

    public function test_store_rejects_invalid_tag_names(): void
    {
        Tag::factory()->create(['name' => '質問']);

        $cases = [
            '' => 'タグ名を入力してください',
            str_repeat('あ', 51) => 'タグ名は50文字以内で入力してください',
            '質問' => 'そのタグ名は既に使用されています',
        ];

        foreach ($cases as $name => $message) {
            $this->actingAs($this->user)
                ->from('/admin')
                ->post('/admin/tags', ['name' => (string) $name])
                ->assertRedirect('/admin')
                ->assertSessionHasErrors(['name' => $message]);
        }

        $this->assertDatabaseCount('tags', 1);
    }

    public function test_authenticated_user_can_update_tag(): void
    {
        $tag = Tag::factory()->create(['name' => '質問']);

        $this->actingAs($this->user)
            ->put("/admin/tags/{$tag->id}", ['name' => 'よくある質問'])
            ->assertRedirect('/admin');

        $this->assertSame('よくある質問', $tag->fresh()->name);
    }

    public function test_update_allows_same_name_but_rejects_name_of_another_tag(): void
    {
        $tag = Tag::factory()->create(['name' => '質問']);
        Tag::factory()->create(['name' => '要望']);

        $this->actingAs($this->user)
            ->put("/admin/tags/{$tag->id}", ['name' => '質問'])
            ->assertRedirect('/admin')
            ->assertSessionHasNoErrors();

        $this->actingAs($this->user)
            ->from("/admin/tags/{$tag->id}/edit")
            ->put("/admin/tags/{$tag->id}", ['name' => '要望'])
            ->assertRedirect("/admin/tags/{$tag->id}/edit")
            ->assertSessionHasErrors(['name' => 'そのタグ名は既に使用されています']);

        $this->assertSame('質問', $tag->fresh()->name);
    }

    public function test_authenticated_user_can_destroy_tag(): void
    {
        $tag = Tag::factory()->create();

        $this->actingAs($this->user)
            ->delete("/admin/tags/{$tag->id}")
            ->assertRedirect('/admin');

        $this->assertModelMissing($tag);
    }

    public function test_guest_is_redirected_to_login_from_tag_management(): void
    {
        $tag = Tag::factory()->create(['name' => '質問']);

        $this->get("/admin/tags/{$tag->id}/edit")->assertRedirect('/login');
        $this->post('/admin/tags', ['name' => '新規'])->assertRedirect('/login');
        $this->put("/admin/tags/{$tag->id}", ['name' => '変更'])->assertRedirect('/login');
        $this->delete("/admin/tags/{$tag->id}")->assertRedirect('/login');

        $this->assertDatabaseCount('tags', 1);
        $this->assertSame('質問', $tag->fresh()->name);
    }
}
