<?php
/**
 * EXERCICE 1 : Gestion d'un système de notation académique
 * Notions : if, elseif, else, switch
 *
 * Fonctionnement général :
 *  1. Le navigateur affiche un formulaire (nom + moyenne).
 *  2. Quand on clique sur "Valider", le formulaire est envoyé à CE MÊME fichier
 *     avec la méthode POST. PHP reçoit alors les valeurs dans le tableau $_POST.
 *  3. PHP vérifie les données, calcule la décision et prépare le bulletin.
 *  4. La partie HTML (en bas) affiche soit le formulaire, soit une erreur, soit le bulletin.
 */

// --- 1. Variables de départ -------------------------------------------------
// On les initialise AVANT le test du formulaire pour qu'elles existent toujours,
// même au premier affichage de la page (quand rien n'a encore été envoyé).
$nom      = '';    // nom saisi par l'utilisateur
$saisie   = '';    // moyenne telle que tapée (texte), pour la ré-afficher dans le champ
$erreur   = '';    // message d'erreur éventuel ("" = pas d'erreur)
$bulletin = null;  // restera null tant qu'aucun bulletin valide n'est calculé

// --- 2. Traitement du formulaire -------------------------------------------
// $_SERVER['REQUEST_METHOD'] vaut "POST" seulement si le formulaire a été envoyé.
// Au simple chargement de la page, elle vaut "GET" : on saute alors tout ce bloc.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // $_POST['nom'] ?? '' : l'opérateur ?? donne '' si la clé n'existe pas (évite une erreur).
    // trim() supprime les espaces inutiles au début et à la fin.
    $nom    = trim($_POST['nom'] ?? '');
    $saisie = trim($_POST['moyenne'] ?? '');

    // En français on écrit 12,5 ; PHP attend 12.5. On remplace donc la virgule par un point.
    $moyenneTexte = str_replace(',', '.', $saisie);

    // --- 3. Validation des données (if / elseif / else) ---
    if ($nom === '') {
        // Le nom est vide.
        $erreur = "Veuillez saisir le nom de l'étudiant.";

    } elseif (!is_numeric($moyenneTexte)) {
        // is_numeric() vaut false si la saisie n'est pas un nombre (ex. "abc" ou champ vide).
        // Le « ! » inverse le résultat : on entre ici quand ce N'EST PAS un nombre.
        // À savoir : is_numeric() accepte aussi la notation scientifique ("1e1" = 10).
        $erreur = 'La moyenne doit être un nombre (ex. 12,5).';

    } else {
        // (float) convertit le texte en nombre décimal.
        $moyenne = (float) $moyenneTexte;

        if ($moyenne < 0 || $moyenne > 20) {
            // || signifie OU : erreur si la moyenne est négative OU supérieure à 20.
            $erreur = 'Erreur : la moyenne doit être comprise entre 0 et 20.';

        } else {
            // --- 4. Détermination de la décision (if / elseif / else) ---
            // PHP teste les conditions dans l'ordre et s'arrête à la première qui est vraie.
            // C'est pourquoi on n'a besoin d'écrire que la borne supérieure de chaque tranche :
            // si on arrive à "< 12", c'est forcément que la moyenne n'était pas "< 10".
            if ($moyenne < 10) {
                $decision = 'Ajourné';        // 0 à 9,99
            } elseif ($moyenne < 12) {
                $decision = 'Passable';       // 10 à 11,99
            } elseif ($moyenne < 14) {
                $decision = 'Assez bien';     // 12 à 13,99
            } elseif ($moyenne < 16) {
                $decision = 'Bien';           // 14 à 15,99
            } else {
                $decision = 'Très bien';      // 16 à 20
            }

            // --- 5. Message personnalisé (switch) ---
            // switch compare la valeur de $decision à chaque "case".
            // "break" est indispensable : il empêche PHP de continuer dans le case suivant.
            switch ($decision) {
                case 'Très bien':
                    $message = 'Félicitations ! Excellent travail.';          // moyenne >= 16
                    break;
                case 'Bien':
                    $message = 'Très bon résultat, continuez ainsi.';
                    break;
                case 'Assez bien':
                    $message = 'Bon travail, vous pouvez encore progresser.';
                    break;
                case 'Passable':
                    $message = 'Résultat suffisant, redoublez d\'efforts pour progresser.';
                    break;
                default:
                    // "default" s'exécute si aucun case ne correspond : ici "Ajourné" (moyenne < 10).
                    $message = 'Vous devez reprendre les efforts pour réussir.';
            }

            // Remarque : on aurait pu écrire le message directement dans chaque branche
            // du if/elseif ci-dessus. Le switch est utilisé ici parce que l'exercice
            // demande de pratiquer les deux structures.

            // On regroupe tout dans un tableau associatif pour l'affichage plus bas.
            $bulletin = [
                'nom'      => $nom,
                'moyenne'  => $moyenne,
                'decision' => $decision,
                'message'  => $message,
            ];
        }
    }
}

// Fonction raccourci : htmlspecialchars() neutralise les caractères spéciaux (< > " &)
// pour qu'une saisie comme <script> ne soit jamais exécutée par le navigateur (faille XSS).
//   ENT_QUOTES : échappe aussi les guillemets simples et doubles (utile dans value="...").
//   'UTF-8'    : encodage des caractères, pour gérer correctement les accents.
// "string $texte" : le paramètre doit être une chaîne ; ": string" : la fonction renvoie une chaîne.
// Note : PHP permet d'appeler une fonction déclarée plus bas dans le fichier, mais la
// placer avant le HTML rend la lecture plus logique.
function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}
/* --- 6. Affichage HTML ------------------------------------------------------
   À partir de la balise de fermeture PHP ci-dessous, on écrit du HTML.
   Tous les calculs sont déjà faits : la partie HTML ne fait QUE de l'affichage.
   <?= ... ?> est le raccourci de <?php echo ... ?> : il affiche une valeur. */
?>
<!doctype html>
<html lang="fr">
<head>
    <!-- UTF-8 : indispensable pour afficher les accents (é, è, à...). -->
    <meta charset="UTF-8">
    <title>Exercice 1 – Notation académique</title>
</head>
<body>
    <h1>Système de notation académique</h1>

    <!-- action="" : le formulaire s'envoie à cette même page. method="post" : les données
         voyagent dans le corps de la requête (et non dans l'URL) et arrivent dans $_POST. -->
    <form method="post" action="">
        <!-- label for="nom" est relié à l'input id="nom" : cliquer sur le texte
             place le curseur dans le champ. -->
        <label for="nom">Nom de l'étudiant</label>
        <!-- name="nom" : c'est CE nom qui devient la clé dans $_POST['nom'].
             value="..." ré-affiche ce que l'utilisateur a tapé (échappé avec e()),
             pour qu'il n'ait pas à tout retaper en cas d'erreur.
             required : le navigateur refuse d'envoyer le formulaire si le champ est vide
             (contrôle pratique, mais contournable : c'est pourquoi PHP vérifie AUSSI). -->
        <input type="text" id="nom" name="nom" value="<?= e($nom) ?>" required>

        <label for="moyenne">Moyenne générale (sur 20)</label>
        <!-- type="text" (et non "number") pour accepter la virgule française "12,5".
             inputmode="decimal" affiche un clavier numérique sur téléphone. -->
        <input type="text" id="moyenne" name="moyenne" inputmode="decimal" value="<?= e($saisie) ?>" required>

        <!-- type="submit" : un clic envoie le formulaire (requête POST vers cette page). -->
        <button type="submit">Valider</button>
    </form>

    <?php /* Syntaxe alternative « if (...): ... endif; » : plus lisible que les
             accolades { } quand on mélange PHP et HTML. */ ?>
    <?php if ($erreur !== ''): ?>
        <!-- Affiché seulement s'il y a une erreur -->
        <p><?= e($erreur) ?></p>
    <?php endif; ?>

    <?php if ($bulletin !== null): ?>
        <!-- Affiché seulement si le bulletin a été calculé -->
        <h2>Bulletin récapitulatif</h2>
        <!-- Tableau à 2 colonnes : <th> = libellé, <td> = valeur. Les valeurs sont
             lues dans le tableau associatif $bulletin construit plus haut. -->
        <table>
            <tr><th>Nom de l'étudiant</th><td><?= e($bulletin['nom']) ?></td></tr>
            <!-- number_format(valeur, nb de décimales, séparateur décimal, séparateur de milliers)
                 ex. 12.5 -> "12,50". -->
            <!-- number_format() renvoie une chaîne : on peut donc la passer à e(). -->
            <tr><th>Moyenne</th><td><?= e(number_format($bulletin['moyenne'], 2, ',', ' ')) ?> / 20</td></tr>
            <tr><th>Décision</th><td><strong><?= e($bulletin['decision']) ?></strong></td></tr>
            <tr><th>Message</th><td><?= e($bulletin['message']) ?></td></tr>
        </table>
    <?php endif; ?>
</body>
</html>
