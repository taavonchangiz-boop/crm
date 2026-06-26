@extends('layouts.app')

@section('title', $heading ?? 'سفر مشتری')
@section('heading', $heading ?? 'سفر مشتری')
@section('subtitle', $subtitle ?? '')

@section('content')
{!! $content !!}
@endsection
