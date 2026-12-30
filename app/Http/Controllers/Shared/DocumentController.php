<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentPriceDiscount;
use App\Models\QualificationApproval;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hands out the private documents of a reservation, only to staff and to the customer who sent them.
 */
class DocumentController extends Controller
{
    /** Shown in the browser. Anything else is downloaded, so that an uploaded page can never run on this site. */
    private const VIEWABLE = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
    ];

    public function qualification(Request $request, QualificationApproval $qualification): StreamedResponse
    {
        return $this->respond($request->user(), $qualification->user_id, $qualification->qualification, "qualification-{$qualification->id}");
    }

    public function discountProof(Request $request, PaymentPriceDiscount $discount): StreamedResponse
    {
        return $this->respond($request->user(), $discount->payment?->user_id, $discount->discount_proof_path, "discount-proof-{$discount->id}");
    }

    /** Older reservations keep their proof on the payment itself. */
    public function paymentProof(Request $request, Payment $payment): StreamedResponse
    {
        return $this->respond($request->user(), $payment->user_id, $payment->discount_proof_path, "discount-proof-{$payment->id}");
    }

    private function respond(User $user, ?int $ownerId, ?string $path, string $name): StreamedResponse
    {
        abort_unless($user->canAccessAdminPanel() || $user->id === $ownerId, 403);
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = self::VIEWABLE[$extension] ?? null;

        return Storage::disk('local')->response($path, "$name.$extension", [
            'Content-Type' => $type ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $type ? 'inline' : 'attachment');
    }
}
