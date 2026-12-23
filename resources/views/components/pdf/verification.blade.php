@props(['qrCode', 'url'])
<table class="doc-verif">
    <tr>
        <td><img src="{{ $qrCode }}"></td>
        <td>
            {{ $slot }}
            <strong>Vérifier l'authenticité</strong><br>
            Scannez ce QR code ou rendez-vous sur :<br>
            <span class="url">{{ \Illuminate\Support\Str::beforeLast($url, '/') }}/<br>{{ \Illuminate\Support\Str::afterLast($url, '/') }}</span>
        </td>
    </tr>
</table>
