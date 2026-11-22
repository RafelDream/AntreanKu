@extends('layouts.crm')

@section('title', 'Dashboard petugas')

@section('content')
    <div x-data="dashboardAntrean()" @keydown.escape.window="tutupDialog()">
        @include('crm.dashboard.partials.status_bar')
        @include('crm.dashboard.partials.active_call')
        @include('crm.dashboard.partials.summary')
        @include('crm.dashboard.partials.table')
        @include('crm.dashboard.partials.confirm')
    </div>
@endsection