# Audit du retour arrière Contempo sur LWS — 30 décembre 2026

Statut : **analyse en lecture seule** pour le [ticket global #81](https://github.com/lamusiquedemars/maracuja-control/issues/81).
Aucune restauration, migration, suppression ou écriture en production n'a été
effectuée pour cet audit. La [fiche de livraison](../livraisons/2026-12-30-contempo.md)
décrit la version actuellement vérifiée et les limites de ses preuves.

## État réellement établi

- L'application Laravel est servie depuis la racine `~/htdocs` sur LWS ; le
  chemin physique observé ensuite est `/htdocs`. La livraison du 30 décembre
  a extrait une archive par-dessus cette racine, en préservant
  `.env`, `storage` et `public/storage`. La liste locale des 18 567 entrées de
  l'archive ne contient aucun de ces trois chemins ni `bootstrap/cache`.
- L'archive actuelle est encore identifiée par son SHA-256 et une copie a été
  déposée sous `vendor/` sur le serveur. Elle permet de **réparer ou réinstaller
  la version actuelle**, pas de retrouver la version antérieure.
- Avant publication, le propriétaire a vu dans le panel LWS une sauvegarde Web
  datée du 30 décembre à 12 h 20 et une sauvegarde MySQL datée du même jour à
  02 h 06. Leurs contenus, leur portée exacte et leur restaurabilité n'ont pas
  été vérifiés. Les options « restaurer tout » et « restaurer index.php » ont
  été décrites par le propriétaire, mais leur effet précis n'est pas attesté.
- La migration Média ciblée ajoute trois colonnes facultatives. Sa méthode
  `down()` **supprime** ces colonnes ; elle ne doit pas servir de geste de
  secours automatique, car les valeurs éventuellement écrites depuis la
  livraison seraient perdues.
- Aucun artefact complet et immuable de la version applicative précédente
  n'a été identifié dans les preuves recueillies. La dernière version connue
  dans Git ne doit pas être présentée comme la version qui était en production.

### Relevé complémentaire du propriétaire — 1er janvier 2027

Dans le Terminal LWS, `cd ~/htdocs` puis `pwd -P` ont affiché `/htdocs`.
`/home/htdocs` est un lien symbolique `../htdocs`, actuellement détenu par
`root`. Les fichiers `index.php`, `public/` et `storage/` ont été vus sous ce
chemin. Le `index.php` actif du projet charge `vendor/autoload.php` et
`bootstrap/app.php` relativement à son propre répertoire ; créer un simple
dossier ou lien `current` à côté ne changera donc pas le code exécuté sans
adapter le lanceur ou la racine Web. Modifier `/home/htdocs` n'a pas été testé
et ne doit pas être supposé modifier la racine réellement servie par LWS.

La commande `df` n'existe pas dans ce Terminal. Un second relevé indique que
`/htdocs` appartient au compte `conte2688520`, avec les droits `drwxr-xr-x`.
`du -sk` mesure 260 137 Kio pour `vendor` (environ 254 Mio) et 809 Kio pour
`public/build` (environ 0,8 Mio). Ces deux répertoires ne représentent pas
l'ensemble de l'application. L'espace libre et le quota de l'hébergement
restent inconnus ; le relevé ne prouve ni n'exclut la possibilité de conserver
deux versions du code ou de basculer entre elles.

Ces observations concernent exclusivement Contempo. Les sites hébergés sur
cPanel doivent être examinés selon leurs installations et leurs procédures
propres ; les conclusions de ce relevé ne leur sont pas automatiquement
applicables.

## Ce que chaque scénario permet — ou ne permet pas

| Incident | Geste envisageable | Limite et règle d'arrêt |
| --- | --- | --- |
| Un fichier de la version actuelle est corrompu ou absent | Reposer **la même** archive vérifiée, après contrôle de la cible et autorisation précise. | Réparation, pas retour arrière ; extraction par superposition non atomique, donc maintenance et contrôle intégral requis. |
| La nouvelle version présente une régression fonctionnelle | Revenir à un **artefact complet de l'ancienne version**, si son contenu, sa provenance et sa compatibilité avec la base sont prouvés. | Cet artefact n'est pas disponible dans les preuves actuelles : aucun rollback applicatif sûr ne peut être promis aujourd'hui. |
| Restaurer la sauvegarde Web du panel | D'abord déterminer exactement les fichiers écrasés et la date retenue, puis obtenir une sauvegarde récupérable et l'accord spécifique du propriétaire. | « Restaurer tout » pourrait toucher du code, des médias, `.env` ou d'autres fichiers modifiés depuis 12 h 20. Ne pas l'utiliser comme rollback applicatif aveugle. Restaurer `index.php` seul ne restaure pas Laravel et ses dépendances. |
| Restaurer la sauvegarde MySQL du panel | Uniquement si une perte/corruption de données le justifie, avec inventaire des écritures postérieures, sauvegarde vérifiée et accord spécifique. | La sauvegarde de 02 h 06 ferait potentiellement perdre les données ajoutées ensuite. Elle n'est pas nécessaire par défaut pour revenir à un code compatible avec une migration additive. |
| Annuler la migration Média | Ne pas exécuter `migrate:rollback` par réflexe ; analyser d'abord les données des trois nouvelles colonnes et la compatibilité des versions. | Le `down()` supprime les colonnes et leurs valeurs. |

Dans tous les cas, l'opérateur des commandes du Terminal LWS reste le
propriétaire ; l'assistant peut préparer un transfert FTP et des commandes
précises à lui soumettre, mais ne les exécute pas à sa place. Aucune commande
de restauration n'est proposée ici tant que la cible, la portée et la version
à rétablir ne sont pas prouvées.

## Écarts entre la procédure écrite et la livraison réelle

Le [guide LWS](../deploiement-lws-contempo.md) suggère encore `composer install`
et `php artisan migrate --force` après upload, sans version de retour ni
séparation entre migration prévue et migration en attente. La livraison réelle
a utilisé un `vendor/` préassemblé et une seule migration ciblée. Le guide
n'explique ni l'extraction non atomique, ni les fichiers résiduels possibles,
ni la restauration sélective du code. Il ne faut donc pas le suivre
automatiquement pour un incident ou la prochaine livraison.

La fiche Contempo actuellement non intégrée dans le registre Control indique
encore `legacy-ftp`, `unverified` et une cible vide. Cette fiche et la preuve
de la livraison doivent être rapprochées avant de prétendre disposer d'un
adaptateur LWS validé. Ce constat ne demande pas de remplacer ou d'activer la
fiche au cours de l'audit.

## Procédure cible à mettre à l'épreuve, pas encore validée

1. Avant la prochaine livraison, identifier et conserver **séparément** un
   instantané code complet de la version en service (dépendances, assets,
   fichiers racine), avec manifeste et empreinte, sans y copier `.env`, médias
   ou données. Vérifier qu'il est récupérable. La sauvegarde des données reste
   distincte.
2. Préparer la nouvelle archive depuis des commits publiés et des dépendances
   verrouillées ; contrôler son contenu, sa taille, son SHA-256 et son
   exclusion des chemins persistants avant le transfert.
3. Étudier sur l'offre LWS exacte la possibilité d'un répertoire de release
   distinct et d'une bascule réversible. Si ce n'est pas possible, assumer une
   fenêtre de maintenance, un remplacement explicite du seul code et un
   retour par l'instantané code précédent, avec contrôle des fichiers
   résiduels. Ne pas annoncer une atomicité non démontrée.
4. Examiner chaque migration : compatibilité ancien/nouveau code, caractère
   additif ou destructif, sauvegarde adaptée, et décision séparée sur la base.
   Ne jamais restaurer la base simplement parce que le code est revenu en
   arrière.
5. Après publication ou retour : contrôler empreintes, HTTP, connexion admin,
   Médias, galerie et passerelle Cremona ; consigner le résultat et conserver
   les deux versions jusqu'à décision explicite de rétention.

## Tests à faire avant adoption

- Sur des **fichiers factices isolés**, sans base de données : archive altérée,
  transfert incomplet, extraction interrompue, fichier obsolète laissé par
  superposition, et retour de la version précédente. Ces essais ne doivent
  toucher ni `~/htdocs` ni les médias.
- Sur une cible non productive seulement si elle existe et est approuvée :
  vérifier les permissions LWS, la place disponible, les chemins réellement
  accessibles par FTP et Terminal, et la possibilité ou non d'une bascule
  réversible. Ne pas créer de nouvelle base de données pour cet audit.
- Après preuve technique, faire valider par le propriétaire le scénario de
  récupération et les gestes qui exigeraient une écriture en production. Une
  simulation locale ne vaut pas une restauration LWS testée.

### Essai local sur fichiers factices — effectué le 30 décembre 2026

Une simulation PHP 8.5.6 utilisant `PharData` a créé puis supprimé un dossier
temporaire aléatoire sur le Mac. Aucun dépôt, accès LWS, média réel ou base de
données n'a été utilisé. Les neuf assertions ont réussi :

1. l'archive correcte était identifiable par SHA-256 ; une copie tronquée et
   une copie altérée avaient des empreintes différentes et ont été refusées
   avant extraction ;
2. l'extraction superposée a installé le nouveau code et préservé les fichiers
   factices `.env` et `storage`, mais a aussi laissé un ancien fichier de code ;
3. une copie interrompue a laissé deux fichiers de versions différentes ;
4. réextraire l'ancien code par superposition a restauré son fichier principal
   mais laissé un fichier propre à la nouvelle version ;
5. des répertoires de release séparés et un pointeur local ont permis de
   revenir à l'ancien ensemble **dans cette simulation sur Mac uniquement**.

Ces résultats démontrent les propriétés du mécanisme testé, pas celles du
serveur LWS. La prise en charge des répertoires séparés, du pointeur et d'une
bascule réversible sur l'offre réelle reste **non vérifiée**. La restauration
des sauvegardes Web/MySQL reste également non testée.

**Conclusion :** la version actuelle est identifiée et fonctionnelle, mais le
retour arrière applicatif antérieur n'est pas encore prouvé. Le panel LWS
constitue un recours potentiel dont la portée et la perte possible doivent
être vérifiées avant usage ; la restauration MySQL est un sujet distinct.
