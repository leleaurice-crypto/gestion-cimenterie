@include('errors.layout', ['code' => 403, 'titre' => 'Accès refusé', 'message' => $exception->getMessage() ?: 'Vous ne pouvez pas accéder à cette page.'])
