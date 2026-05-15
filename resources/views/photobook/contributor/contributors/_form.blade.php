@csrf
<input name="name" value="{{ old('name',$c->name??'') }}" placeholder="Nama" class="border rounded px-3 py-2 w-full mb-2">
<input name="email" value="{{ old('email',$c->email??'') }}" placeholder="Email" class="border rounded px-3 py-2 w-full mb-2">
<input name="phone" value="{{ old('phone',$c->phone??'') }}" placeholder="Nomor WhatsApp" class="border rounded px-3 py-2 w-full mb-2">
<input type="password" name="password" placeholder="Password" class="border rounded px-3 py-2 w-full mb-2"><input type="password" name="password_confirmation" placeholder="Konfirmasi Password" class="border rounded px-3 py-2 w-full mb-2">
<select name="role" class="border rounded px-3 py-2 w-full mb-2"><option value="admin_desainer" @selected(old('role',$c->role??'contributor')==='admin_desainer')>Admin Desainer</option><option value="contributor" @selected(old('role',$c->role??'contributor')==='contributor')>Contributor</option></select>
<select name="status" class="border rounded px-3 py-2 w-full mb-2">@foreach(['active','inactive','suspended'] as $s)<option value="{{ $s }}" @selected(old('status',$c->status??'active')===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
<button class="bg-blue-600 text-white rounded px-4 py-2">Simpan</button>
