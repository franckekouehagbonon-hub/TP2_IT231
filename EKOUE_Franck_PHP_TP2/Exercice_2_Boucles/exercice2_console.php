<?php
/**
 * EXERCICE 2 : Réservation de places de cinéma – VERSION CONSOLE (terminal)
 * Notions : for, while, do...while + défi (réduction de 10 %)
 *
 * Lancement dans un terminal :   php exercice2_console.php
 *
 * Dans un terminal, le programme reste en marche pendant toute la séance :
 * on peut donc utiliser de VRAIES boucles (ce qui n'est pas possible tel quel sur une page web).
 */

// --- Constantes et variables de départ ----------------------------------------
// Mêmes constantes que la version web (valeurs fixes, sans $, en MAJUSCULES).
const PLACES_TOTALES  = 30;      // capacité de la salle
const PRIX_PLACE      = 2000;    // prix d'une place en FCFA
const SEUIL_REDUCTION = 5;       // nombre de places à partir duquel on a une réduction
const TAUX_REDUCTION  = 10;      // réduction en pourcentage

$restantes = PLACES_TOTALES;   // 1. On initialise le nombre de places à 30
$encaisse  = 0;                // total d'argent encaissé

// En console, on affiche avec echo. "\n" = retour à la ligne (le HTML <br> n'existe pas ici).
// Entre guillemets DOUBLES, les variables sont remplacées par leur valeur ("$restantes" -> "30") ;
// les constantes, elles, doivent être concaténées avec le point (.).
echo "=== CINÉMA : réservation de places ===\n";
echo PLACES_TOTALES . " places, " . PRIX_PLACE . " FCFA la place.\n";
echo "Entrez 0 pour arrêter la séance.\n\n";

// --- BOUCLE while : on répète tant qu'il reste des places --------------------------
// La condition est testée AVANT chaque tour. Si restantes = 0, la boucle s'arrête.
while ($restantes > 0) {

    // --- BOUCLE do...while : on redemande la saisie tant qu'elle est invalide ---------
    // do...while exécute le bloc AU MOINS UNE FOIS, puis teste la condition APRÈS.
    // C'est exactement ce qu'il faut pour une saisie : on demande, puis on vérifie.
    do {
        echo "Places restantes : $restantes. Combien de places voulez-vous réserver ? ";

        // STDIN = « entrée standard », c'est-à-dire le clavier.
        // fgets() attend que l'utilisateur tape une ligne et appuie sur Entrée.
        $ligne = fgets(STDIN);          // lit une ligne tapée au clavier (false si plus d'entrée)
        if ($ligne === false) {
            break 2;                    // "break 2" sort des DEUX boucles (do-while ET while)
        }

        $nb = (int) trim($ligne);       // trim() enlève le retour à la ligne, (int) convertit en entier
        // Attention : (int) transforme un texte non numérique en 0 ("abc" -> 0).
        // Une saisie comme "abc" est donc comprise comme 0, ce qui ARRÊTE la séance.
        // Pour la refuser, on pourrait utiliser filter_var(..., FILTER_VALIDATE_INT)
        // comme dans la version web.

        if ($nb < 0) {
            echo "  -> Une réservation doit comporter au moins une place.\n";
        } elseif ($nb > $restantes) {
            echo "  -> Impossible : il ne reste que $restantes place(s).\n";
        }
    } while ($nb < 0 || $nb > $restantes);   // on recommence tant que la saisie est invalide
    // Le 0 n'est pas considéré comme invalide ici : c'est le code « arrêter » (voir juste après).
    // Le point-virgule après while (...) est obligatoire avec do...while.

    if ($nb === 0) {
        break;                          // l'utilisateur veut arrêter : on sort de la boucle while
    }

    // --- Calcul du montant -----------------------------------------------------
    $montant = $nb * PRIX_PLACE;
    // Ex. : 6 places -> 12 000 FCFA, moins 1 200 FCFA de remise = 10 800 FCFA.
    // round() arrondit le montant de la remise à l'entier le plus proche.
    if ($nb >= SEUIL_REDUCTION) {       // Défi : -10 % à partir de 5 places
        $montant = $montant - round($montant * TAUX_REDUCTION / 100);
        echo "  -> Réduction de " . TAUX_REDUCTION . " % appliquée.\n";
    }

    $restantes -= $nb;                  // on retire les places réservées
    $encaisse  += $montant;             // on ajoute le montant à la caisse

    // --- Affichage après chaque réservation --------------------------------------
    echo "  Places réservées : $nb\n";
    echo "  Places restantes : $restantes\n";
    echo "  Montant à payer  : " . number_format($montant, 0, ',', ' ') . " FCFA\n";

    // --- BOUCLE for : plan de la salle ------------------------------------------
    // for (départ; condition; pas). $i va de 1 à 30.
    $vendues = PLACES_TOTALES - $restantes;
    echo "  Salle : ";
    for ($i = 1; $i <= PLACES_TOTALES; $i++) {
        echo ($i <= $vendues) ? 'X' : '.';   // X = place prise, . = place libre
    }
    echo "\n\n";
}
// Fin de la boucle while : on arrive ici soit parce qu'il ne reste plus de place
// (condition $restantes > 0 devenue fausse), soit à cause d'un "break" (saisie de 0).

// --- Fin de séance -----------------------------------------------------------
if ($restantes === 0) {
    echo "*** La séance est complète ! ***\n\n";
}

// --- Bilan final -------------------------------------------------------------
echo "========== BILAN ==========\n";
// Les parenthèses sont indispensables : elles font le calcul AVANT la concaténation.
echo "Places vendues   : " . (PLACES_TOTALES - $restantes) . "\n";
echo "Places restantes : $restantes\n";
echo "Montant encaissé : " . number_format($encaisse, 0, ',', ' ') . " FCFA\n";
