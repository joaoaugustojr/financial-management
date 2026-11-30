<?php

use App\Support\CardStatements\NubankStatementParser;
use App\Support\CardStatements\StatementLine;

function parseNubank(string $contents): array
{
    return array_map(fn (StatementLine $line) => [
        $line->postedOn->toDateString(),
        $line->description,
        $line->amountCents,
        $line->installmentNumber,
        $line->installmentsCount,
        $line->occurrence,
    ], (new NubankStatementParser)->parse($contents));
}

test('reads every charge, credit and installment of the statement, skipping the previous invoice payment', function () {
    expect(parseNubank(file_get_contents(__DIR__.'/../../Fixtures/nubank-statement.csv')))->toBe([
        ['2027-01-07', 'Padaria Exemplo', 1200, null, null, 1],
        ['2027-01-07', 'Padaria Exemplo', 1200, null, null, 2],
        ['2027-01-06', 'IOF de "Servico Online"', 123, null, null, 1],
        ['2027-01-06', 'IOF de volta de Servico Online', -123, null, null, 1],
        ['2027-01-05', 'Loja Exemplo - Parcela 1/3', 5000, 1, 3, 1],
        ['2026-12-20', 'Loja Exemplo - Parcela 1/3', 3000, 1, 3, 1],
        ['2026-12-10', 'Moveis Exemplo - Parcela 9/10', 120000, 9, 10, 1],
        ['2026-12-08', 'Mercado Exemplo', 10050, null, null, 1],
    ]);
});

test('a byte order mark, CRLF line ends and blank lines are accepted', function () {
    expect(parseNubank("\xEF\xBB\xBFdate,title,amount\r\n2027-01-07,Padaria,\"18,00\"\r\n\r\n"))
        ->toBe([['2027-01-07', 'Padaria', 1800, null, null, 1]]);
});

test('an installment suffix outside 1..n is kept as plain text', function () {
    expect(parseNubank("date,title,amount\n2027-01-07,Loja - Parcela 4/3,\"10,00\"\n")[0])
        ->toBe(['2027-01-07', 'Loja - Parcela 4/3', 1000, null, null, 1]);
});

test('an invoice split parcel is read as an installment and its balance credit is skipped', function () {
    expect(parseNubank("date,title,amount\n2027-01-15,Parcelamento de Fatura (15/Dezembro) - 1/3,\"500,00\"\n2027-01-15,Parcelamento de Fatura (15/Dezembro) - 1/3,\"- 1.400,00\"\n"))
        ->toBe([['2027-01-15', 'Parcelamento de Fatura (15/Dezembro) - 1/3', 50000, 1, 3, 1]]);
});

test('a file that is not a Nubank statement is rejected', function (string $contents) {
    (new NubankStatementParser)->parse($contents);
})->throws(InvalidArgumentException::class)->with([
    'other header' => "data,descricao,valor\n2027-01-07,Padaria,\"18,00\"\n",
    'empty file' => '',
    'missing column' => "date,title,amount\n2027-01-07,Padaria\n",
    'bad date' => "date,title,amount\n07/01/2027,Padaria,\"18,00\"\n",
    'impossible date' => "date,title,amount\n2027-02-30,Padaria,\"18,00\"\n",
    'empty title' => "date,title,amount\n2027-01-07,,\"18,00\"\n",
    'dot decimals' => "date,title,amount\n2027-01-07,Padaria,18.00\n",
    'formula' => "date,title,amount\n2027-01-07,Padaria,=1+1\n",
]);
