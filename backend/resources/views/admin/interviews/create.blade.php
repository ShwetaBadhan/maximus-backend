@extends('admin.layouts.master')

@php
    $selectedApplication = old('application_id');
    $selectedInterviewer = old('interviewer_user_id');
@endphp

@section('title', 'Schedule Interview')
@section('heading', 'Schedule Interview')
@section('subheading', 'Create an individual interview with full details and optional invitation')

@section('content')
    <div class="mb-3">
        <x-admin.button :href="route('admin.interviews.index')" variant="outline-secondary" icon="bi-arrow-left">Back to interviews</x-admin.button>
    </div>

    <form method="POST" action="{{ route('admin.interviews.store') }}" id="interviewCreateForm">
        @csrf
        @include('admin.interviews._form', ['interview' => null, 'applications' => $applications, 'users' => $users, 'statuses' => $statuses, 'types' => $types, 'mode' => 'create'])
    </form>
@endsection
