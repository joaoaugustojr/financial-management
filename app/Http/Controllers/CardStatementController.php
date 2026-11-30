<?php

namespace App\Http\Controllers;

use App\Actions\CardStatements\ImportCardStatementAction;
use App\Actions\CardStatements\ShowStatementImportAction;
use App\Actions\Registry\ListFormOptionsAction;
use App\Data\CardStatements\ImportCardStatementData;
use App\Data\Months\SettleData;
use App\Models\CardStatement;
use App\Models\PaymentMonth;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CardStatementController extends Controller
{
    public function create(Request $request, ShowStatementImportAction $action, ListFormOptionsAction $options): Response
    {
        return Inertia::render('card-statements/Import', [
            ...$action->handle(
                $request->string('month')->toString() ?: null,
                $request->integer('card') ?: null,
                CarbonImmutable::today(),
            ),
            ...$options->handle(),
        ]);
    }

    public function store(PaymentMonth $month, ImportCardStatementData $data, ImportCardStatementAction $action): RedirectResponse
    {
        $result = $action->handle($month, $data);

        Inertia::flash('import', $result);

        return to_route('card-statements.create', ['month' => $month->getRouteKey(), 'card' => $data->paymentSourceId]);
    }

    public function paid(CardStatement $cardStatement, SettleData $data): RedirectResponse
    {
        $cardStatement->update(['paid_cents' => $data->amountCents, 'paid_on' => $data->on]);

        return back();
    }
}
