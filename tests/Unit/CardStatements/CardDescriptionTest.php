<?php

use App\Support\CardStatements\CardDescription;

test('descriptions that differ only in form share one key', function (string $description) {
    expect(CardDescription::key($description))->toBe('loja exemplo');
})->with([
    'plain' => 'Loja Exemplo',
    'installment' => 'Loja Exemplo - Parcela 2/3',
    'case and spaces' => '  LOJA   exemplo ',
    'punctuation' => 'Loja* "Exemplo"',
    'number-only words' => 'Loja Exemplo 1234 *8832',
]);

test('accents are dropped and numbers inside words are kept', function () {
    expect(CardDescription::key('Farmácia São João'))->toBe('farmacia sao joao');
    expect(CardDescription::key('Posto 99Express'))->toBe('posto 99express');
});

test('related but different descriptions keep different keys', function () {
    expect(CardDescription::key('IOF de "Servico Online"'))->toBe('iof de servico online');
    expect(CardDescription::key('IOF de volta de Servico Online'))->toBe('iof de volta de servico online');
});

test('a description made only of numbers has no key', function () {
    expect(CardDescription::key('1234 - 5678'))->toBeNull();
});

test('the name drops the parcel suffix of a purchase and of an invoice split', function () {
    expect(CardDescription::name('Loja Exemplo - Parcela 2/3'))->toBe('Loja Exemplo');
    expect(CardDescription::name('Parcelamento de Fatura (15/Janeiro) - 1/3'))->toBe('Parcelamento de Fatura (15/Janeiro)');
    expect(CardDescription::name('Loja Exemplo'))->toBe('Loja Exemplo');
});

test('the parcel position is read from both formats, only when it is within 1..n', function (string $description, ?array $installment) {
    expect(CardDescription::installment($description))->toBe($installment);
})->with([
    'purchase' => ['Loja Exemplo - Parcela 2/3', [2, 3]],
    'invoice split' => ['Parcelamento de Fatura (15/Janeiro) - 1/3', [1, 3]],
    'out of range' => ['Loja - Parcela 4/3', null],
    'not a parcel' => ['Loja Exemplo', null],
]);

test('lines without a key are grouped by their own description', function () {
    expect(CardDescription::groupKey('Loja Exemplo - Parcela 1/2'))->toBe('loja exemplo');
    expect(CardDescription::groupKey('123456'))->toBe('123456');
});
