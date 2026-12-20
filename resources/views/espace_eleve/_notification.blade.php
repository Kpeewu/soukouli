@if ($notification = Session::get('notification'))
    @php
        $type = $notification['type'] ?? 'info';
        $type = $type === 'error' ? 'danger' : $type;
    @endphp
    <div class="alert alert-{{ $type }} alert-dismissable" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Fermer">
            <span aria-hidden="true">&times;</span>
        </button>
        <p class="mb-0">{{ $notification['message'] }}</p>
    </div>
@endif
