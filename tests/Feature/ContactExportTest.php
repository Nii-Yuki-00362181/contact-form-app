<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactExportTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'ID,氏名,性別,メールアドレス,電話番号,住所,建物名,お問い合わせの種類,お問い合わせ内容,作成日時';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function downloadRows(string $uri): array
    {
        $response = $this->actingAs($this->user)->get($uri);

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload();

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $lines = preg_split('/\R/u', trim(substr($content, 3)));
        $this->assertSame(self::HEADER, $lines[0]);

        return array_map('str_getcsv', array_slice($lines, 1));
    }

    public function test_exports_all_contacts_newest_first_with_header_and_bom(): void
    {
        $category = Category::factory()->create(['content' => '商品トラブル']);
        $older = Contact::factory()->create(['created_at' => '2026-11-01 09:00:00']);
        $newer = Contact::factory()->create([
            'category_id' => $category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 2,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区',
            'building' => 'テストビル',
            'detail' => '問い合わせ内容',
            'created_at' => '2026-11-02 09:00:00',
        ]);

        $rows = $this->downloadRows('/contacts/export');

        $this->assertCount(2, $rows);
        $this->assertSame([(string) $newer->id, (string) $older->id], array_column($rows, 0));
        $this->assertSame([
            (string) $newer->id,
            '山田 太郎',
            '女性',
            'yamada@example.com',
            '08012345678',
            '東京都渋谷区',
            'テストビル',
            '商品トラブル',
            '問い合わせ内容',
            '2026-11-02 09:00:00',
        ], $rows[0]);
    }

    public function test_exports_only_contacts_matching_filters(): void
    {
        $category = Category::factory()->create();
        $target = Contact::factory()->create([
            'first_name' => '山田',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-11-01 09:00:00',
        ]);
        Contact::factory()->create(['first_name' => '佐藤', 'gender' => 1, 'category_id' => $category->id]);
        Contact::factory()->create(['first_name' => '山田', 'gender' => 2, 'category_id' => $category->id]);

        $rows = $this->downloadRows("/contacts/export?keyword=山田&gender=1&category_id={$category->id}&date=2026-11-01");

        $this->assertSame([(string) $target->id], array_column($rows, 0));
    }

    public function test_exports_only_header_when_no_contacts_match(): void
    {
        Contact::factory()->create(['gender' => 1]);

        $this->assertSame([], $this->downloadRows('/contacts/export?gender=3'));
    }

    public function test_export_rejects_invalid_filters(): void
    {
        $this->actingAs($this->user)
            ->from('/admin')
            ->get('/contacts/export?gender=9&category_id=9999')
            ->assertRedirect('/admin')
            ->assertSessionHasErrors(['gender', 'category_id']);
    }

    public function test_guest_cannot_export_contacts(): void
    {
        $this->get('/contacts/export')->assertRedirect('/login');
    }
}
