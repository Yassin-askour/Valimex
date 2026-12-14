<?php
require __DIR__ . '/Config/config.php';
require_once __DIR__ . '/../Landing_Assets/valimex-auth.php';
session_start();

$cities = $pdo->query("SELECT name FROM villes WHERE statu = 'Active' ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
publicAuthStart('livreur', 'register', 'Créer un compte livreur', 'Complétez vos informations pour accéder à votre espace livreur.');
?>
<p class="auth-required"><span aria-hidden="true">*</span> Champs obligatoires</p>
<form id="formAuthentication" class="auth-form" data-public-auth action="operations/Inscription" method="post">
    <?= valimexFormTokenField('register') ?>
    <fieldset>
        <legend>Votre identité</legend>
        <div class="auth-fields">
            <div class="auth-field mb-6">
                <label for="full_name">Nom complet <span aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="full_name" name="full_name" autocomplete="name" required>
            </div>
            <div class="auth-field mb-6">
                <label for="cin">CIN <span aria-hidden="true">*</span></label>
                <input class="form-control" type="text" id="cin" name="cin" autocapitalize="characters" autocomplete="off" spellcheck="false" required>
            </div>
        </div>
    </fieldset>
    <fieldset>
        <legend>Vos coordonnées</legend>
        <div class="auth-fields">
            <div class="auth-field mb-6">
                <label for="phone">Téléphone <span aria-hidden="true">*</span></label>
                <input class="form-control" type="tel" id="phone" name="phone" autocomplete="tel" required>
            </div>
            <div class="auth-field mb-6">
                <label for="email">Adresse e-mail <span aria-hidden="true">*</span></label>
                <input class="form-control" type="email" id="email" name="email" autocomplete="email" autocapitalize="none" spellcheck="false" required>
            </div>
            <?php publicAuthCity($cities); ?>
        </div>
    </fieldset>
    <?php publicAuthPassword('password', 'Mot de passe *', 'new-password', true, '8 caractères minimum.'); ?>
    <div class="auth-field mb-6">
        <label class="auth-check" for="terms-conditions">
            <input type="checkbox" id="terms-conditions" name="terms" required>
            <span>J’accepte la politique de confidentialité et les conditions.</span>
        </label>
    </div>
    <button class="auth-submit" type="submit">Créer mon compte <i class="ti ti-arrow-right" aria-hidden="true"></i></button>
</form>
<p class="auth-related">Déjà un compte ? <a href="Connecter">Se connecter</a></p>
<?php publicAuthEnd();
