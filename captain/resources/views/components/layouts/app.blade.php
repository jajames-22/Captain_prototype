@include('layouts.app', [
    'slot' => $slot,
    'title' => $title ?? null,
    'activeGroup' => $activeGroup ?? null,
    'hideMainSidebar' => $hideMainSidebar ?? false,
    'fullBleed' => $fullBleed ?? false,
])

