@if ($errors->any())
    <div id="validation-summary" class="alert-error mb-5" role="alert" tabindex="-1">
        <div>
            <p class="font-semibold">Please correct the following before continuing:</p>
            <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
