<h1><?= $link['zweck'] === 'einladung' ? 'Willkommen, ' . e($link['vorname']) : 'Neues Passwort' ?></h1>
<p class="leise">Legen Sie ein Passwort für <b><?= e($link['email']) ?></b> fest.</p>
<form method="post" action="/passwort/neu" class="stapel">
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <input type="text" name="username" value="<?= e($link['email']) ?>" autocomplete="username" hidden>
    <label for="passwort">Neues Passwort<input id="passwort" name="passwort" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required autofocus>
        <span class="feldhinweis">Mindestens <?= (int) $min ?> Zeichen. Ein Satz aus mehreren Wörtern ist leicht zu merken und sicher.</span></label>
    <label for="passwort2">Passwort wiederholen<input id="passwort2" name="passwort2" type="password" autocomplete="new-password" minlength="<?= (int) $min ?>" required></label>
    <button class="btn primaer">Passwort speichern</button>
</form>
