{{-- ViewingsSection.jsx: every loaded viewing, with the listing and broker looked up and a status select. --}}
@extends('admin.layout')

@section('dashboard')
    <x-dashboard.panel title="Lịch hẹn xem" :count="count($workspace->viewings).' yêu cầu'">
        <x-slot:action>
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.viewings', ['export' => 'csv']) }}">Xuất CSV</a>
        </x-slot:action>
        <x-dashboard.viewings-table :viewings="$workspace->viewings" status-route="admin.viewings.status" :lookup="$lookup" />
    </x-dashboard.panel>
@endsection
