<?php

declare(strict_types=1);

namespace App\Services\Transport;

use App\Models\PaymentIntent;
use App\Models\Receipt;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TransportReceiptService
{
    public function issue(PaymentIntent $payment): Receipt
    {
        return DB::transaction(function () use ($payment): Receipt {
            $locked = PaymentIntent::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->purpose_type !== 'transport_application' || ! in_array($locked->status, ['paid', 'success', 'completed'], true)) throw new RuntimeException('A receipt can only be issued for a completed Transport payment.');
            return Receipt::firstOrCreate(['payment_intent_id' => $locked->id], ['receipt_number' => 'TRN-'.$locked->reference, 'issued_at' => now(), 'status' => 'issued']);
        });
    }

    public function renderPdf(Receipt $receipt): string
    {
        $receipt->load('paymentIntent.student.person');
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('transport.payments.receipt', compact('receipt'))->render());
        $dompdf->setPaper('A4');
        $dompdf->render();
        return $dompdf->output();
    }
}
