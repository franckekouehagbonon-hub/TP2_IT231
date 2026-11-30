<?php
/**
 * EXERCICE 2 : Système de réservation de places de cinéma (version navigateur)
 * Notions : for, while, do...while + défi (réduction de 10 %)
 *
 * IMPORTANT À COMPRENDRE :
 * Une page web "oublie" tout dès qu'elle est affichée. Pour répéter les réservations,
 * on garde l'état de la salle (places restantes, argent encaissé...) dans la SESSION
 * ($_SESSION), qui est conservée par le serveur entre deux chargements de page.
 * Chaque clic sur "Réserver" = un tour de la "boucle" de réservation.
 *
 * (La version avec de vraies boucles while / do...while dans un terminal est dans
 *  exercice2_console.php.)
 */

// session_start() doit être appelé avant tout affichage HTML : il active $_SESSION.
session_start();

// --- 1. Constantes (valeurs fixes du problème) ---------------------------------
// "const NOM = valeur;" déclare une CONSTANTE : sa valeur ne peut plus changer.
// Par convention, on l'écrit en MAJUSCULES et on l'utilise SANS le signe $.
// Avantage : pour changer le prix ou la capacité, on modifie une seule ligne.
const PLACES_TOTALES   = 30;     // capacité de la salle
const PRIX_PLACE       = 2000;   // prix d'une place en FCFA
const SEUIL_REDUCTION  = 5;      // à partir de 5 places réservées d'un coup...
const TAUX_REDUCTION   = 10;     // ...on accorde 10 % de réduction (défi)

/**
 * Remet la salle à zéro : toutes les places libres, aucun encaissement.
 * La fonction RETOURNE un tableau associatif qui décrit l'état complet de la séance ;
 * c'est ce tableau qui sera rangé dans $_SESSION['seance'].
 */
function nouvelleSeance(): array
{
    return [
        'restantes'    => PLACES_TOTALES,  // 1. Initialisation : 30 places
        'encaisse'     => 0,               // montant total encaissé par le cinéma
        'reservations' => [],              // historique : une ligne par réservation
        'cloturee'     => false,           // true quand on clôture la séance
    ];
}

/**
 * Raccourci pour protéger l'affichage (anti-XSS).
 * "string|int" (type union, PHP 8) : accepte une chaîne OU un entier.
 * (string) convertit l'entier en chaîne, car htmlspecialchars() n'accepte que du texte.
 */
function e(string|int $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Au premier passage (ou après "Nouvelle séance"), on crée l'état de la séance.
//   !isset($_SESSION['seance']) : la séance n'existe pas encore (première visite) ;
//   isset($_POST['nouvelle'])   : on a cliqué sur le bouton name="nouvelle".
if (!isset($_SESSION['seance']) || isset($_POST['nouvelle'])) {
    $_SESSION['seance'] = nouvelleSeance();
}

// $seance est une RÉFÉRENCE (&) vers $_SESSION['seance'] : toute modification
// de $seance modifie directement la session, sans devoir la recopier.
// (Sans le &, $seance serait une COPIE et les changements seraient perdus.)
$seance  = &$_SESSION['seance'];
$erreur  = '';   // message d'erreur ('' = aucune erreur)
$succes  = '';   // message de confirmation ('' = aucune réservation dans ce chargement)

// --- 2. Traitement d'une réservation ---------------------------------------
// On traite la réservation seulement si les 3 conditions sont réunies (&& = ET) :
//   - le formulaire a été envoyé (méthode POST) ;
//   - c'est le bouton "Réserver" (name="reserver") qui a été cliqué ;
//   - la séance n'est pas clôturée (! = NON).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reserver']) && !$seance['cloturee']) {

    // filter_var(..., FILTER_VALIDATE_INT) renvoie l'entier si la saisie en est un, sinon false.
    // Ex. : "4" -> 4 ; "abc", "2.5" ou "" -> false.
    // On teste ensuite avec === false (et non == false), car == confondrait false avec 0.
    $nb = filter_var($_POST['nb'] ?? '', FILTER_VALIDATE_INT);

    if ($nb === false) {
        $erreur = 'Veuillez saisir un nombre entier de places.';

    } elseif ($nb < 1) {
        // Exigence : une réservation comporte au moins une place.
        $erreur = 'Une réservation doit comporter au moins une place.';

    } elseif ($nb > $seance['restantes']) {
        // Exigence : on ne peut pas réserver plus que ce qui reste.
        $erreur = 'Impossible : il ne reste que ' . $seance['restantes'] . ' place(s).';

    } else {
        // Réservation valide : on calcule le montant.
        $montantBrut = $nb * PRIX_PLACE;
        $remise      = 0;

        // Défi : réduction de 10 % si le client réserve au moins 5 places en une fois.
        // Ex. : 5 places -> brut 10 000 FCFA, remise 1 000 FCFA, à payer 9 000 FCFA.
        // round() arrondit à l'entier le plus proche ; (int) convertit le résultat
        // (un float) en entier, puisqu'il n'y a pas de centimes en FCFA.
        if ($nb >= SEUIL_REDUCTION) {
            $remise = (int) round($montantBrut * TAUX_REDUCTION / 100);
        }
        $montantAPayer = $montantBrut - $remise;

        // Mise à jour de la salle.
        $seance['restantes'] -= $nb;              // équivaut à : restantes = restantes - nb
        $seance['encaisse']  += $montantAPayer;   // équivaut à : encaisse = encaisse + montant

        // On mémorise la réservation dans l'historique ([] ajoute une ligne à la fin du tableau).
        $seance['reservations'][] = [
            'nb'      => $nb,
            'brut'    => $montantBrut,
            'remise'  => $remise,
            'montant' => $montantAPayer,
        ];
        $succes = $nb . ' place(s) réservée(s) avec succès.';
    }
}

// Clôture manuelle de la séance (bouton "Terminer et afficher le bilan").
// Grâce à la référence &, cette valeur est aussitôt enregistrée dans la session :
// la séance restera clôturée aux chargements suivants (jusqu'à "Nouvelle séance").
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cloturer'])) {
    $seance['cloturee'] = true;
}

// --- 3. Calculs pour l'affichage ------------------------------------------
$vendues  = PLACES_TOTALES - $seance['restantes'];  // places vendues = total - restantes
$complete = ($seance['restantes'] === 0);           // salle pleine ?
$terminee = $complete || $seance['cloturee'];       // plus de réservation possible ?
$derniere = end($seance['reservations']);           // dernière réservation (false si aucune)
// Remarques :
//  - les parenthèses autour de ($seance['restantes'] === 0) ne sont pas obligatoires,
//    elles rendent juste la lecture plus claire : $complete reçoit true ou false ;
//  - end() renvoie le DERNIER élément d'un tableau. Elle sert à afficher le détail
//    de la réservation qui vient d'être faite.
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Exercice 2 – Réservation cinéma</title>
</head>
<body>
    <h1>Cinéma – Réservation de places</h1>
    <?php /* Les constantes s'affichent directement avec la balise courte d'affichage,
             sans le signe $. number_format(2000, 0, ',', ' ') donne "2 000"
             (espace comme séparateur des milliers). */ ?>
    <p>Salle de <?= PLACES_TOTALES ?> places – <?= e(number_format(PRIX_PLACE, 0, ',', ' ')) ?> FCFA la place
       (–<?= TAUX_REDUCTION ?> % dès <?= SEUIL_REDUCTION ?> places en une réservation).</p>

    <!-- PLAN DE LA SALLE : exemple de boucle for.
         for (départ; condition; pas) : $i vaut 1, 2, 3... jusqu'à 30. -->
    <h2>Plan de la salle</h2>
    <p>
    <?php /* Les places sont remplies dans l'ordre : les $vendues premières places
             sont occupées. Opérateur ternaire : condition ? siVrai : siFaux.
             $i % 10 est le RESTE de la division par 10 (modulo) : il vaut 0 pour
             10, 20 et 30, d'où un retour à la ligne toutes les 10 places. */ ?>
    <?php for ($i = 1; $i <= PLACES_TOTALES; $i++): ?>
        <?= $i <= $vendues ? '[X]' : '[ ]' ?>
        <?php if ($i % 10 === 0): ?><br><?php endif; /* retour à la ligne toutes les 10 places */ ?>
    <?php endfor; ?>
    </p>
    <p>[X] = réservée &nbsp; [ ] = libre</p>

    <!-- Message d'erreur (affiché seulement s'il y en a un). -->
    <?php if ($erreur !== ''): ?><p><strong><?= e($erreur) ?></strong></p><?php endif; ?>

    <?php /* $derniere vaut false s'il n'y a encore aucune réservation : on vérifie
             donc les deux conditions avant d'afficher le détail. */ ?>
    <?php if ($succes !== '' && $derniere): ?>
        <!-- Affichage demandé après CHAQUE réservation -->
        <div>
            <strong><?= e($succes) ?></strong><br>
            Places réservées : <?= e($derniere['nb']) ?><br>
            Places restantes : <?= e($seance['restantes']) ?><br>
            Montant à payer : <?= e(number_format($derniere['montant'], 0, ',', ' ')) ?> FCFA
            <?php if ($derniere['remise'] > 0): ?>
                (remise de <?= e(number_format($derniere['remise'], 0, ',', ' ')) ?> FCFA appliquée)
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($complete): ?>
        <p><strong>La séance est complète : toutes les places sont réservées.</strong></p>
    <?php endif; ?>

    <?php if (!$terminee): ?>
        <!-- Le formulaire n'est proposé que tant qu'il reste des places (équivalent du "tant que") -->
        <form method="post" action="">
            <label for="nb">Nombre de places à réserver (max. <?= e($seance['restantes']) ?>)</label><br>
            <!-- type="number" + min/max : le navigateur bloque déjà les valeurs hors limites.
                 Ce n'est qu'un confort : PHP refait toutes les vérifications côté serveur. -->
            <input type="number" id="nb" name="nb" min="1" max="<?= e($seance['restantes']) ?>" required>
            <!-- Deux boutons dans le même formulaire : PHP sait lequel a été cliqué
                 grâce à leur attribut name (isset($_POST['reserver']) ou isset($_POST['cloturer'])). -->
            <button type="submit" name="reserver" value="1">Réserver</button>
            <!-- formnovalidate : ce bouton envoie le formulaire SANS les contrôles
                 du navigateur (required, min...), pour pouvoir clôturer avec un champ vide. -->
            <button type="submit" name="cloturer" value="1" formnovalidate>Terminer et afficher le bilan</button>
        </form>
    <?php endif; ?>

    <?php /* count() renvoie le nombre d'éléments : l'historique n'est affiché
             que s'il contient au moins une réservation. */ ?>
    <?php if (count($seance['reservations']) > 0): ?>
        <h2>Historique des réservations</h2>
        <table>
            <tr><th>N°</th><th>Places</th><th>Montant brut</th><th>Remise</th><th>À payer</th></tr>
            <?php foreach ($seance['reservations'] as $index => $r): ?>
                <!-- foreach parcourt le tableau ligne par ligne ; $index commence à 0, d'où le +1 -->
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= e($r['nb']) ?></td>
                    <td><?= e(number_format($r['brut'], 0, ',', ' ')) ?> FCFA</td>
                    <td><?= e(number_format($r['remise'], 0, ',', ' ')) ?> FCFA</td>
                    <td><?= e(number_format($r['montant'], 0, ',', ' ')) ?> FCFA</td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <!-- Bilan toujours affiché ; son titre change selon que la séance est terminée ou non. -->
    <h2><?= $terminee ? 'Bilan final' : 'Bilan en cours' ?></h2>
    <table>
        <tr><th>Nombre total de places vendues</th><td><?= e($vendues) ?></td></tr>
        <tr><th>Nombre de places restantes</th><td><?= e($seance['restantes']) ?></td></tr>
        <tr><th>Montant total encaissé</th><td><?= e(number_format($seance['encaisse'], 0, ',', ' ')) ?> FCFA</td></tr>
    </table>

    <!-- Formulaire séparé : son bouton envoie $_POST['nouvelle'], ce qui recrée
         une séance vide en haut du fichier (appel à nouvelleSeance()). -->
    <form method="post" action="">
        <button type="submit" name="nouvelle" value="1">Nouvelle séance</button>
    </form>
</body>
</html>
