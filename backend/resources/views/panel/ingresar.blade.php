<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#FFC6E1">
  <title>Acceso · La Guapería</title>
  <style>
    *{box-sizing:border-box}body{min-height:100vh;margin:0;display:grid;place-items:center;padding:20px;background:#fffafc;color:#211a1e;font:15px system-ui,sans-serif}
    main{width:min(100%,400px);padding:28px;background:white;border:1px solid #f3dce8;border-radius:24px;box-shadow:0 10px 40px #32162512}
    img{display:block;width:100px;height:100px;object-fit:contain;margin:auto}h1{text-align:center;font:500 30px Georgia,serif}label{display:block;margin:18px 0 6px}
    input,button{width:100%;min-height:48px;padding:12px;border-radius:12px;font:inherit}input{border:1px solid #d6afc0;background:#fffafc}button{margin-top:22px;border:0;background:#211a1e;color:white;font-weight:600}
    .error{color:#963d64;line-height:1.5}.ayuda{text-align:center;color:#6e6269;font-size:13px}
  </style>
</head>
<body><main>
  <img src="{{ asset('iconos/icon-192.png') }}" alt="La Guapería">
  <h1>Panel de Yare</h1>
  <p class="ayuda">Ingresa con tu usuario administrativo.</p>
  @if ($errors->any()) <p class="error" role="alert">{{ $errors->first() }}</p> @endif
  <form method="post" action="{{ url('/panel/ingresar') }}">
    @csrf
    <label for="usuario">Usuario</label>
    <input id="usuario" name="usuario" autocomplete="username" required maxlength="100" value="{{ old('usuario') }}">
    <label for="password">Contraseña</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="200">
    <button>Entrar</button>
  </form>
</main></body></html>
