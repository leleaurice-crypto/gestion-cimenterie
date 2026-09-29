@extends('layouts.app')

@section('title', 'Modifier le compte')

@section('content')

<x-page-header titre="Modifier le compte" :sous-titre="$compte->name"
               :fil="['Comptes' => route('comptes.index'), $compte->name => null]" />

@include('comptes._form', ['action' => route('comptes.update', $compte)])

@endsection
