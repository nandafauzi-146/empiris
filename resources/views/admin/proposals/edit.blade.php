@extends('layouts.admin')

@section('title', 'Sunting proposal — Admin Empirise')
@section('meta_description', 'Sunting, pratinjau, dan kirim proposal kepada klien.')

@section('content')
    <main>
        @include('admin.proposals.editor', ['embedded' => false])
    </main>
@endsection
