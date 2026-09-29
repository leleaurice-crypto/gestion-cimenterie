@extends('layouts.app')

@section('title', 'Nouvelle commande')

@section('content')

<x-page-header titre="Nouvelle commande"
               :fil="['Commandes' => route('commandes.index'), 'Nouvelle commande' => null]" />

@include('commandes._form', ['action' => route('commandes.store')])

@endsection
