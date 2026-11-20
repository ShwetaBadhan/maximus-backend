@extends('admin.layouts.master')

@section('title', 'New Application')
@section('heading', 'New Application')
@section('subheading', 'Create an application for an existing candidate and job')

@section('content')
    @include('admin.applications._form')
@endsection
