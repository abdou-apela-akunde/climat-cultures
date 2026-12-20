# 🔁 Revue de sprint — Équipe `7` — Sprint n° `2`

> **SAÉ 3.01 « Climat & Cultures »** — une fiche par revue (J3 et J4). À conserver dans le dépôt Git.

- **Période :** du 08/12/2026 au 20/12/2026
- **Présents :** Abdou APELA AKUNDE (DEV-A et DATA), Abdelwadoud ALLOUNE (DEV-B), Aicha DABO (DATA 2), Amina DJAYJI (DATA 1), Marie-Chrislaine ETAMANDO (DATA 3)

## 1. Objectifs prévus pour ce sprint
- Plusieurs indicateurs agro-climatiques (jours de gel, degrés-jours, stress thermique, bilan hydrique) et un verdict justifié.
- Incertitude visible : au moins deux modèles climatiques comparés, une fourchette et non un chiffre unique.
- Application enrichie et déployée sur AlwaysData, accessible, sécurisée, avec gestion fine des erreurs de l'API.
- RGPD (anonymisation, effacement, purge), contrôle qualité des données.
- Restitution avancée (cartes, courbes) et décalage des zones de culture à l'horizon 2050.

## 2. Réalisé

**💻 Pôle DEV**
- Fait :
  - Calcul à la demande sur **3 modèles climatiques validés** (MRI_AGCM3_2_S, EC_Earth3P_HR, CMCC_CM2_VHR4) ; moyenne et **fourchette min–max** pour chaque indicateur ; détail par modèle (`scripts/lib/pont_vues.php`).
  - **Verdict justifié** en trois niveaux (favorable, à surveiller, défavorable) : le plus prudent des modèles, motifs listés, mention « indicatif » tant qu'un seuil n'est pas vérifié (`scripts/lib/verdict.php`).
  - **Erreurs de l'API** : un message par type d'erreur (quota, indisponible, données vides, réponse invalide), jamais le texte brut ; un modèle en erreur n'empêche pas d'afficher les autres. Cache de 30 jours, 2 reprises.
  - **Sécurité** : validation des paramètres, limite de 12 nouveaux calculs par heure et par visiteur, en-têtes de sécurité (aucun script ni ressource externe), jeton CSRF, **espace d'administration** protégé par mot de passe hashé avec verrouillage de 15 minutes après 5 échecs. Aucun secret dans le dépôt (`.env` hors du dépôt, accès web refusé).
  - **Interface** : fourchette et détail par modèle, verdict et justification, graphiques en SVG sans bibliothèque externe avec tableau équivalent, lien d'évitement, contrastes vérifiés (tous ≥ 4,5:1), bouton « Effacer mes données ».
  - **Tests automatisés** : 7 suites, 162 tests, 0 échec, dont 24 sur la vraie base AlwaysData.
- En cours / non fait : courbes année par année (le serveur ne fournit que deux points par modèle) ; mise à l'échelle (le quota de l'API limite les calculs) ; authentification des visiteurs (seul l'espace d'administration est protégé).

**📊 Pôle DATA**
- Fait :
  - **Contrat d'interface 1.2.0** relu des deux pôles (flux D : incertitude entre modèles, verdict le plus prudent) ; colonne `t_plafond_gdd_c` et script SQL rejouable ; requêtes en étoile filtrées par session (correction RGPD) et requête Q7 (fourchette et verdict).
  - **Périodes de culture** pour la vigne et le maïs (DATA 1), qui limitent le calcul à la saison de culture ; sources des seuils référencées avec le statut « à vérifier ».
  - Harmonisation des statuts de source, modèle de données et suivi à jour.
  - Mesures RGPD techniques : identifiant de session anonyme, aucune donnée personnelle, effacement à la demande, **purge automatique à 30 jours** (tâche planifiée quotidienne sur AlwaysData).
- En cours / non fait :
  - **Règle du verdict de DATA 2** non poussée sur le dépôt : le verdict affiché applique la règle proposée par DEV, non encore validée par DATA 2.
  - **Plafond de 30 °C du maïs** : présent en base mais pas encore appliqué au calcul.
  - Cartes, décalage des zones de culture à 2050 et courbes : **non réalisés**.
  - Seuils et périodes de culture encore « à vérifier » ou « non sourcés » ; ET0 non vérifiée.

**👥 Intégration commune**
- Application déployée : https://djayjiamina.alwaysdata.net. Cas de bout en bout vérifié : **Reims + Vigne**, 3 modèles, 30 années valides, 0 jour manquant. Les jours de gel passent de 4 (2 à 6) en référence à 2 (1 à 4) en 2050 ; le verdict est « Défavorable, indicatif ».

## 3. Démonstration
- Ce qui a été montré : sélection Reims + Vigne, page de résultat (fourchette, verdict justifié, détail par modèle, graphiques), connexion à l'administration, refus d'un mauvais mot de passe.
- Retour / remarques : le verdict « Défavorable » vient uniquement du bilan hydrique (−164 → −213 mm, soit −30 %), alors que l'évapotranspiration n'est pas encore vérifiée et que le contrat prévoit de désactiver ce critère tant qu'elle ne l'est pas. Le résultat est donc marqué « indicatif ». Arrondi à l'entier dans le détail par modèle à corriger (une décimale).

## 4. Obstacles & décisions
- Obstacles rencontrés :
  - Deux fonctions portaient le même nom dans le code du serveur et dans les vues, ce qui aurait fait tomber le site : détecté à la relecture croisée avant le déploiement, corrigé.
  - Après l'ajout des périodes de culture, les jours de gel ont fortement baissé (16,7 → 2,2 pour MRI) : le calcul ne compte plus que la saison de culture. Les trois modèles sont ensuite devenus comparables.
  - Règle du verdict en double (DATA 2 et DEV) ; code de DATA 2 absent du dépôt à la date de la revue.
  - Premier essai de connexion administrateur : valeur saisie à la place du hash, détectée par un test de diagnostic, corrigée.
- Décisions prises :
  - Verdict affiché = le plus prudent des modèles ; « indicatif » tant qu'un seuil n'est pas vérifié.
  - Un indicateur sans donnée n'entre pas dans le verdict (jamais compté comme 0).
  - On garde le bilan hydrique dans le verdict et on l'annonce comme limite, au lieu de le retirer à la dernière heure.

## 5. Indicateurs
- Avancement vs prévu : environ 70 % (DEV : environ 90 % ; DATA : environ 50 %, restitution avancée et décalage des zones non réalisés).
- 🌱 Usage IA sur le sprint : non mesuré en tokens ; l'usage de chacun est déclaré dans son journal d'IA individuel.

## 6. Plan du prochain sprint
- Priorités : faire valider la règle du verdict et les tolérances par DATA 2 ; vérifier l'ET0 et les seuils « à vérifier » ; appliquer le plafond du maïs ; courbes annuelles ; décalage des zones de culture ; cartes.
- Répartition DEV / DATA : DEV — séries annuelles dans le serveur, cartes ; DATA — validation des règles, sources des seuils, décalage des zones.

## 7. Point d'équipe
- Ce qui a bien marché : contrat d'interface relu par les deux pôles ; tests automatisés qui ont détecté les régressions ; relecture croisée du code avant le déploiement.
- À améliorer (collaboration, méthode) : intégration trop tardive (la branche de l'interface n'a été fusionnée que le dernier jour) ; code de DATA 2 non déposé à temps ; suivi des tâches DATA en retard depuis octobre ; journaux d'IA à déposer par chacun avant l'échéance.
