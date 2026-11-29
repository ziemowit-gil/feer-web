@if (session('status'))
    <div role="status" class="mb-4 rounded-md bg-green-50 px-4 py-3 text-sm font-bold text-green-900"><i class="fa-solid fa-circle-check mr-1" aria-hidden="true"></i>{{ session('status') }}</div>
@endif
@if (session('error'))
    <div role="alert" class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm font-bold text-red-900"><i class="fa-solid fa-triangle-exclamation mr-1" aria-hidden="true"></i>{{ session('error') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-900">
        <p class="font-bold">Popraw błędy w formularzu ({{ $errors->count() }}):</p>
        <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
