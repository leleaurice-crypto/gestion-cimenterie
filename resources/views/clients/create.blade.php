@extends('layouts.app')

@section('title', 'Nouveau client')

@section('content')

<x-page-header titre="Nouveau client" :fil="['Clients' => route('clients.index'), 'Nouveau client' => null]" />

@include('clients._form', ['client' => new \App\Models\Client(), 'action' => route('clients.store')])

@endsection
