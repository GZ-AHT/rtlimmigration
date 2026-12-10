<?php

namespace App\Http\Controllers\Payments;

use App\Enums\PaymentRequestStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\Student;
use App\Policies\StudentPolicy;
use App\Support\Settings\SettingsRepository;
use App\Support\Signature;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Downloadable invoices and receipts (REQ §12.5 rule 12, §9.1 "Student
 * Invoices" and "Payment Receipts"). Mounted in all four areas; the
 * policies decide who may open which document.
 */
class PaymentDocumentController extends Controller
{
    public function invoice(PaymentRequest $paymentRequest, SettingsRepository $settings): Response
    {
        Gate::authorize('view', $paymentRequest);

        $paymentRequest->load(['student.user', 'student.profile', 'type', 'file.country', 'requester', 'payments' => fn ($q) => $q->where('status', PaymentStatus::Confirmed->value)->with(['method', 'confirmer'])]);
        // Once Accounts has confirmed a payment on the invoice, the manager who verified it signs too.
        // Gateway payments are confirmed by the system, so they have nobody to sign.
        $verifier = $paymentRequest->payments->whereNotNull('confirmed_by')->sortByDesc('confirmed_at')->first()?->confirmer;

        return Pdf::loadView('pdf.invoice', ['invoice' => $paymentRequest, 'company' => self::company($settings), 'copy' => self::copyLabel($paymentRequest->student), 'signatures' => [
            // The applicant's signature prints on every copy of the invoice; Accounts' once it is verified.
            'applicant' => Signature::dataUri($paymentRequest->student->user),
            'accounts' => Signature::dataUri($verifier),
        ], 'verifiedBy' => $verifier?->name])
            ->setPaper('a4')
            ->download($paymentRequest->invoice_number.'.pdf');
    }

    public function receipt(Payment $payment, SettingsRepository $settings): Response
    {
        Gate::authorize('view', $payment);
        // A receipt exists only once the money is confirmed.
        abort_unless($payment->status === PaymentStatus::Confirmed && $payment->receipt_number !== null, 404);

        $payment->load(['request.type', 'request.file.country', 'student.user', 'student.profile', 'method', 'confirmer']);

        return Pdf::loadView('pdf.receipt', ['payment' => $payment, 'company' => self::company($settings), 'copy' => self::copyLabel($payment->student), 'signatures' => [
            // The same two signatures print on every copy: the student's and the Accounts manager who confirmed it.
            'applicant' => Signature::dataUri($payment->student->user),
            'accounts' => Signature::dataUri($payment->confirmer),
        ]])
            ->setPaper('a4')
            ->download($payment->receipt_number.'.pdf');
    }

    /** Everything one student has been billed, has paid and still owes. */
    public function statement(Student $student, SettingsRepository $settings): Response
    {
        $user = auth()->user();
        abort_unless(StudentPolicy::isOwner($user, $student)
            || ($user->can('payments.view') && (PaymentRequest::seesAll($user) || $student->counselor_id === $user->id)), 403);

        $student->load(['user', 'profile', 'counselor']);
        $requests = $student->paymentRequests()->with(['type', 'file'])->get()->reverse();
        $payments = $student->payments()->with(['request', 'method'])->get()->reverse();
        $counted = $requests->reject(fn (PaymentRequest $r) => $r->status === PaymentRequestStatus::Cancelled);
        $billed = (int) $counted->sum('amount');
        $paid = (int) $counted->sum('amount_paid');

        return Pdf::loadView('pdf.statement', [
            'student' => $student,
            'requests' => $requests,
            'payments' => $payments,
            'currency' => config('payments.currency', 'BDT'),
            'totals' => [
                'billed' => $billed,
                'paid' => $paid,
                'refunded' => (int) $counted->sum('amount_refunded'),
                'due' => max(0, $billed - $paid),
                'awaiting' => (int) $payments->filter(fn (Payment $p) => $p->status->isAwaitingDecision())->sum('amount'),
            ],
            'company' => self::company($settings),
        ])
            ->setPaper('a4')
            ->download('statement-'.$student->student_number.'.pdf');
    }

    /** The student gets the applicant's copy, the Super Admin and Accounts the office copy, other staff (counselor) the file copy. */
    private static function copyLabel(Student $student): string
    {
        $user = auth()->user();

        return match (true) {
            StudentPolicy::isOwner($user, $student) => 'APPLICANT’S COPY',
            $user->isSuperAdmin() || $user->hasRole(Role::Accounts->value) => 'OFFICE COPY',
            default => 'FILE COPY',
        };
    }

    /** @return array{name: string, tagline: string|null, address: string|null, phone: string|null, email: string|null} */
    public static function company(SettingsRepository $settings): array
    {
        return [
            'name' => (string) $settings->get('general.site_name', config('app.name')),
            'tagline' => $settings->get('general.tagline'),
            'address' => $settings->get('general.address'),
            'phone' => $settings->get('general.phone'),
            'email' => $settings->get('general.contact_email'),
        ];
    }
}
