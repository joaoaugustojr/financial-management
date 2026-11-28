<?php

namespace App\Http\Controllers;

use App\Actions\Months\OpenMonthAction;
use App\Data\Months\OpenMonthData;
use Illuminate\Http\RedirectResponse;

class MonthController extends Controller
{
    public function store(OpenMonthData $data, OpenMonthAction $action): RedirectResponse
    {
        $action->handle($data->month);

        return back();
    }
}
