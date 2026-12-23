@extends('emails.layout', ['title' => 'Ticket Baru'])

@section('content')
    <h1 style="margin:0 0 12px;font-size:18px;color:#0f172a;">Ticket Baru Masuk</h1>
    <p style="margin:0 0 16px;font-size:14px;color:#334155;">
        Halo Admin, sebuah Ticket baru telah dibuat oleh Customer dan menunggu peninjauan Anda.
    </p>

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 20px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;">
        <tr>
            <td style="padding:10px 14px;color:#64748b;width:130px;">Kode Ticket</td>
            <td style="padding:10px 14px;font-weight:600;color:#0f172a;">{{ $ticketCode }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#64748b;">Category</td>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#0f172a;">{{ $categoryName }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#64748b;">Subjek</td>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#0f172a;">{{ $ticketSubject }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#64748b;">Customer</td>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#0f172a;">{{ $customerName }}</td>
        </tr>
    </table>

    <p style="margin:0 0 12px;">
        <a href="{{ $ticketUrl }}" style="display:inline-block;padding:10px 18px;background-color:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;">
            Buka Ticket di Dashboard Admin
        </a>
    </p>
    <p style="margin:0;font-size:12px;color:#64748b;">
        Atau salin tautan ini: <a href="{{ $ticketUrl }}" style="color:#4f46e5;">{{ $ticketUrl }}</a>
    </p>
@endsection
