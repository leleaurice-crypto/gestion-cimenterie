@extends('layouts.app')

@section('title', 'Nouveau semi')

@section('content')

<x-page-header titre="Nouveau semi" :fil="['Semis' => route('semis.index'), 'Nouveau semi' => null]" />

@include('semis._form', ['semi' => new \App\Models\Semi(), 'action' => route('semis.store')])

@endsection
