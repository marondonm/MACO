<!DOCTYPE html>
<html>
<head>
    <title>Subir Inventario</title>
</head>
<body>
    <h1>Subir Inventario desde Excel</h1>

    @if(session('success'))
        <div style="color: green;">{{ session('success') }}</div>
    @endif

    <form action="{{ route('so-inv-tienda.upload') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <label for="file">Archivo Excel:</label>
        <input type="file" name="file" id="file" required>
        <button type="submit">Subir</button>
    </form>
</body>
</html>