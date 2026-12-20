@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('dashboard')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">
                        Mes notifications
                        @if ($totalNonLues)
                            <span class="badge badge-pill badge-danger align-middle font-size-sm">{{ $totalNonLues }} non lue{{ $totalNonLues > 1 ? 's' : '' }}</span>
                        @endif
                    </h1>
                </div>
                <div class="mt-3 mt-sm-0 d-flex">
                    @if ($totalNonLues)
                        <form action="{{ route('notifications.tout-lire') }}" method="POST" class="mr-2">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fa fa-check-double mr-1"></i> Tout marquer comme lu
                            </button>
                        </form>
                    @endif
                    <form action="{{ route('notifications.vider-lues') }}" method="POST"
                        onsubmit="return confirm('Supprimer toutes les notifications déjà lues ?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-light">
                            <i class="fa fa-trash-alt mr-1"></i> Supprimer les lues
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="content">
        @if ($alerte = Session::get('alerte'))
            <div class="alert alert-{{ $alerte['type'] === 'success' ? 'success' : 'danger' }} alert-dismissable" role="alert">
                <button type="button" class="close" data-dismiss="alert" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
                <p class="mb-0">{{ $alerte['message'] }}</p>
            </div>
        @endif

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <form method="GET" action="{{ route('notifications.index') }}" class="d-flex flex-wrap align-items-center w-100">
                    <select name="categorie" class="form-control form-control-sm mr-2 mb-1" style="max-width: 240px;"
                        onchange="this.form.submit()">
                        <option value="">Toutes les catégories</option>
                        @foreach ($categories as $code => $cat)
                            <option value="{{ $code }}" @selected($categorie === $code)>{{ $cat['label'] }}</option>
                        @endforeach
                    </select>
                    <div class="custom-control custom-switch mb-1">
                        <input type="checkbox" class="custom-control-input" id="non_lues" name="non_lues" value="1"
                            @checked($nonLues) onchange="this.form.submit()">
                        <label class="custom-control-label" for="non_lues">Non lues uniquement</label>
                    </div>
                </form>
            </div>
            <div class="block-content p-0">
                @forelse ($notifications as $notification)
                    @php($data = $notification->data)
                    <div class="d-flex align-items-start px-3 py-3 border-bottom {{ $notification->read_at ? '' : 'bg-body-light' }}">
                        <div class="mr-3 mt-1">
                            <i class="fa fa-fw fa-lg {{ $data['icone'] ?? 'fa-bell' }} text-{{ $data['couleur'] ?? 'info' }}"></i>
                        </div>
                        <div class="flex-fill">
                            <a href="{{ route('notifications.ouvrir', $notification->id) }}"
                                class="text-dark {{ $notification->read_at ? 'font-w500' : 'font-w700' }}">
                                {{ $data['titre'] ?? 'Notification' }}
                            </a>
                            <div class="text-muted">{{ $data['message'] ?? '' }}</div>
                            <div class="font-size-sm text-muted mt-1">
                                <span class="badge badge-light">{{ $categories[$data['categorie'] ?? '']['label'] ?? 'Général' }}</span>
                                <span title="{{ $notification->created_at?->format('d/m/Y H:i') }}">{{ $notification->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                        <div class="ml-2 d-flex">
                            @unless ($notification->read_at)
                                <form action="{{ route('notifications.lue', $notification->id) }}" method="POST" class="mr-1">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-alt-success" title="Marquer comme lue">
                                        <i class="fa fa-check"></i>
                                    </button>
                                </form>
                            @endunless
                            <form action="{{ route('notifications.destroy', $notification->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-alt-danger" title="Supprimer">
                                    <i class="fa fa-times"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5">
                        <i class="fa fa-bell-slash fa-2x mb-2"></i>
                        <p class="mb-0">Aucune notification.</p>
                    </div>
                @endforelse
            </div>
        </div>

        <div class="d-flex justify-content-center">
            {{ $notifications->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
