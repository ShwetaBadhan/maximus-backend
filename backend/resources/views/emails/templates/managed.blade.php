@extends('emails.layouts.branded')

@section('title', $subjectLine ?? 'Notification')

@section('content')
    <div style="margin:0;font-size:15px;line-height:1.7;color:#334155;">
        {!! $data['body'] !!}
    </div>
@endsection
