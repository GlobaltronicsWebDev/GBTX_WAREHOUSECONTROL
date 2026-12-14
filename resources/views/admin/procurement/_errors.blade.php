@if ($errors->any())
    <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">
        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
