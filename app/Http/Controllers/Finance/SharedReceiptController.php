<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Receipt;
use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SharedReceiptController extends Controller
{
    public function show(Request $request, Receipt $receipt): View
    {
        $receipt->load('paymentIntent.student.person');
        $studentId = StudentProfile::query()->where('person_id', $request->user()->person_id)->value('id');
        abort_unless($request->user()->can('payments.reconcile') || $receipt->paymentIntent?->student_id === $studentId, 403);
        return view('finance.receipt', compact('receipt'));
    }
}
