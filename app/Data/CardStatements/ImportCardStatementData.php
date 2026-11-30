<?php

namespace App\Data\CardStatements;

use App\Enums\PaymentKind;
use App\Support\Tenancy\TenantRule;
use Illuminate\Http\UploadedFile;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;

#[MapName(SnakeCaseMapper::class)]
class ImportCardStatementData extends Data
{
    public function __construct(
        public int $paymentSourceId,
        #[LiteralTypeScriptType('File')]
        public UploadedFile $file,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        return [
            'payment_source_id' => ['required', 'integer', TenantRule::exists('payment_sources')->where('kind', PaymentKind::CreditCard->value)->whereNull('archived_at')],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }
}
