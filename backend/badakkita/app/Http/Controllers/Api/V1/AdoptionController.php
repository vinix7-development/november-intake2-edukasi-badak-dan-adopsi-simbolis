<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Models\AdoptionPackage;
use App\Models\Certificate;
use App\Models\Rhino;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdoptionController extends Controller
{
    public function checkout(Request $request): JsonResponse
    {
        $d = $request->validate(['rhino_id' => 'required|exists:rhinos,id', 'adoption_package_id' => 'required|exists:adoption_packages,id', 'terms_accepted' => 'accepted', 'is_gift' => 'sometimes|boolean', 'recipient_name' => 'required_if:is_gift,true|nullable|string|max:120', 'recipient_email' => 'required_if:is_gift,true|nullable|email|max:255', 'gift_message' => 'nullable|string|max:500', 'payment_method' => 'required|in:sandbox']);
        $rhino = Rhino::whereKey($d['rhino_id'])->where('is_available', true)->firstOrFail();
        $package = AdoptionPackage::whereKey($d['adoption_package_id'])->where('is_active', true)->firstOrFail();
        $result = DB::transaction(function () use ($request, $d, $rhino, $package) {
            $adoption = Adoption::create(['user_id' => $request->user()->id, 'rhino_id' => $rhino->id, 'adoption_package_id' => $package->id, 'is_gift' => $d['is_gift'] ?? false, 'recipient_name' => $d['recipient_name'] ?? null, 'recipient_email' => $d['recipient_email'] ?? null, 'gift_message' => $d['gift_message'] ?? null]);
            $transaction = Transaction::create(['adoption_id' => $adoption->id, 'code' => 'BKTX-'.strtoupper(Str::random(12)), 'amount' => $package->price, 'method' => 'sandbox']);

            return compact('adoption', 'transaction');
        });

        return response()->json(['data' => $result, 'sandbox' => ['instructions' => 'POST /api/v1/payments/sandbox/{transaction_code} with status succeeded or failed.']], 201);
    }

    public function sandboxPay(Request $request, string $code): JsonResponse
    {
        abort_unless(config('services.payment.sandbox_enabled'), 404);
        $d = $request->validate(['status' => 'required|in:succeeded,failed']);
        $transaction = Transaction::where('code', $code)->whereHas('adoption', fn ($query) => $query->where('user_id', $request->user()->id))->firstOrFail();
        $this->complete($transaction, $d['status']);

        return response()->json(['data' => $transaction->fresh()->load('adoption.certificate')]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = config('services.payment.webhook_secret');
        abort_unless($secret && hash_equals(hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('X-Payment-Signature')), 401, 'Invalid payment signature.');
        $d = $request->validate(['transaction_code' => 'required|string|exists:transactions,code', 'status' => 'required|in:succeeded,failed', 'gateway_reference' => 'nullable|string|max:255']);
        $transaction = Transaction::where('code', $d['transaction_code'])->firstOrFail();
        $this->complete($transaction, $d['status'], $d['gateway_reference'] ?? null);

        return response()->json(['message' => 'Payment status processed.']);
    }

    public function manualComplete(Transaction $transaction, string $status): void
    {
        $this->complete($transaction, $status);
    }

    private function complete(Transaction $transaction, string $status, ?string $reference = null): void
    {
        DB::transaction(function () use ($transaction, $status, $reference) {
            $transaction = Transaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            if ($transaction->status !== 'pending') {
                return;
            } $transaction->update(['status' => $status, 'gateway_reference' => $reference, 'paid_at' => $status === 'succeeded' ? now() : null]);
            $adoption = $transaction->adoption()->lockForUpdate()->firstOrFail();
            $adoption->update(['status' => $status === 'succeeded' ? 'active' : 'failed', 'starts_at' => $status === 'succeeded' ? now() : null, 'ends_at' => $status === 'succeeded' ? now()->addMonths($adoption->package->duration_months) : null]);
            if ($status === 'succeeded') {
                $year = now()->format('Y');
                do {
                    $number = 'BK-'.$year.'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
                } while (Certificate::where('number', $number)->exists());
                Certificate::create(['adoption_id' => $adoption->id, 'number' => $number, 'name_on_certificate' => $adoption->is_gift ? $adoption->recipient_name : $adoption->user->name, 'issued_at' => now()]);
            }
        });
    }

    public function mine(Request $request): JsonResponse
    {
        return response()->json(['data' => Adoption::where('user_id', $request->user()->id)->with(['rhino.species', 'package', 'transaction', 'certificate'])->latest()->paginate(10)]);
    }

    public function verify(string $number): JsonResponse
    {
        $cert = Certificate::where('number', $number)->whereHas('adoption', fn ($q) => $q->where('status', 'active')->where('ends_at', '>=', now()))->with('adoption:id,ends_at,status')->first();
        if (! $cert) {
            return response()->json(['data' => ['valid' => false, 'message' => 'Certificate not found or expired.']], 404);
        }

        return response()->json(['data' => ['valid' => true, 'number' => $cert->number, 'name' => $cert->name_on_certificate, 'issued_at' => $cert->issued_at, 'expires_at' => $cert->adoption->ends_at]]);
    }
}
