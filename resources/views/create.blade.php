<h1>Ajouter un Client</h1>

<form method="POST" action="/clients">
    <?php echo csrf_field(); ?>

    <label>Nom</label><br>
    <input type="text" name="nom"><br><br>

    <label>Téléphone</label><br>
    <input type="text" name="telephone"><br><br>

    <label>Quartier</label><br>
    <input type="text" name="quartier"><br><br>

    <button type="submit">Enregistrer</button>
</form>