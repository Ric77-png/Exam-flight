# Journal d'usage de l'IA individuel (exemple rempli)

**Nom et prénom :** RAKOTONIMARO Roger Ricardo
**Numéro étudiant :** ETU4308
**Binôme avec :** RAZAFINDRALAMBO Anjasoa Marcelle (ETU4369)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h10 | Deepseek | Routage dans index.php | Modifiée:`$db->query, ->fetch()` remplacé par `$stmt = $db->prepare
$stmt->execute
$bungalow = $stmt->fetch()`| Demande.php, index.php(routes)  |  Arrivée< date du jour : erreur,Sans  Arrivée et Depart : erreur | `61d896e` |
| 2 | 13h | deepseek | comment instaurer la principe de au moins un adulte | Gardée | fonction validerCapacité | sans adulte et sejour + de 30 j | `6ca61ed4077d4fe34e35a79e1f01ecfb6e22d436` |
| 3 | 14h05 | deepseek | comment instaurer la principe de client fidele, remise et choisir la remise la plus haute? | Gardée | Remises.php, convertion en string  | Test de fidelité de Randria faly et application de la remise dans Vanille en 8 fevr -> 13 fevr 2027| `6173d63d84742dc3981ae5085e9a2c2df15bad27` |
| 4 | 15h | deepseek | que devrait -t-on instaurer dans les routes reserver et annuler| Gardée | modifications dans Dates.php | annuler la reservation| `6a5de84d317e3e4e816348933e49b23fb617b16a` |

## Bilan personnel

1. J'ai compris pourquoi il fallait utiliser `$stmt = $db->prepare
$stmt->execute au lieu de $db->query
2. J'ai compris des petits notions en gros des remises

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
