<x-layouts.app title="Tutorial Lengkap Rinciin" activeMenu="tutorial" headerTitle="Tutorial Rinciin" :backUrl="route('app.calculator.index')">
    @include('partials.tutorial-guide', ['inApp' => true])
</x-layouts.app>
