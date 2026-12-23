@extends('emails.layout', ['title' => 'Perubahan Status Ticket'])

@section('content')
    @if ($status === \App\Enums\TicketStatus::Resolved)
        <h1 style="margin:0 0 12px;font-size:18px;color:#0f172a;">Status Ticket Diperbarui: Resolved</h1>
        <p style="margin:0 0 16px;font-size:14px;color:#334155;">
            Ticket Anda kini berstatus <strong>Resolved</strong>. Jika kendala sudah teratasi, silakan buka Ticket dan klik tombol <strong>Konfirmasi Selesai</strong> agar kuota Active Ticket Anda segera dibebaskan.
        </p>
        <p style="margin:0 0 16px;font-size:14px;color:#334155;">
            Apabila Anda tidak mengirim konfirmasi atau balasan dalam <strong>7 hari</strong> (168 jam), sistem akan menutup Ticket ini secara otomatis menjadi <strong>Closed</strong>. Jika masalah masih terjadi, Anda tetap dapat membalas untuk membukanya kembali ke <strong>Open</strong>.
        </p>
    @else
        @php
            $closureReason = match ($closedByType) {
                \App\Enums\ClosedByType::Customer => 'ditutup oleh Anda (Customer)',
                \App\Enums\ClosedByType::Admin => 'ditutup oleh Admin',
                \App\Enums\ClosedByType::System => 'ditutup otomatis oleh sistem setelah 7 hari berstatus Resolved',
                default => 'ditutup',
            };
        @endphp
        <h1 style="margin:0 0 12px;font-size:18px;color:#0f172a;">Status Ticket Diperbarui: Closed</h1>
        <p style="margin:0 0 16px;font-size:14px;color:#334155;">
            Ticket Anda kini berstatus <strong>Closed</strong> ({{ $closureReason }}). Percakapan ini bersifat <em>read-only</em> dan kuota Active Ticket Anda telah dibebaskan.
        </p>
    @endif

    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 20px;background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;">
        <tr>
            <td style="padding:10px 14px;color:#64748b;width:130px;">Kode Ticket</td>
            <td style="padding:10px 14px;font-weight:600;color:#0f172a;">{{ $ticketCode }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#64748b;">Subjek</td>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#0f172a;">{{ $ticketSubject }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;color:#64748b;">Status Baru</td>
            <td style="padding:10px 14px;border-top:1px solid #e2e8f0;font-weight:600;color:#0f172a;">{{ $status->label() }}</td>
        </tr>
    </table>

    <p style="margin:0 0 12px;">
        <a href="{{ $ticketUrl }}" style="display:inline-block;padding:10px 18px;background-color:#4f46e5;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:600;">
            Lihat Ticket Anda
        </a>
    </p>
    <p style="margin:0;font-size:12px;color:#64748b;">
        Atau salin tautan ini: <a href="{{ $ticketUrl }}" style="color:#4f46e5;">{{ $ticketUrl }}</a>
    </p>
@endsection
