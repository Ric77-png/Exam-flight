# Notes du binôme

**Binôme :** Prénom NOM (A) : Roger Ricardo RAKOTONIMARO  et   
Prénom NOM (B) : Anjasoa Marcelle  RAZAFINDRALAMBO   
**Groupe / classe :**   
A : B/p18   
B : A/p18


## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 |R1,R3,R4| R2 |
| 2 |R8,R9,R10| R5,R6,R7,R11,R12 |
| 3 |R13,14,15|Bonus |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).
Disponibilite.php : déterminer si un bungalow est disponible sur une période donnée.  
Tarification.php : déterminer combien coûte chaque nuit et combien de nuits le client doit réserver au minimum.  



## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. La condition unique est $debut1 < $fin2 && $debut2 < $fin1  
2. La disponibilite doit accepter une arrivee le jour du depart d'un autre client parce que le jour du depart, le bungalow est libere et peut etre occupe par un nouveau client pour la nuit meme.  
   Exemple : Rasoa quitte le bungalow le 14 janvier au matin. Un autre client peut donc arriver le 14 janvier apres le depart et le nettoyage du bungalow.  
3. « non cumulable » signifie que plusieurs remises sont possibles, mais qu'une seule est accordee. « non applicable » signifie que la condition d'attribution de la remise n'est pas remplie  
4. Parce que la taxe de sejour est limitee aux 7 premieres nuits, meme si le sejour dure 14 nuits
**BONUS** : NON car - Le declencheur protege directement la base de donnees contre les reservations qui se chevauchent et  
 BEGIN IMMEDIATE verrouille la transaction des le debut 

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
