@php
    use App\Enums\PaymentRequestStatus;
    use App\Enums\PaymentStatus;
    use App\Support\Money;

    $profile = $student->profile;
    $address = collect([$profile?->address_line, $profile?->city, $profile?->country])->filter()->implode(', ');
    $money = fn (int $minor) => Money::plain($minor, $currency);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Statement {{ $student->student_number }}</title>
@include('pdf._styles')
<style>
    .cards { margin-bottom: 18px; }
    .cards td { width: 25%; border: 1px solid #cbd5e1; padding: 9px 11px; }
    .cards .amount { font-size: 13px; font-weight: bold; }
    .section { font-size: 12px; font-weight: bold; margin: 16px 0 6px; }
    .lines { font-size: 9.5px; }
    .lines th, .lines td { padding: 6px; }
    tr { page-break-inside: avoid; }
</style>
</head>
<body>
<div class="footer">{{ $company['name'] }} · Statement of account · {{ $student->student_number }}</div>

@include('pdf._header', ['heading' => 'STATEMENT OF ACCOUNT', 'number' => 'As of '.now()->format('d M Y')])

<table class="meta">
    <tr>
        <td>
            <div class="label">Student</div>
            <strong>{{ $student->user->name }}</strong><br>
            ID: {{ $student->student_number }}<br>
            @if ($profile?->father_name)Father: {{ $profile->father_name }}<br>@endif
            @if ($profile?->mother_name)Mother: {{ $profile->mother_name }}<br>@endif
        </td>
        <td>
            <div class="label">Contact</div>
            @if ($student->phone){{ $student->phone }}<br>@endif
            @if ($student->user->contact_email){{ $student->user->contact_email }}<br>@endif
            @if ($address){{ $address }}<br>@endif
            @if ($student->counselor)Counselor: {{ $student->counselor->name }}@endif
        </td>
    </tr>
</table>

<table class="cards">
    <tr>
        <td><div class="label">Total fees</div><div class="amount">{{ $money($totals['billed']) }}</div></td>
        <td><div class="label">Paid</div><div class="amount">{{ $money($totals['paid']) }}</div></td>
        <td><div class="label">Refunded</div><div class="amount">{{ $money($totals['refunded']) }}</div></td>
        <td><div class="label">Balance due</div><div class="amount">{{ $money($totals['due']) }}</div></td>
    </tr>
</table>
<div>Balance due in words: <strong>{{ Money::words($totals['due'], $currency) }}</strong></div>
@if ($totals['awaiting'] > 0)
    <div class="muted">{{ $money($totals['awaiting']) }} is awaiting verification and is not counted as paid yet.</div>
@endif

<div class="section">Payment requests</div>
<table class="lines">
    <thead>
        <tr><th>Invoice</th><th>Date</th><th>Fee</th><th>Due date</th><th>Status</th><th class="right">Amount</th><th class="right">Paid</th><th class="right">Balance</th></tr>
    </thead>
    <tbody>
        @forelse ($requests as $r)
            <tr>
                <td>{{ $r->invoice_number }}</td>
                <td>{{ $r->created_at?->format('d M Y') }}</td>
                <td>{{ $r->type->name }}@if ($r->file)<br><span class="muted">{{ $r->file->file_number }}</span>@endif</td>
                <td>{{ $r->due_date?->format('d M Y') ?? '—' }}</td>
                <td>{{ $r->status->label() }}</td>
                <td class="right">{{ $money($r->amount) }}</td>
                <td class="right">{{ $money($r->amount_paid) }}</td>
                <td class="right">{{ $r->status === PaymentRequestStatus::Cancelled ? '—' : $money($r->outstanding()) }}</td>
            </tr>
        @empty
            <tr><td colspan="8">No payment requests yet.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="section">Payment history</div>
<table class="lines">
    <thead>
        <tr><th>Paid on</th><th>Receipt</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Status</th><th class="right">Amount</th></tr>
    </thead>
    <tbody>
        @forelse ($payments as $p)
            <tr>
                <td>{{ ($p->paid_on ?? $p->created_at)?->format('d M Y') }}</td>
                <td>{{ $p->receipt_number ?? '—' }}</td>
                <td>{{ $p->request->invoice_number }}</td>
                <td>{{ $p->method->name }}</td>
                <td style="word-break:break-all;">{{ $p->transaction_reference ?? '—' }}</td>
                <td>{{ $p->status === PaymentStatus::Confirmed ? 'Confirmed' : $p->status->label() }}</td>
                <td class="right">{{ $money($p->amount) }}</td>
            </tr>
        @empty
            <tr><td colspan="7">No payments yet.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="note">Cancelled requests are listed but not counted. Only confirmed payments count as paid. This statement is computer generated.</div>
</body>
</html>
