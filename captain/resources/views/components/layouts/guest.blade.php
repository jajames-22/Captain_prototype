{{-- Anonymous Blade component wrapper forwarding to layouts/guest.blade.php --}}
@include('layouts.guest', ['slot' => $slot, 'title' => $title ?? null])

