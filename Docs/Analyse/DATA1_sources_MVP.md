# DATA 1 — Table de sourçage du MVP

| Culture | Paramètre | Valeur retenue | Source précise | Ce que la source établit / limite | Statut |
|---|---|---:|---|---|---|
| Blé tendre d'hiver | `t_base_c` | 0 °C | ARVALIS, BSV grandes cultures Lorraine, S16 2025, p. 4 | Environ 150 °C base 0 sont nécessaires entre le stade épi 1 cm et le stade 1er nœud. La base 0 est donc documentée pour cette phase précise, pas comme règle universelle pour toutes les phases du blé. | `a_verifier` |
| Maïs grain | `t_base_c` | 6 °C | ARVALIS, Définition des groupes de précocité des variétés en maïs grain | Les degrés-jours sont calculés avec un seuil inférieur de 6 °C et un plafond de 30 °C. Le calcul applicatif doit respecter les deux bornes. | `a_verifier` |
| Maïs grain | `gdd_maturite_cj` | 1600 °C.j | ARVALIS, Maïs épi : production, récolte et conservation, tableau « Précocité et besoins en températures » | Pour le groupe très précoce G0, la plage semis–35 % d'humidité du grain est de 1570 à 1620 °C.j en base 6–30 °C. 1600 est une valeur représentative de cette plage, pas un seuil universel. Attention : cette référence porte sur le stade 35 % d'humidité, pas 32 %. | `a_verifier` |
| Vigne (raisin de cuve) | `seuil_gel_c` | -2 °C | IFV Occitanie, Gel et dégâts de gel sur vigne | Au printemps, les jeunes pousses peuvent geler à partir de -2 à -3 °C en forte humidité ; en air plus sec elles peuvent résister à -4 voire -5 °C. -2 °C est une borne prudente, dépendante du stade et de l'hygrométrie. | `a_verifier` |

## Références consultées

1. ARVALIS, BSV grandes cultures Lorraine, S16 2025, p. 4 : https://www.arvalis.fr/sites/default/files/medias/pdf/2025-04/BSV10_GC_LOR_S16_2025.pdf
2. ARVALIS, Définition des groupes de précocité des variétés en maïs grain : https://www.arvalis.fr/file-download/download/public/257221
3. ARVALIS, Maïs épi : production, récolte et conservation, tableau précocité et besoins en températures : https://www.arvalis.fr/file-download/download/public/259486
4. IFV Occitanie, Gel et dégâts de gel sur vigne : https://www.vignevin-occitanie.com/gel-et-degats-de-gel-sur-vigne/

## Points à contrôler dans le projet

- La convention maïs ARVALIS est base 6–30 °C : vérifier que le calcul applique aussi le plafond à 30 °C. Un calcul `max(0, Tmoy - 6)` seul ne reproduit pas entièrement cette convention.
- La valeur 1600 °C.j correspond ici au repère G0 jusqu'à 35 % d'humidité du grain. Ne pas la décrire comme la somme jusqu'à 32 %.
- Le seuil de gel de la vigne dépend du stade végétatif et de l'humidité. Si l'application l'applique toute l'année, cette simplification doit être explicitement signalée.
- Les lignes restent `a_verifier` dans la base conformément au suivi du projet : la vérification documentaire ne remplace pas l'exécution SQL ni la validation métier de l'équipe.

## Périodes culturales proposées

Les périodes suivantes sont des fenêtres indicatives. Elles restent à vérifier et ne constituent pas des dates universelles.

| Culture | Début | Fin | Statut |
|---|---|---|---|
| Maïs grain | 01/04 | 01/11 | a_verifier |
| Vigne (raisin de cuve) | 01/03 | 30/11 | a_verifier |
| Blé tendre d'hiver | En attente | En attente | a_verifier |

La période du blé traverse deux années civiles. Le calcul actuel ne gérant pas correctement ce cas, son intégration est reportée en attendant une adaptation.
