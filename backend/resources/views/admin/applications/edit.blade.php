@extends('admin.layouts.master')

@section('title', 'Edit Application')
@section('heading', 'Edit Application')
@section('subheading', ($application->application_id ?? 'Application').' · '.($application->job?->title ?? 'Job removed'))

@section('content')
    @include('admin.applications._form')
@endsection
