<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Identitas Karyawan - {{ $employee->name }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 py-8">
    <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 shadow-lg">
        <div class="flex items-center gap-4">
            <img src="{{ $employeePhotoUrl }}" alt="Foto {{ $employee->name }}" class="h-24 w-24 rounded-xl border border-slate-200 object-cover">
            <div>
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">Identitas Terverifikasi</p>
                <h1 class="text-2xl font-bold text-slate-900">{{ $employee->name }}</h1>
                <p class="text-slate-600">{{ $employee->position ?? 'Karyawan' }}</p>
            </div>
        </div>

        <div class="mt-6 grid gap-3 rounded-xl bg-slate-50 p-4 text-sm">
            <div>
                <p class="text-slate-500">ID Karyawan</p>
                <p class="font-semibold text-slate-900">EMP-{{ str_pad((string) $employee->id, 5, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div>
                <p class="text-slate-500">Email</p>
                <p class="font-medium text-slate-900">{{ $employee->email ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500">Telepon</p>
                <p class="font-medium text-slate-900">{{ $employee->phone ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500">Tanggal Bergabung</p>
                <p class="font-medium text-slate-900">{{ $employee->join_date?->format('d M Y') ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500">Status</p>
                <p class="font-semibold {{ $employee->is_active ? 'text-emerald-600' : 'text-slate-600' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</p>
            </div>
        </div>
    </div>
</body>
</html>
