<?php

namespace App\Http\Controllers;

use App\Actions\PaymentSources\ListPaymentSourcesAction;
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

    public function store(SavePaymentSourceData $data): RedirectResponse
    {
        PaymentSource::create($data->toArray());

        return back();
    }

    public function update(PaymentSource $paymentSource, SavePaymentSourceData $data): RedirectResponse
    {
        $paymentSource->update($data->toArray());

        return back();
    }

    public function archived(Request $request, PaymentSource $paymentSource): RedirectResponse
    {
        $paymentSource->setArchived($request->boolean('archived'));

        return back();
    }
}
