<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The payments register: allocation, reversal and what invoices owe. Status of an invoice is calculated, never stored. */
final class Payments
{
    /** unpaid, partly_paid or paid, from the config list. */
    public static function status(int $total, int $paid): string
    {
        [$unpaid, $partly, $full] = config('inventory.payments.invoice_statuses');

        return $paid <= 0 ? $unpaid : ($paid >= $total ? $full : $partly);
    }

    /** What is left of the payment after its allocations: an advance to the supplier. */
    public static function remainder(Payment $payment): int
    {
        return $payment->amount_paisa < 0 ? 0 : $payment->amount_paisa - (int) $payment->allocations()->sum('amount_paisa');
    }

    /**
     * Settle invoices from a payment. Each row is checked against the invoice's supplier and what it still owes,
     * and the rows together against what is left of the payment.
     *
     * @param  list<array{invoice_id: int, amount_paisa: int}>  $rows
     */
    public static function allocate(Payment $payment, array $rows): void
    {
        DB::transaction(function () use ($payment, $rows): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $left = self::remainder($payment);

            if ($payment->amount_paisa <= 0 || $payment->reversal()->exists()) {
                throw ValidationException::withMessages(['allocations' => ['This payment cannot be allocated.']]);
            }

            foreach ($rows as $index => $row) {
                $invoice = Invoice::query()->lockForUpdate()->findOrFail($row['invoice_id']);
                $owed = $invoice->total_paisa - (int) $invoice->allocations()->sum('amount_paisa');

                if ($invoice->supplier_id !== $payment->supplier_id) {
                    throw ValidationException::withMessages(["allocations.{$index}.invoice_id" => ['This invoice belongs to another supplier.']]);
                }

                if ($row['amount_paisa'] > $owed) {
                    throw ValidationException::withMessages(["allocations.{$index}.amount_paisa" => ["The invoice has only {$owed} paisa left to pay."]]);
                }

                if ($row['amount_paisa'] > $left) {
                    throw ValidationException::withMessages(["allocations.{$index}.amount_paisa" => ['The payment does not cover this much.']]);
                }

                $payment->allocations()->create($row);
                $left -= $row['amount_paisa'];
            }
        });
    }

    /** Undo a payment with a negative payment that takes back its allocations. */
    public static function reverse(Payment $payment, ?string $reason, ?User $by): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $by): Payment {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->reverses_id !== null || $payment->reversal()->exists()) {
                throw ValidationException::withMessages(['payment' => ['This payment is already reversed, or is itself a reversal.']]);
            }

            $reversal = new Payment(['supplier_id' => $payment->supplier_id, 'method' => $payment->method, 'paid_on' => Purchasing::today(), 'reference' => $payment->reference,
                'amount_paisa' => -$payment->amount_paisa, 'notes' => $reason]);
            $reversal->reverses_id = $payment->id;
            $reversal->created_by = $by?->id;
            $reversal->save();
            Purchasing::number($reversal, 'PAY');

            foreach ($payment->allocations as $allocation) {
                $reversal->allocations()->create(['invoice_id' => $allocation->invoice_id, 'amount_paisa' => -$allocation->amount_paisa]);
            }

            return $reversal;
        });
    }
}
