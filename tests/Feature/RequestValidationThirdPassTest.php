<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Menu;
use App\Models\Product;
use App\Models\User;
use App\Rules\MenuEntries;
use App\Rules\ProductQuantities;
use App\Rules\ValidParent;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class RequestValidationThirdPassTest extends TestCase
{
    use DatabaseTransactions;

    public function test_parent_rejects_self_descendant_and_deleted_record(): void
    {
        $parent = Group::query()->firstOrFail();
        $child = Group::query()->whereKeyNot($parent->id)->firstOrFail();
        DB::table('groups')->where('id', $parent->id)->update(['parent_id' => null]);
        DB::table('groups')->where('id', $child->id)->update(['parent_id' => $parent->id]);
        $rules = ['parent_id' => ['bail', 'nullable', 'integer', new ValidParent(Group::class, $parent)]];
        $this->assertTrue(Validator::make(['parent_id' => null], $rules)->passes());
        $this->assertFalse(Validator::make(['parent_id' => $parent->id], $rules)->passes());
        $this->assertFalse(Validator::make(['parent_id' => $child->id], $rules)->passes());
        $childRules = ['parent_id' => ['integer', new ValidParent(Group::class, $child)]];
        $this->assertTrue(Validator::make(['parent_id' => $parent->id], $childRules)->passes());
        DB::table('groups')->where('id', $parent->id)->update(['deleted_at' => now()]);
        $this->assertFalse(Validator::make(['parent_id' => $parent->id], $childRules)->passes());
    }

    #[DataProvider('quantityCases')]
    public function test_quantity_payload(string $payload, bool $valid): void
    {
        $this->assertSame($valid, Validator::make(['q' => $payload], [
            'q' => ['required', new ProductQuantities()],
        ])->passes());
    }

    public static function quantityCases(): array
    {
        $entry = ['id' => null, 'image' => 0, 'count' => 3, 'price' => '12.34', 'data' => (object) []];
        return [
            'empty list' => ['[]', true],
            'valid image index and quantity' => [json_encode([$entry]), true],
            'malformed JSON' => ['[', false],
            'not a list' => ['{}', false],
            'negative stock' => [json_encode([array_replace($entry, ['count' => -1])]), false],
            'fractional stock' => [json_encode([array_replace($entry, ['count' => 1.5])]), false],
            'price precision' => [json_encode([array_replace($entry, ['price' => '1.234'])]), false],
            'existing ID on create' => [json_encode([array_replace($entry, ['id' => 1])]), false],
        ];
    }

    public function test_quantity_ids_are_scoped_to_product_and_unique_in_payload(): void
    {
        $product = Product::firstOrFail();
        $other = Product::query()->whereKeyNot($product->id)->firstOrFail();
        $id = DB::table('quantities')->insertGetId(['product_id' => $product->id, 'count' => 1, 'price' => 1]);
        $foreign = DB::table('quantities')->insertGetId(['product_id' => $other->id, 'count' => 1, 'price' => 1]);
        $entry = ['id' => $id, 'image' => null, 'count' => 1, 'price' => 1, 'data' => (object) []];
        $rules = ['q' => ['required', new ProductQuantities($product)]];
        $this->assertTrue(Validator::make(['q' => json_encode([$entry])], $rules)->passes());
        $this->assertFalse(Validator::make(['q' => json_encode([$entry, $entry])], $rules)->passes());
        $entry['id'] = $foreign;
        $this->assertFalse(Validator::make(['q' => json_encode([$entry])], $rules)->passes());
    }

    #[DataProvider('menuCases')]
    public function test_menu_payload(string $payload, bool $valid): void
    {
        $this->assertSame($valid, Validator::make(['items' => $payload], [
            'items' => ['required', new MenuEntries()],
        ])->passes());
    }

    public static function menuCases(): array
    {
        $entry = ['id' => null, 'title' => 'Home', 'kind' => 'direct', 'sort' => 0, 'parent' => null, 'meta' => '/'];
        return [
            'valid direct link' => [json_encode([$entry]), true],
            'invalid JSON' => ['[', false],
            'unknown kind' => [json_encode([array_replace($entry, ['kind' => 'unknown'])]), false],
            'missing direct link' => [json_encode([array_replace($entry, ['meta' => null])]), false],
            'invalid model type' => [json_encode([array_replace($entry, ['kind' => 'module', 'menuable_id' => 1, 'menuable_type' => User::class])]), false],
        ];
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_menu_cannot_remove_another_menus_item(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $menu = Menu::firstOrFail();
        $otherId = DB::table('menus')->insertGetId(['name' => 'Audit menu', 'user_id' => $admin->id]);
        $itemId = DB::table('items')->insertGetId([
            'menu_id' => $otherId, 'user_id' => $admin->id, 'title' => '{"en":"Audit"}',
            'kind' => 'direct', 'meta' => '/', 'sort' => 0,
        ]);
        $oldName = $menu->name;
        $this->actingAs($admin)->postJson(route('admin.menu.update', ['item' => $menu]), [
            'name' => 'Changed menu', 'items' => '[]', 'removed' => json_encode([$itemId]),
        ])->assertUnprocessable()->assertJsonValidationErrors('removed');
        $this->assertDatabaseHas('items', ['id' => $itemId, 'menu_id' => $otherId]);
        $this->assertSame($oldName, $menu->fresh()->name);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_menu_cannot_create_parent_cycle(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $menu = Menu::firstOrFail();
        $item = $menu->items()->firstOrFail();
        $this->actingAs($admin)->postJson(route('admin.menu.update', ['item' => $menu]), [
            'name' => $menu->name,
            'items' => json_encode([['id' => $item->id, 'title' => 'Home', 'kind' => 'direct', 'sort' => 0, 'parent' => $item->id, 'meta' => '/']]),
            'removed' => '[]',
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame($item->parent, $item->fresh()->parent);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_ticket_update_rejects_foreign_answers_and_invalid_status(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $customer = DB::table('customers')->value('id');
        $base = ['customer_id' => $customer, 'title' => 'Audit ticket', 'body' => 'Test message', 'status' => 'PENDING'];
        $root = DB::table('tickets')->insertGetId($base);
        $other = DB::table('tickets')->insertGetId($base);
        $child = DB::table('tickets')->insertGetId($base + ['parent_id' => $other]);
        $url = route('admin.ticket.update', ['item' => $root]);
        $this->actingAs($admin)->postJson($url, ['status' => 'INVALID'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->postJson($url, ['status' => 'ANSWERED', 'answer' => 'Audit answer', 'answers' => [$child => 'Changed']])
            ->assertUnprocessable()->assertJsonValidationErrors('answers');
        $this->assertDatabaseHas('tickets', ['id' => $root, 'status' => 'PENDING', 'answer' => null]);
        $this->assertDatabaseHas('tickets', ['id' => $child, 'answer' => null]);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_product_update_rejects_another_products_quantity(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $product = Product::firstOrFail();
        $other = Product::query()->whereKeyNot($product->id)->firstOrFail();
        $foreign = DB::table('quantities')->insertGetId(['product_id' => $other->id, 'count' => 3, 'price' => 12]);
        $entry = ['id' => $foreign, 'image' => null, 'count' => 99, 'price' => 5, 'data' => (object) []];
        $this->actingAs($admin)->postJson(route('admin.product.update', ['item' => $product]), [
            'name' => 'Audit product name', 'excerpt' => 'Audit excerpt', 'price' => 5,
            'status' => 1, 'category_id' => $product->category_id, 'q' => json_encode([$entry]),
        ])->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->assertDatabaseHas('quantities', ['id' => $foreign, 'product_id' => $other->id, 'count' => 3]);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_ticket_update_accepts_own_child_answer(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $customer = DB::table('customers')->value('id');
        $base = ['customer_id' => $customer, 'title' => 'Audit ticket', 'body' => 'Test message', 'status' => 'PENDING'];
        $root = DB::table('tickets')->insertGetId($base);
        $child = DB::table('tickets')->insertGetId($base + ['parent_id' => $root]);
        $this->actingAs($admin)->postJson(route('admin.ticket.update', ['item' => $root]), [
            'status' => 'ANSWERED', 'answer' => 'Root answer', 'answers' => [$child => 'Child answer'],
        ], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertDatabaseHas('tickets', ['id' => $root, 'status' => 'ANSWERED', 'answer' => 'Root answer']);
        $this->assertDatabaseHas('tickets', ['id' => $child, 'answer' => 'Child answer']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_menu_update_accepts_new_direct_item(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $menuId = DB::table('menus')->insertGetId(['name' => 'Audit menu', 'user_id' => $admin->id]);
        $this->actingAs($admin)->postJson(route('admin.menu.update', ['item' => $menuId]), [
            'name' => 'Updated audit menu',
            'items' => json_encode([['id' => null, 'title' => 'Audit link', 'kind' => 'direct', 'sort' => 0, 'parent' => null, 'meta' => '/audit']]),
            'removed' => '[]',
        ], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
        $this->assertDatabaseHas('menus', ['id' => $menuId, 'name' => 'Updated audit menu']);
        $this->assertDatabaseHas('items', ['menu_id' => $menuId, 'kind' => 'direct', 'meta' => '/audit']);
    }
}
