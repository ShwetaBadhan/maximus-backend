@extends('emails.layouts.branded')

@section('title', $subjectLine ?? 'A message from Maximus')

@section('content')
    <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#334155;">Hello {{ $data['name'] }},</p>
    <div style="margin:0;font-size:15px;line-height:1.7;color:#334155;">
        {!! $data['body'] !!}
    </div>
@endsection
