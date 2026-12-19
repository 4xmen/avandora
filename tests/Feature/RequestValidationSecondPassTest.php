<?php

namespace Tests\Feature;

use App\Http\Requests\AttachmentSaveRequest;
use App\Http\Requests\AttachingRequest;
use App\Http\Requests\ClipSaveRequest;
use App\Http\Requests\ProductSaveRequest;
use App\Http\Requests\SliderSaveRequest;
use App\Http\Requests\StorySaveRequest;
use App\Models\Product;
use App\Models\Prop;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\PreserveGlobalState;

class RequestValidationSecondPassTest extends TestCase
{
    use DatabaseTransactions;

    public function test_upload_rules_use_kilobytes(): void
    {
        $expected = 'max:'.(getMaxUploadSize() / 1024);
        foreach ([
            [AttachmentSaveRequest::class, 'file'],
            [AttachingRequest::class, 'file'],
            [ClipSaveRequest::class, 'clip'],
            [ProductSaveRequest::class, 'image.*'],
            [SliderSaveRequest::class, 'image'],
            [StorySaveRequest::class, 'file'],
        ] as [$requestClass, $field]) {
            $this->assertContains($expected, (new $requestClass())->rules()[$field]);
        }
    }

    #[DataProvider('sliderCases')]
    public function test_slider_data_shape(mixed $value, bool $valid): void
    {
        $rules = (new SliderSaveRequest())->rules();
        $validator = Validator::make(['data' => $value], ['data' => $rules['data']]);
        $this->assertSame($valid, $validator->passes(), implode('; ', $validator->errors()->all()));
    }

    public static function sliderCases(): array
    {
        return [
            'null' => [null, true],
            'empty list' => ['[]', true],
            'valid entries' => ['[{"key":"title","value":"Hello"},{"key":"optional","value":null}]', true],
            'malformed JSON' => ['[{', false],
            'object instead of list' => ['{"key":"title","value":"Hello"}', false],
            'JSON null' => ['null', false],
            'missing value' => ['[{"key":"title"}]', false],
            'invalid key' => ['[{"key":123,"value":"Hello"}]', false],
            'nested value' => ['[{"key":"title","value":{}}]', false],
        ];
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_normalized_setting_key_cannot_duplicate_existing_setting(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $setting = Setting::where('key', 'not like', '%_php%')->firstOrFail();
        $count = Setting::count();
        $this->actingAs($admin)->postJson(route('admin.setting.store'), [
            'title' => 'Audit setting',
            'key' => $setting->key.'_php',
            'type' => 'TEXT',
            'section' => 'Audit',
            'size' => 12,
            'id' => $setting->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->assertSame($count, Setting::count());
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_setting_key_cannot_be_empty_after_normalization(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $this->actingAs($admin)->postJson(route('admin.setting.store'), [
            'title' => 'Audit setting', 'key' => '_php', 'type' => 'TEXT',
            'section' => 'Audit', 'size' => 12,
        ])->assertUnprocessable()->assertJsonValidationErrors('key');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_invalid_prop_update_does_not_rename_product_metadata(): void
    {
        $admin = User::where('role', 'DEVELOPER')->firstOrFail();
        $prop = Prop::firstOrFail();
        $product = Product::firstOrFail();
        $oldName = $prop->name;
        $newName = 'audit'.bin2hex(random_bytes(6));
        $product->setMeta($oldName, 'audit value');

        $this->actingAs($admin)->postJson(route('admin.prop.update', ['item' => $prop]), [
            'name' => $newName, 'type' => 'invalid_type',
            'label' => 'Audit label', 'required' => 0, 'searchable' => 1, 'width' => 'col-md-6',
        ])->assertUnprocessable()->assertJsonValidationErrors('type');

        $this->assertSame($oldName, $prop->fresh()->name);
        $this->assertSame('audit value', $product->fresh()->getMeta($oldName));
        $this->assertNull($product->fresh()->getMeta($newName));
    }
}
