@extends('layouts.app')

@section('titulo', 'Plano · '.$pedido->codigo)

@section('ancho', 'max-w-none')

@section('contenido')
    <livewire:editor-plano :pedido="$pedido" />
@endsection
