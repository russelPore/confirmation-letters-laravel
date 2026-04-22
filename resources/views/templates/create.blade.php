@extends('layouts.app')
@section('title', 'Create Template')
@section('page-title', 'Create New Template')

@section('content')
@php
    // Create empty template object for the edit view
    $template = (object) [
        'name' => '',
        'description' => '',
        'category' => 'confirmation',
        'content' => '',
        'components' => [],
        'is_default' => false,
        'is_active' => true,
    ];
@endphp

@include('templates._form')
@endsection