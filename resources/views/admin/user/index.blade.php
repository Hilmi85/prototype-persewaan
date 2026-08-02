@extends('admin.layouts.master')
@section('title', 'Data User')

@section('content')
<div class="page-heading">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h3>Data User</h3>
            <p class="text-muted mb-0">
                Kelola data pengguna sistem Quin Salon, baik admin maupun customer.
            </p>
        </div>
        <div>
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Tambah User
            </a>
        </div>
    </div>
</div>

<div class="page-content">
    <section class="section">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Daftar User</h4>
            </div>

            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <p class="mb-0"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</p>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <x-admin.table-controls
                    :action="route('users.index')"
                    :paginator="$users"
                    search-placeholder="Username, nama, email, HP, atau alamat"
                    search-id="users-search"
                    per-page-id="users-per-page"
                    filter-id="users-filters"
                >
                    <div class="admin-table-filter-field">
                        <label for="users-role" class="form-label">
                            Role
                        </label>
                        <select
                            id="users-role"
                            name="role_id"
                            class="form-select"
                        >
                            <option value="">Semua role</option>
                            @foreach($roles as $role)
                                <option
                                    value="{{ $role->id }}"
                                    @selected((int) request('role_id') === (int) $role->id)
                                >
                                    {{ ucfirst($role->role_name) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </x-admin.table-controls>

                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">No</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>No. Telp</th>
                                <th>Alamat</th>
                                <th>Role</th>
                                <th style="width: 180px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($users as $index => $user)
                                <tr>
                                    <td>{{ $users->firstItem() + $index }}</td>
                                    <td>{{ $user->username ?? '-' }}</td>
                                    <td class="fw-semibold">{{ $user->fullname }}</td>
                                    <td>{{ $user->email ?? '-' }}</td>
                                    <td>{{ $user->phone ?? '-' }}</td>
                                    <td>{{ $user->address ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-primary text-capitalize">
                                            {{ $user->role->role_name ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('users.edit', $user->id) }}" class="btn btn-warning btn-sm">
                                                <i class="bi bi-pencil"></i>
                                            </a>

                                            <form action="{{ route('users.destroy', $user->id) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <x-admin.table-empty
                                    colspan="8"
                                    message="Belum ada data user."
                                />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-admin.table-pagination :paginator="$users" />
            </div>
        </div>
    </section>
</div>
@endsection
