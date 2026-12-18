@switch($statut)
    @case('paye')
        <span class="badge badge-success">Payé</span>
        @break
    @case('acompte')
        <span class="badge badge-warning">Acompte versé</span>
        @break
    @case('non_paye')
        <span class="badge badge-danger">Non payé</span>
        @break
    @default
        <span class="badge badge-secondary">—</span>
@endswitch
