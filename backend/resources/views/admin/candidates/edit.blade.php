@extends('admin.layouts.master')

@section('title', 'Edit Candidate')
@section('heading', 'Edit Candidate')
@section('subheading', ($candidate->user?->name ?? 'Candidate').' · '.$candidate->candidate_id)

@section('content')
    @include('admin.candidates._form')
@endsection
