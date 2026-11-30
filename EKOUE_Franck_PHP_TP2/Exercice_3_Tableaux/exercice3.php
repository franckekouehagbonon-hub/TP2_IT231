<?php
/**
 * EXERCICE 3 : Analyse des performances commerciales d'une boutique
 * Notions : tableaux indexés et associatifs, foreach, count
 *
 * Rappel :
 *  - tableau INDEXÉ      : accès par un numéro  -> $produits[0]
 *  - tableau ASSOCIATIF  : accès par une clé    -> $produit['nom']
 *  Ici on a un tableau indexé de produits, et chaque produit est un tableau associatif.
 */

// --- 1. Stockage des produits ----------------------------------------------------
// Chaque ligne [ ... ] est un produit avec ses clés : nom, prix, quantite.
$produits = [
    ['nom' => 'Clavier',     'prix' => 5000,  'quantite' => 8],
    ['nom' => 'Souris',      'prix' => 3000,  'quantite' => 12],
    ['nom' => 'Écran',       'prix' => 75000, 'quantite' => 4],
    ['nom' => 'Casque',      'prix' => 8000,  'quantite' => 6],
    ['nom' => 'Clé USB',     'prix' => 4000,  'quantite' => 15],
    ['nom' => 'Disque dur',  'prix' => 35000, 'quantite' => 3],
];

// --- 2. Calcul du chiffre d'affaires de chaque produit -------------------------------
// foreach ($tableau as $cle => $valeur) parcourt chaque élément.
// On utilise la CLÉ ($i) pour pouvoir ajouter une nouvelle entrée 'ca' dans chaque produit.
// CA (chiffre d'affaires) = prix unitaire x quantité vendue.
// Pourquoi écrire $produits[$i]['ca'] et non $produit['ca'] ?
// Dans un foreach, $produit est une COPIE de l'élément : la modifier ne changerait
// pas le tableau d'origine. On passe donc par l'indice $i pour écrire dans $produits.
foreach ($produits as $i => $produit) {
    $produits[$i]['ca'] = $produit['prix'] * $produit['quantite'];
}
// Après cette boucle, chaque produit a 4 clés : nom, prix, quantite, ca.
// Ex. : Clavier -> 5 000 x 8 = 40 000 FCFA.

// --- 3. Chiffre d'affaires total + 6. nombre de produits différents ---------------------
// Algorithme de l'« accumulateur » : on part de 0 et on ajoute chaque valeur.
$caTotal = 0;
foreach ($produits as $produit) {
    $caTotal += $produit['ca'];          // on additionne le CA de chaque produit
}
$nbProduits = count($produits);          // count() = nombre d'éléments du tableau

// --- 4 et 5. Meilleur CA, plus grande quantité, et moins vendu (étapes 5 + bonus) ---------
// Méthode : on suppose que le PREMIER produit est le meilleur, puis on le compare aux autres.
// Si un produit fait mieux, il prend la place du "champion" actuel.
$meilleurCA       = $produits[0];
$plusVendu        = $produits[0];
$moinsVendu       = $produits[0];

// Une seule boucle suffit pour les trois recherches (meilleur CA, max et min de quantité).
// On utilise ">" et "<" stricts : en cas d'égalité, c'est le PREMIER produit trouvé qui est gardé.
foreach ($produits as $produit) {
    if ($produit['ca'] > $meilleurCA['ca']) {
        $meilleurCA = $produit;
    }
    if ($produit['quantite'] > $plusVendu['quantite']) {
        $plusVendu = $produit;
    }
    if ($produit['quantite'] < $moinsVendu['quantite']) {   // "<" : on cherche le MINIMUM
        $moinsVendu = $produit;
    }
}

// --- Exigences supplémentaires ----------------------------------------------------------
// Produits dont la quantité vendue est >= 8 : on construit un nouveau tableau filtré.
$produitsPopulaires = [];
foreach ($produits as $produit) {
    if ($produit['quantite'] >= 8) {
        $produitsPopulaires[] = $produit;    // [] ajoute à la fin du nouveau tableau
    }
}

// CA moyen par produit = CA total / nombre de produits.
// L'opérateur / peut donner un nombre décimal (float) ; fcfa() l'arrondira à l'affichage.
// (Pas de risque de division par zéro ici : le tableau contient 6 produits.)
$caMoyen = $caTotal / $nbProduits;

// --- Défi : recherche d'un produit par son nom -------------------------------------------
// Le formulaire utilise la méthode GET : le mot cherché est dans l'URL (?recherche=souris)
// et PHP le lit dans $_GET.
// ?? '' : si l'URL ne contient pas ?recherche=..., on obtient une chaîne vide.
$recherche = trim($_GET['recherche'] ?? '');
$resultats = [];   // tableau des produits trouvés (vide au départ)
if ($recherche !== '') {
    foreach ($produits as $produit) {
        // mb_stripos() cherche un texte DANS un autre sans tenir compte des majuscules/minuscules
        // ("mb_" = compatible avec les accents). Renvoie false si rien n'est trouvé.
        // Ainsi "ecran" ne trouve pas "Écran" (accent), mais "cl" trouve "Clavier" et "Clé USB".
        // !== false est indispensable : si le mot est trouvé AU DÉBUT du nom,
        // mb_stripos() renvoie la position 0, que "!= false" prendrait pour un échec.
        if (mb_stripos($produit['nom'], $recherche, 0, 'UTF-8') !== false) {
            $resultats[] = $produit;
        }
    }
}

/**
 * Formate un montant : 75000 -> "75 000 FCFA".
 * number_format(montant, 0 décimale, ',' séparateur décimal, ' ' séparateur de milliers).
 * Avec 0 décimale, un float comme 31250.5 est arrondi.
 */
function fcfa(float|int $montant): string
{
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}

/**
 * Protège l'affichage (anti-XSS) : < > " ' & deviennent des entités HTML.
 * Indispensable ici pour $recherche, que l'utilisateur tape lui-même dans l'URL.
 */
function e(string|int $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/* --- Affichage HTML ----------------------------------------------------------
   Tous les calculs sont faits : le HTML ci-dessous ne fait que les afficher.
   Les boucles « foreach (...): ... endforeach; » génèrent une ligne par produit. */
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Exercice 3 – Performances commerciales</title>
</head>
<body>
    <h1>Analyse des ventes de la journée</h1>

    <h2>1. Liste des produits</h2>
    <!-- <thead> : ligne d'en-tête ; <tbody> : une ligne <tr> par produit, générée par foreach. -->
    <table>
        <thead>
            <tr><th>Produit</th><th>Prix unitaire</th><th>Quantité vendue</th><th>Chiffre d'affaires</th></tr>
        </thead>
        <tbody>
            <?php foreach ($produits as $produit): ?>
                <tr>
                    <td><?= e($produit['nom']) ?></td>
                    <td><?= e(fcfa($produit['prix'])) ?></td>
                    <td><?= e($produit['quantite']) ?></td>
                    <td><?= e(fcfa($produit['ca'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>2. Synthèse</h2>
    <!-- Résultats calculés plus haut ; $meilleurCA, $plusVendu et $moinsVendu sont
         des produits complets (tableaux associatifs), d'où l'accès par ['nom'], ['ca']... -->
    <table>
        <tr><th>Chiffre d'affaires total</th><td><?= e(fcfa($caTotal)) ?></td></tr>
        <tr><th>Produit au chiffre d'affaires le plus élevé</th>
            <td><?= e($meilleurCA['nom']) ?> (<?= e(fcfa($meilleurCA['ca'])) ?>)</td></tr>
        <tr><th>Produit le plus vendu en quantité</th>
            <td><?= e($plusVendu['nom']) ?> (<?= e($plusVendu['quantite']) ?> unités)</td></tr>
        <tr><th>Produit le moins vendu en quantité</th>
            <td><?= e($moinsVendu['nom']) ?> (<?= e($moinsVendu['quantite']) ?> unités)</td></tr>
        <tr><th>Nombre de produits différents vendus</th><td><?= e($nbProduits) ?></td></tr>
        <tr><th>Chiffre d'affaires moyen par produit</th><td><?= e(fcfa($caMoyen)) ?></td></tr>
    </table>

    <h2>3. Produits vendus en quantité ≥ 8</h2>
    <!-- Liste à puces (<ul>/<li>) construite à partir du tableau filtré $produitsPopulaires. -->
    <ul>
        <?php foreach ($produitsPopulaires as $produit): ?>
            <li><?= e($produit['nom']) ?> : <?= e($produit['quantite']) ?> unités</li>
        <?php endforeach; ?>
    </ul>

    <h2>4. Rechercher un produit</h2>
    <!-- method="get" : la saisie est ajoutée à l'URL (exercice3.php?recherche=souris).
         Avantage : on peut copier ou mettre en favori l'adresse d'une recherche.
         name="recherche" donne la clé lue en PHP dans $_GET['recherche'].
         value="..." ré-affiche le mot cherché dans le champ. -->
    <form method="get" action="">
        <label for="recherche">Nom du produit</label>
        <input type="text" id="recherche" name="recherche" value="<?= e($recherche) ?>">
        <button type="submit">Rechercher</button>
    </form>

    <?php /* Trois cas : aucune recherche (rien n'est affiché), recherche sans
             résultat (message), ou une fiche par produit trouvé. */ ?>
    <?php if ($recherche !== ''): ?>
        <?php if (count($resultats) === 0): ?>
            <p>Aucun produit ne correspond à « <?= e($recherche) ?> ».</p>
        <?php else: ?>
            <?php foreach ($resultats as $produit): ?>
                <div>
                    <strong><?= e($produit['nom']) ?></strong><br>
                    Prix unitaire : <?= e(fcfa($produit['prix'])) ?><br>
                    Quantité vendue : <?= e($produit['quantite']) ?><br>
                    Chiffre d'affaires : <?= e(fcfa($produit['ca'])) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
