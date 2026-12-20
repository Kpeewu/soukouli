@foreach($user->roles as $role)
    @php
        $badge = match (true) {
            $role->name === 'admin' => 'danger',
            $role->name === 'eleve' => 'info',
            \App\Support\UserManagementAuthorizer::isProfesseurRole($role->name) => 'success',
            default => 'primary',
        };
    @endphp
    <span class="badge badge-{{ $badge }}">{{ \App\Support\UserManagementAuthorizer::roleLabel($role->name, $cyclesByCode) }}</span>
@endforeach
