@extends('layouts.dashboard')

@section('main-content')
    <div class="bg-body-light">
        <div class="content content-full">
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-center">
                <div class="d-flex align-items-center flex-sm-fill">
                    <x-back-button :fallback="route('devoir_maison.index')" class="btn btn-sm btn-secondary mr-3" />
                    <h1 class="h3 my-2 mb-0">Modifier le devoir de maison</h1>
                </div>
                <nav class="flex-sm-00-auto ml-sm-3" aria-label="breadcrumb">
                    <ol class="breadcrumb breadcrumb-alt">
                        <li class="breadcrumb-item"><a class="link-fx" href="{{ route('devoir_maison.index') }}">Devoirs de maison</a></li>
                        <li class="breadcrumb-item">{{ $devoir->exists ? 'Modification' : 'Nouveau' }}</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <div class="content">
        @include('espace_eleve._notification')

        <div class="block block-rounded">
            <div class="block-content pb-3">
                <form action="{{ route('devoir_maison.update', $devoir) }}" method="post" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    @include('devoir_maison._form')

                    <div class="text-right">
                        <a href="{{ route('devoir_maison.index') }}" class="btn btn-alt-secondary mr-1">Annuler</a>
                        <button type="submit" class="btn btn-primary"><i class="fa fa-check mr-1"></i> Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
