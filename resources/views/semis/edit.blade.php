@extends('layouts.app')

@section('title', 'Modifier le semi')

@section('content')

<x-page-header titre="Modifier le semi" :sous-titre="$semi->numero"
               :fil="['Semis' => route('semis.index'), $semi->numero => route('semis.show', $semi), 'Modifier' => null]" />

@include('semis._form', ['action' => route('semis.update', $semi)])

@endsection
