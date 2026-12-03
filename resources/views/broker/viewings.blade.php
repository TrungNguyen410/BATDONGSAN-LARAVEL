{{-- section === 'viewings' of BrokerDashboard.jsx --}}
@extends('broker.layout')

@section('dashboard')
    <x-dashboard.panel title="Lịch hẹn xem" :count="count($workspace->viewings).' yêu cầu'">
        <x-dashboard.viewings-table :viewings="$workspace->viewings" status-route="broker.viewings.status" />
    </x-dashboard.panel>
@endsection
