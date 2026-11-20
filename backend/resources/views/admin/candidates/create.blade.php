@extends('admin.layouts.master')

@section('title', 'New Candidate')
@section('heading', 'New Candidate')
@section('subheading', 'Create a candidate with full profile details')

@section('content')
    @include('admin.candidates._form')
@endsection
