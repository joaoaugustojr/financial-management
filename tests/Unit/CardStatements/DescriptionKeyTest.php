<?php

use App\Support\CardStatements\DescriptionKey;

test('descriptions that differ only in form share one key', function (string $description) {
    expect(DescriptionKey::from($description))->toBe('loja exemplo');
})->with([
    'plain' => 'Loja Exemplo',
    'installment' => 'Loja Exemplo - Parcela 2/3',
    'case and spaces' => '  LOJA   exemplo ',
    'punctuation' => 'Loja* "Exemplo"',
    'number-only words' => 'Loja Exemplo 1234 *8832',
]);

test('accents are dropped and numbers inside words are kept', function () {
    expect(DescriptionKey::from('Farmácia São João'))->toBe('farmacia sao joao');
    expect(DescriptionKey::from('Posto 99Express'))->toBe('posto 99express');
});

test('related but different descriptions keep different keys', function () {
    expect(DescriptionKey::from('IOF de "Servico Online"'))->toBe('iof de servico online');
    expect(DescriptionKey::from('IOF de volta de Servico Online'))->toBe('iof de volta de servico online');
});

test('a description made only of numbers has no key', function () {
    expect(DescriptionKey::from('1234 - 5678'))->toBeNull();
});
