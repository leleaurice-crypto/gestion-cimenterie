<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Cimenterie</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="/">Gestion Cimenterie</a>

        <div>
            <a href="/clients" class="btn btn-outline-light btn-sm">Clients</a>
            <a href="/semis" class="btn btn-outline-light btn-sm">Semis</a>
            <a href="/commandes" class="btn btn-outline-light btn-sm">Commandes</a>
        </div>
        
    </div>
</nav>

<div class="container mt-4">
    @yield('content')
</div>

</body>
</html>