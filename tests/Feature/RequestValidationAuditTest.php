<?php

namespace Tests\Feature;

use App\Http\Requests\AdvSaveRequest;
use App\Http\Requests\ClipSaveRequest;
use App\Http\Requests\DiscountSaveRequest;
use App\Http\Requests\PageSaveRequest;
use App\Http\Requests\PostSaveRequest;
use App\Http\Requests\ProductSaveRequest;
use App\Http\Requests\InvoiceSaveRequest;
use App\Http\Requests\RedirectSaveRequest;
use App\Http\Requests\PropSaveRequest;
use App\Http\Requests\UserSaveRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RequestValidationAuditTest extends TestCase
{
    #[DataProvider('fieldCases')]
    public function test_field_rules(string $requestClass, string $field, mixed $value, bool $valid): void
    {
        $rules = (new $requestClass())->rules();
        $this->assertArrayHasKey($field, $rules);
        $validator = Validator::make([$field => $value], [$field => $rules[$field]]);
        $this->assertSame($valid, $validator->passes(), implode('; ', $validator->errors()->all()));
    }

    public static function fieldCases(): array
    {
        return [
            'draft page' => [PageSaveRequest::class, 'status', '0', true],
            'invalid page status' => [PageSaveRequest::class, 'status', 9, false],
            'page icon limit' => [PageSaveRequest::class, 'icon', str_repeat('a', 128), true],
            'long page icon' => [PageSaveRequest::class, 'icon', str_repeat('a', 129), false],
            'invalid post status' => [PostSaveRequest::class, 'status', 'draft', false],
            'clip status' => [ClipSaveRequest::class, 'status', '1', true],
            'invalid clip status' => [ClipSaveRequest::class, 'status', 'maybe', false],
            'negative clicks' => [AdvSaveRequest::class, 'max_click', -1, false],
            'fractional clicks' => [AdvSaveRequest::class, 'max_click', 1.5, false],
            'click overflow' => [AdvSaveRequest::class, 'max_click', '4294967296', false],
            'discount type' => [DiscountSaveRequest::class, 'type', 'PERCENT', true],
            'unknown discount type' => [DiscountSaveRequest::class, 'type', 'BOGUS', false],
            'negative discount' => [DiscountSaveRequest::class, 'amount', '-1', false],
            'price zero' => [ProductSaveRequest::class, 'price', '0', true],
            'price cents' => [ProductSaveRequest::class, 'price', '12.34', true],
            'negative price' => [ProductSaveRequest::class, 'price', '-0.01', false],
            'price scale' => [ProductSaveRequest::class, 'price', '1.234', false],
            'price precision' => [ProductSaveRequest::class, 'price', '1000000000000000000', false],
            'invalid description' => [ProductSaveRequest::class, 'desc', ['bad'], false],
            'invalid stock status' => [ProductSaveRequest::class, 'stock_status', 'UNKNOWN', false],
            'invoice status' => [InvoiceSaveRequest::class, 'status', 'PAID', true],
            'invalid invoice status' => [InvoiceSaveRequest::class, 'status', 'UNKNOWN', false],
            'invalid redirect status' => [RedirectSaveRequest::class, 'status', 2, false],
            'long redirect destination' => [RedirectSaveRequest::class, 'destination', str_repeat('a', 256), false],
            'valid prop time type' => [PropSaveRequest::class, 'type', 'time', true],
            'invalid prop type' => [PropSaveRequest::class, 'type', 'unknown', false],
            'long user mobile' => [UserSaveRequest::class, 'mobile', str_repeat('1', 21), false],
            'invalid user role' => [UserSaveRequest::class, 'role', 'UNKNOWN', false],
        ];
    }
}
