<x-mail::message>
# Kode OTP Anda

Gunakan kode berikut untuk melihat status laporan **{{ $reference }}**:

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

Kode berlaku {{ $minutes }} menit dan dapat dipakai berulang selama masa berlaku. Setelah itu Anda perlu meminta kode baru.

Jika Anda tidak merasa memintanya, abaikan email ini. Jangan bagikan kode ini kepada siapa pun.
</x-mail::message>
