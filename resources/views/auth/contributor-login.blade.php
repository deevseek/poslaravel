<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Contributor</title>
    <style>
        body { font-family: Arial, sans-serif; background:#f5f7fb; margin:0; }
        .card { max-width:420px; margin:80px auto; background:#fff; padding:24px; border-radius:10px; box-shadow:0 8px 24px rgba(0,0,0,.08); }
        input, button, textarea { width:100%; padding:10px; margin-top:8px; margin-bottom:14px; }
        .error { color:#c00; font-size:14px; margin-bottom:10px; }
    </style>
</head>
<body>
<div class="card">
    <h2>Contributor Login</h2>
    @if($errors->any()) <div class="error">{{ $errors->first() }}</div> @endif
    <form method="POST" action="{{ route('contributor.login.store') }}">
        @csrf
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required>
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit">Masuk</button>
    </form>
</div>
</body>
</html>
