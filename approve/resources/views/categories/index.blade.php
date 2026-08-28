@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('content')
    <div class="page-head">
        <h1 class="page-title">Kategori Aplikasi</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">Tambah Kategori</a>
    </div>

    @if ($categories->isEmpty())
        <div class="empty">Belum ada kategori. Tambahkan kategori pertama.</div>
    @else
        @foreach ($categories as $category)
            <div class="card">
                <div class="card-head">
                    <div>
                        <h2 class="card-title">{{ $category->name }}</h2>
                        @if ($category->description)
                            <p class="card-desc">{{ $category->description }}</p>
                        @endif
                        <p class="card-desc">{{ $category->apps_count }} aplikasi</p>
                    </div>
                    <div class="card-actions">
                        <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm">Edit</a>
                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                              onsubmit="return confirm('Hapus kategori ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    @endif
@endsection