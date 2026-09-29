@extends('layouts.app')

@section('title', 'Nouveau compte')

@section('content')

<x-page-header titre="Nouveau compte" :fil="['Comptes' => route('comptes.index'), 'Nouveau compte' => null]" />

@include('comptes._form', ['action' => route('comptes.store')])

@endsection
