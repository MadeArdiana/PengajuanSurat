@extends('layouts.app')

@section('title', 'Edit Kategori')
@section('content')
    <div class="auth-card">
        <h1 class="auth-title">Edit Kategori</h1>

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.categories.update', $category) }}">
            @csrf
            @method('PUT')
            <div class="field">
                <label for="name">Nama Kategori</label>
                <input type="text" id="name" name="name" value="{{ old('name', $category->name) }}" required autofocus>
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3">{{ old('description', $category->description) }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Simpan</button>
        </form>
    </div>
@endsection