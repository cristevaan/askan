@php
    $inputId = $inputId ?? 'attachments';
    $attachmentErrors = array_merge(
        $errors->get('attachments'),
        ...array_values($errors->get('attachments.*')),
    );
@endphp

<div>
    <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700">Lampiran File (Opsional)</label>
    <input
        id="{{ $inputId }}"
        name="attachments[]"
        type="file"
        multiple
        accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.zip,image/jpeg,image/png,image/webp,application/pdf,text/plain,application/zip,application/x-zip-compressed"
        class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
    >
    <p class="mt-1.5 text-xs text-slate-500">
        Maksimal 3 file per Message, ukuran maksimal 5 MB per file. Format yang didukung: JPG, PNG, WebP, PDF, TXT, dan ZIP.
    </p>
    @foreach ($attachmentErrors as $error)
        <p class="mt-1 text-xs text-rose-600">{{ $error }}</p>
    @endforeach
</div>
