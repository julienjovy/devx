# 02 — Besoins des développeurs

Date : 15 décembre 2026. Les récits ci-dessous sont des fils publics, pas un échantillon. Aucune proportion n'en est tirée. Les hypothèses sont dans une section séparée.

## Ce que les fils décrivent

### La doc n'est pas le chemin

Sur [r/AskProgramming, 16 juin 2026](https://www.reddit.com/r/AskProgramming/comments/1u78r6x/how_do_you_all_handle_onboarding_new_devs_onto_an/), l'auteur du fil dit que les guides sont périmés, qu'une partie des variables n'est documentée nulle part, et qu'un nouvel arrivant perd 2 à 3 jours avant d'écrire du code. Un commentaire décrit l'alternative qui marche : scripts, dev containers, seed, et une doc unique, pour un système à plusieurs bases et microfrontends, avec un setup d'environ une heure. Un autre dit qu'un setup non automatisé prend souvent 1 à 2 jours. Un troisième propose de traiter le chemin d'installation comme une suite de tests : un seul parcours, les secrets demandés par leur nom, un script qui échoue lisiblement, un smoke test, et un propriétaire du document. Il prévient que « le nouveau met à jour la doc » sans propriétaire produit une doc encore plus fausse.

Même motif le [3 mai 2025 sur r/developers](https://www.reddit.com/r/developers/comments/1kduq2u/the_worst_developer_onboarding_experience_ive_had/) : pas de doc centrale, environnement en 3 jours parce que les instructions étaient périmées et que chacun avait la sienne, onboarding réduit à « demande à X ».

Le [5 novembre 2025 sur r/developersIndia](https://www.reddit.com/r/developersIndia/comments/1oox5sa/how_painful_is_onboarding_a_new_dev_on_your_team/) pose la question « works on my machine » à des gens en poste. Les réponses qui portent sur l'outil, pas sur le niveau du nouvel arrivant, reviennent à Compose + Make, ou à des scripts d'install. L'une dit qu'un senior qui passe 2 à 3 heures n'est pas le vrai coût, et que des conteneurs suppriment une classe de « ça marche chez moi ». Un commentaire rapporte un setup étudiant cassé par une mauvaise version de Node, des clés `.env` manquantes et un mauvais README : anecdote d'apprentissage, pas un fait d'entreprise.

### Ce qui revient

Documenté par ces fils, sans les généraliser :

1. Les premières heures se perdent sur l'environnement, pas sur le métier.
2. L'information qui manque est opérationnelle : variables, versions, commande qui marche aujourd'hui. Le README est souvent le document le moins à jour.
3. L'automatisation qui est vraiment citée est ennuyeuse : installer les deps, seed, smoke test, un script qui échoue avec une phrase humaine.
4. Le temps perdu cité est celui des allers-retours « quelle version, quelle clé, qui sait ». Personne dans ces fils ne se plaint de manquer d'un générateur de documentation littéraire.
5. Le correctif que les praticiens défendent est un artefact **exécuté souvent** (Compose, Make, script), pas une page de wiki.

### Projets anciens

Ces fils parlent d'onboarding, pas spécifiquement de code vieux de dix ans. On peut seulement en retenir que l'absence de chemin unique empire quand les connaissances sont dans la tête d'une personne partie. Le comportement des vieux `composer.json` ou des `.env` sans exemple n'est pas décrit ici. Tout ce que l'étude dira sur le legacy au-delà de ça est une hypothèse.

## Par rôle

Pas de source distincte par niveau dans le corpus lu. Ce qui suit est une hypothèse de conception, à vérifier avec des utilisateurs.

| Rôle | Besoin probable | Ce qu'il risque de refuser |
| --- | --- | --- |
| Junior | Une liste ordonnée, des mots qui disent quoi installer, un échec qui ne ressemble pas à une faute personnelle | Un outil qui suppose Docker, Nix ou cinq CLIs |
| Confirmé | Le delta : ce qui manque sur cette machine, pas un cours sur le framework | Une réécriture de son Compose ou de son mise |
| Senior | Un rapport qu'il peut contredire, des preuves (fichier, version, commande) | Une IA qui « répare » le dépôt |
| Tech lead | Un chemin que la CI peut lancer, sans secret dans les logs, et qu'un nouveau peut mettre à jour | Une plateforme de plus à opérer |

## Les dix questions

1. **Premières difficultés.** Dans les fils : doc fausse, versions, variables, savoir qui demander. Hypothèse en plus, cohérente avec les outils étudiés : extensions PHP, daemon Docker arrêté, base non migrée. Pas mesuré ici.
2. **Informations les plus absentes.** Noms des variables, version de runtime, commande de démarrage encore vraie. Les services « dont personne ne connaît la config » sont dans le brief produit ; les fils parlent plutôt de l'absence de chemin que de l'opacité d'Elasticsearch.
3. **Répétitif et automatisable.** `composer install` / `npm ci`, copie de `.env.example`, smoke test. C'est déjà ce que font Composer, npm, mise et les `postCreateCommand`. L'automatisation nouvelle serait de **les trouver**.
4. **Erreurs qui coûtent du temps.** Hypothèse forte, seulement illustrée par le fil étudiant pour Node : une version « presque » bonne, une clé absente, un README qui décrit l'ancien boot. Les certificats et le HTTPS sont dans le brief ; Symfony CLI les traite pour son serveur, les fils cités n'en parlent pas.
5. **Projets anciens.** Hypothèse : contraintes PHP figées, extensions oubliées, pas de lock, pas de `.env.example`, scripts Composer qui appellent des binaires disparus. À traiter comme des cas de test, pas comme des faits d'usage.
6. **Différences de rôle.** Hypothèse, tableau ci-dessus.
7. **Avant la première exécution.** Un développeur qui a déjà vu un README mentir voudra une lecture des fichiers, pas une promesse que « ça va s'installer ». Il voudra aussi savoir si le dépôt contient déjà Sail, DDEV, mise ou un dev container, pour ne pas en ajouter un autre.
8. **Usage quotidien.** Hypothèse : presque aucun. Le besoin est épisodique (arrivée, nouveau repo, retour après des mois, machine neuve). Un outil quotidien serait le task runner ou le serveur, et ils existent. DevX gagne s'il est décisif ces jours-là, pas s'il remplace `npm run dev`.
9. **Séduisant et peu utilisé.** Génération d'une documentation longue. Chat qui réexplique le framework. Installation automatique de paquets système. Tableau de bord web. Alias shell. Rien dans les fils ne demande ça ; les fils demandent un chemin qui échoue clairement.
10. **Raisons de refuser.** Déduites des outils déjà adoptés, pas d'un sondage : exiger un agent de plus dans le shell ; exécuter des scripts au clone ; imposer Docker ou Nix ; être faux sur un dépôt legacy et donc perdre la confiance au premier essai ; être un paquet PHP alors que le problème est l'absence de PHP.

## Conséquence produit

Le besoin documenté n'est pas « un outil pour les gouverner tous ». C'est « un chemin unique, vérifiable, qui échoue lisiblement ». Les équipes qui l'ont déjà l'ont mis dans Compose, Make ou un script. DevX sert les dépôts et les jours où ce chemin n'existe pas encore, ou existe mais personne ne sait qu'il est là.
