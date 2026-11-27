<?php

namespace App\Http\Controllers;

use App\Actions\PaymentSources\ListPaymentSourcesAction;
use App\Actions\PaymentSources\SavePaymentSourceAction;
use App\Actions\PaymentSources\SetPaymentSourceArchivedAction;
use App\Data\PaymentSources\PaymentSourceData;
use App\Data\PaymentSources\SavePaymentSourceData;
use App\Models\PaymentSource;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaymentSourceController extends Controller
{
    public function index(Request $request, ListPaymentSourcesAction $action): Response
    {
        $withArchived = $request->boolean('archived');

        return Inertia::render('payment-sources/Index', [
            'sources' => $action->handle($withArchived)->map(PaymentSourceData::fromModel(...))->values(),
            'showArchived' => $withArchived,
        ]);
    }

    public function store(SavePaymentSourceData $data, SavePaymentSourceAction $action): RedirectResponse
    {
        $action->handle($data);

        return back();
    }

    public function update(PaymentSource $paymentSource, SavePaymentSourceData $data, SavePaymentSourceAction $action): RedirectResponse
    {
        $action->handle($data, $paymentSource);

        return back();
    }

    public function archive(PaymentSource $paymentSource, SetPaymentSourceArchivedAction $action): RedirectResponse
    {
        $action->handle($paymentSource, true);

        return back();
    }

    public function restore(PaymentSource $paymentSource, SetPaymentSourceArchivedAction $action): RedirectResponse
    {
        $action->handle($paymentSource, false);

        return back();
    }
}
