@if (session('status'))
    <p class="alert alert--success" role="status">{{ session('status') }}</p>
@endif
